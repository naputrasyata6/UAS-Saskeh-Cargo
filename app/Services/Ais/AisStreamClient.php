<?php

namespace App\Services\Ais;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class AisStreamClient
{
    /**
     * Default strategic cargo maritime corridors (SW [lat, lng], NE [lat, lng]).
     */
    private const DEFAULT_BOUNDING_BOXES = [
        [[-2.5, 99.0], [4.5, 105.5]],     // Malacca & Singapore Strait
        [[-7.5, 105.0], [-5.0, 114.0]],   // Java Sea (Jakarta / Surabaya)
        [[29.0, 120.0], [33.0, 124.5]],   // East China Sea (Shanghai / Ningbo)
        [[12.0, 42.0], [30.5, 34.0]],     // Red Sea & Suez Approach
        [[50.5, 1.0], [53.0, 5.5]],       // North Sea / English Channel / Rotterdam
        [[33.0, -119.5], [34.5, -117.5]], // Southern California / LA-Long Beach
    ];

    public function isConfigured(): bool
    {
        return !empty(config('services.ais.aisstream.api_key'));
    }

    /**
     * Connect to AISstream WebSocket API (wss://stream.aisstream.io/v0/stream),
     * send subscription within 3 seconds, and collect cargo/tanker messages.
     */
    public function fetchVessels(array $mmsiFilter = [], ?int $durationSeconds = null, int $maxMessages = 150): array
    {
        $apiKey = (string) config('services.ais.aisstream.api_key');
        if ($apiKey === '') {
            return [
                'success' => false,
                'status' => 'unconfigured',
                'provider' => 'aisstream',
                'error' => 'AISSTREAM_API_KEY is not configured in .env.',
                'vessels' => [],
                'messages_received' => 0,
            ];
        }

        $wsUrl = (string) config('services.ais.aisstream.ws_url', 'wss://stream.aisstream.io/v0/stream');
        $duration = max(2, min(30, $durationSeconds ?? (int) config('services.ais.aisstream.timeout', 8)));
        $boundingBoxes = $this->resolveBoundingBoxes();

        $parsedUrl = parse_url($wsUrl);
        if (!$parsedUrl || empty($parsedUrl['host'])) {
            return [
                'success' => false,
                'status' => 'error',
                'provider' => 'aisstream',
                'error' => 'Invalid AISSTREAM_WS_URL configuration.',
                'vessels' => [],
                'messages_received' => 0,
            ];
        }

        $scheme = ($parsedUrl['scheme'] ?? 'wss') === 'wss' ? 'tls' : 'tcp';
        $host = $parsedUrl['host'];
        $port = $parsedUrl['port'] ?? ($scheme === 'tls' ? 443 : 80);
        $path = ($parsedUrl['path'] ?? '/v0/stream') . (isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '');

        $socket = null;
        $vesselBuffer = [];
        $messagesReceived = 0;

        try {
            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);

            $errno = 0;
            $errstr = '';
            $socket = @stream_socket_client(
                "{$scheme}://{$host}:{$port}",
                $errno,
                $errstr,
                5,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (!$socket) {
                Log::warning('AISstream socket connection failed', ['errno' => $errno, 'error' => $errstr]);
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'aisstream',
                    'error' => "Unable to connect to AISstream WebSocket ({$errstr}).",
                    'vessels' => [],
                    'messages_received' => 0,
                ];
            }

            stream_set_timeout($socket, 2);

            // Perform RFC 6455 HTTP Upgrade handshake
            $wsKey = base64_encode(random_bytes(16));
            $headers = "GET {$path} HTTP/1.1\r\n"
                . "Host: {$host}\r\n"
                . "Upgrade: websocket\r\n"
                . "Connection: Upgrade\r\n"
                . "Sec-WebSocket-Key: {$wsKey}\r\n"
                . "Sec-WebSocket-Version: 13\r\n\r\n";

            fwrite($socket, $headers);
            $responseHeaders = '';
            while (($line = fgets($socket)) !== false) {
                $responseHeaders .= $line;
                if (rtrim($line) === '') {
                    break;
                }
            }

            if (!str_contains($responseHeaders, '101')) {
                fclose($socket);
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'aisstream',
                    'error' => 'AISstream WebSocket handshake was rejected.',
                    'vessels' => [],
                    'messages_received' => 0,
                ];
            }

            // Send subscription payload within 3 seconds
            $subscription = [
                'APIKey' => $apiKey,
                'BoundingBoxes' => $boundingBoxes,
                'FilterMessageTypes' => [
                    'PositionReport',
                    'StandardClassBPositionReport',
                    'ShipStaticData',
                ],
            ];

            $cleanMmsi = array_values(array_filter(array_map(
                fn ($m) => preg_replace('/\D+/', '', (string) $m),
                $mmsiFilter
            )));
            if (!empty($cleanMmsi)) {
                $subscription['FiltersShipMMSI'] = array_slice($cleanMmsi, 0, 200);
            }

            $this->writeFrame($socket, json_encode($subscription, JSON_THROW_ON_ERROR));

            $deadline = microtime(true) + $duration;
            while (microtime(true) < $deadline && $messagesReceived < $maxMessages && !feof($socket)) {
                $frame = $this->readFrame($socket);
                if ($frame === null) {
                    continue;
                }

                if ($frame['opcode'] === 0x8) {
                    break; // Close frame
                }
                if ($frame['opcode'] === 0x9) {
                    $this->writeFrame($socket, $frame['payload'], 0xA); // Pong
                    continue;
                }
                if ($frame['opcode'] !== 0x1 && $frame['opcode'] !== 0x2) {
                    continue;
                }

                $decoded = json_decode($frame['payload'], true);
                if (!is_array($decoded)) {
                    continue;
                }

                if (isset($decoded['error'])) {
                    fclose($socket);
                    return [
                        'success' => false,
                        'status' => 'unavailable',
                        'provider' => 'aisstream',
                        'error' => 'AISstream returned error: ' . (string) $decoded['error'],
                        'vessels' => [],
                        'messages_received' => $messagesReceived,
                    ];
                }

                $messagesReceived++;
                $this->parseMessage($decoded, $vesselBuffer);
            }

            fclose($socket);
        } catch (Throwable $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }
            Log::warning("AISstream exception: {$e->getMessage()}");

            return [
                'success' => false,
                'status' => 'unavailable',
                'provider' => 'aisstream',
                'error' => 'AISstream connection failed or timed out.',
                'vessels' => [],
                'messages_received' => $messagesReceived,
            ];
        }

        // Filter to cargo & tanker vessels unless specific MMSIs were requested
        $vessels = array_values(array_filter($vesselBuffer, function (array $v) use ($mmsiFilter) {
            if ($v['latitude'] === null || $v['longitude'] === null) {
                return false;
            }
            if (!empty($mmsiFilter)) {
                return true;
            }
            if ($v['ais_type_code'] !== null) {
                return MaritimeHelper::isCargoOrTanker($v['ais_type_code'], $v['vessel_type']);
            }
            return true; // PositionReport without ShipStaticData yet; keep or update existing cargo vessels
        }));

        return [
            'success' => true,
            'status' => 'ok',
            'provider' => 'aisstream',
            'error' => null,
            'vessels' => $vessels,
            'messages_received' => $messagesReceived,
        ];
    }

    /**
     * Parse an AISstream JSON message (PositionReport, StandardClassBPositionReport, or ShipStaticData)
     * into the shared vessel buffer keyed by MMSI.
     */
    public function parseMessage(array $payload, array &$vesselBuffer): void
    {
        $meta = $payload['MetaData'] ?? [];
        $msgType = (string) ($payload['MessageType'] ?? '');
        $message = $payload['Message'] ?? [];

        $mmsi = trim((string) ($meta['MMSI'] ?? ($meta['MMSI_String'] ?? '')));
        if ($mmsi === '') {
            return;
        }

        $flag = MaritimeHelper::flagFromMmsi($mmsi);
        $existing = $vesselBuffer[$mmsi] ?? [
            'mmsi' => $mmsi,
            'imo' => null,
            'name' => trim((string) ($meta['ShipName'] ?? '')) ?: "VESSEL {$mmsi}",
            'callsign' => null,
            'vessel_type' => 'Cargo Ship',
            'ais_type_code' => null,
            'flag_country' => $flag['country'],
            'flag_code' => $flag['code'],
            'latitude' => isset($meta['latitude']) ? (float) $meta['latitude'] : null,
            'longitude' => isset($meta['longitude']) ? (float) $meta['longitude'] : null,
            'speed_knots' => null,
            'course' => null,
            'heading' => null,
            'nav_status' => null,
            'ais_nav_status_code' => null,
            'origin_port' => null,
            'destination_port' => null,
            'destination_locode' => null,
            'eta' => null,
            'draught' => null,
            'length' => null,
            'width' => null,
            'last_ais_at' => $this->parseMetaTime($meta['time_utc'] ?? null),
            'ais_provider' => 'aisstream',
            'raw_payload' => $payload,
        ];

        if (!empty($meta['ShipName'])) {
            $existing['name'] = trim((string) $meta['ShipName']);
        }
        if (isset($meta['latitude'], $meta['longitude'])) {
            $existing['latitude'] = (float) $meta['latitude'];
            $existing['longitude'] = (float) $meta['longitude'];
        }
        $existing['last_ais_at'] = $this->parseMetaTime($meta['time_utc'] ?? null) ?? $existing['last_ais_at'];

        if (in_array($msgType, ['PositionReport', 'StandardClassBPositionReport'], true)) {
            $report = $message[$msgType] ?? [];
            if (isset($report['Latitude'], $report['Longitude'])) {
                $existing['latitude'] = (float) $report['Latitude'];
                $existing['longitude'] = (float) $report['Longitude'];
            }
            if (isset($report['Sog'])) {
                $existing['speed_knots'] = round((float) $report['Sog'], 2);
            }
            if (isset($report['Cog'])) {
                $existing['course'] = round((float) $report['Cog'], 2);
            }
            if (isset($report['TrueHeading']) && (int) $report['TrueHeading'] < 360) {
                $existing['heading'] = (int) $report['TrueHeading'];
            }
            if (isset($report['NavigationalStatus'])) {
                $code = (int) $report['NavigationalStatus'];
                $existing['ais_nav_status_code'] = $code;
                $existing['nav_status'] = MaritimeHelper::navStatusLabel($code);
            }
        }

        if ($msgType === 'ShipStaticData') {
            $report = $message['ShipStaticData'] ?? [];
            if (!empty($report['Name'])) {
                $existing['name'] = trim((string) $report['Name']);
            }
            if (!empty($report['ImoNumber']) && (int) $report['ImoNumber'] > 0) {
                $existing['imo'] = (string) $report['ImoNumber'];
            }
            if (!empty($report['CallSign'])) {
                $existing['callsign'] = trim((string) $report['CallSign']);
            }
            if (isset($report['Type'])) {
                $typeCode = (int) $report['Type'];
                $existing['ais_type_code'] = $typeCode;
                $existing['vessel_type'] = MaritimeHelper::classifyVesselType($typeCode, null, $existing['name']);
            }
            if (!empty($report['Destination'])) {
                $existing['destination_port'] = trim((string) $report['Destination']);
            }
            if (!empty($report['Eta'])) {
                $existing['eta'] = MaritimeHelper::parseAisEta($report['Eta']);
            }
            if (isset($report['MaximumStaticDraught'])) {
                $existing['draught'] = round((float) $report['MaximumStaticDraught'], 2);
            }
            if (isset($report['Dimension']) && is_array($report['Dimension'])) {
                $dim = $report['Dimension'];
                $len = (int) ($dim['A'] ?? 0) + (int) ($dim['B'] ?? 0);
                $wid = (int) ($dim['C'] ?? 0) + (int) ($dim['D'] ?? 0);
                if ($len > 0) {
                    $existing['length'] = $len;
                }
                if ($wid > 0) {
                    $existing['width'] = $wid;
                }
            }
        }

        $existing['region'] = MaritimeHelper::regionFromCoordinates($existing['latitude'], $existing['longitude']);
        $vesselBuffer[$mmsi] = $existing;
    }

    protected function resolveBoundingBoxes(): array
    {
        $configured = config('services.ais.aisstream.bounding_boxes');
        if (is_string($configured) && trim($configured) !== '') {
            $decoded = json_decode($configured, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }

        return self::DEFAULT_BOUNDING_BOXES;
    }

    protected function parseMetaTime(?string $timeUtc): Carbon
    {
        if (!empty($timeUtc)) {
            try {
                return Carbon::parse($timeUtc)->setTimezone(config('app.timezone', 'UTC'));
            } catch (Throwable) {
                // Fall through to current UTC time
            }
        }

        return Carbon::now();
    }

    protected function writeFrame($socket, string $payload, int $opcode = 0x1): void
    {
        $length = strlen($payload);
        $header = chr(0x80 | $opcode);

        if ($length <= 125) {
            $header .= chr(0x80 | $length);
        } elseif ($length <= 65535) {
            $header .= chr(0x80 | 126) . pack('n', $length);
        } else {
            $header .= chr(0x80 | 127) . pack('J', $length);
        }

        $mask = random_bytes(4);
        $masked = $payload ^ str_repeat($mask, (int) ceil($length / 4));
        fwrite($socket, $header . $mask . substr($masked, 0, $length));
    }

    protected function readFrame($socket): ?array
    {
        $head = @fread($socket, 2);
        if ($head === false || strlen($head) < 2) {
            return null;
        }

        $first = ord($head[0]);
        $second = ord($head[1]);
        $opcode = $first & 0x0F;
        $masked = ($second & 0x80) !== 0;
        $length = $second & 0x7F;

        if ($length === 126) {
            $ext = @fread($socket, 2);
            if ($ext === false || strlen($ext) < 2) {
                return null;
            }
            $length = unpack('n', $ext)[1];
        } elseif ($length === 127) {
            $ext = @fread($socket, 8);
            if ($ext === false || strlen($ext) < 8) {
                return null;
            }
            $length = unpack('J', $ext)[1];
        }

        $maskKey = $masked ? @fread($socket, 4) : '';
        $payload = '';
        $remaining = $length;
        while ($remaining > 0 && !feof($socket)) {
            $chunk = @fread($socket, $remaining);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $payload .= $chunk;
            $remaining -= strlen($chunk);
        }

        if ($masked && strlen($maskKey) === 4) {
            $payload ^= str_repeat($maskKey, (int) ceil(strlen($payload) / 4));
            $payload = substr($payload, 0, $length);
        }

        return ['opcode' => $opcode, 'payload' => $payload];
    }
}
