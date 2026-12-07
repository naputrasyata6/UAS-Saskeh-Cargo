<?php

namespace App\Services\Ais;

use Carbon\Carbon;
use Throwable;

class MaritimeHelper
{
    /**
     * Official ITU Maritime Identification Digits (MID) -> Flag state mapping.
     */
    private const MID_FLAGS = [
        '209' => ['Cyprus', 'CY'],
        '210' => ['Cyprus', 'CY'],
        '211' => ['Germany', 'DE'],
        '212' => ['Cyprus', 'CY'],
        '215' => ['Malta', 'MT'],
        '218' => ['Germany', 'DE'],
        '219' => ['Denmark', 'DK'],
        '220' => ['Denmark', 'DK'],
        '224' => ['Spain', 'ES'],
        '225' => ['Spain', 'ES'],
        '226' => ['France', 'FR'],
        '227' => ['France', 'FR'],
        '228' => ['France', 'FR'],
        '229' => ['Malta', 'MT'],
        '232' => ['United Kingdom', 'GB'],
        '233' => ['United Kingdom', 'GB'],
        '234' => ['United Kingdom', 'GB'],
        '235' => ['United Kingdom', 'GB'],
        '236' => ['Gibraltar', 'GI'],
        '237' => ['Greece', 'GR'],
        '239' => ['Greece', 'GR'],
        '240' => ['Greece', 'GR'],
        '241' => ['Greece', 'GR'],
        '244' => ['Netherlands', 'NL'],
        '245' => ['Netherlands', 'NL'],
        '246' => ['Netherlands', 'NL'],
        '247' => ['Italy', 'IT'],
        '248' => ['Malta', 'MT'],
        '249' => ['Malta', 'MT'],
        '255' => ['Portugal', 'PT'],
        '256' => ['Malta', 'MT'],
        '257' => ['Norway', 'NO'],
        '258' => ['Norway', 'NO'],
        '259' => ['Norway', 'NO'],
        '263' => ['Portugal', 'PT'],
        '265' => ['Sweden', 'SE'],
        '266' => ['Sweden', 'SE'],
        '271' => ['Turkey', 'TR'],
        '273' => ['Russia', 'RU'],
        '308' => ['Bahamas', 'BS'],
        '309' => ['Bahamas', 'BS'],
        '311' => ['Bahamas', 'BS'],
        '312' => ['Belize', 'BZ'],
        '316' => ['Canada', 'CA'],
        '319' => ['Cayman Islands', 'KY'],
        '338' => ['United States', 'US'],
        '351' => ['Panama', 'PA'],
        '352' => ['Panama', 'PA'],
        '353' => ['Panama', 'PA'],
        '354' => ['Panama', 'PA'],
        '355' => ['Panama', 'PA'],
        '356' => ['Panama', 'PA'],
        '357' => ['Panama', 'PA'],
        '366' => ['United States', 'US'],
        '367' => ['United States', 'US'],
        '368' => ['United States', 'US'],
        '369' => ['United States', 'US'],
        '370' => ['Panama', 'PA'],
        '371' => ['Panama', 'PA'],
        '372' => ['Panama', 'PA'],
        '373' => ['Panama', 'PA'],
        '374' => ['Panama', 'PA'],
        '375' => ['Saint Vincent and the Grenadines', 'VC'],
        '376' => ['Saint Vincent and the Grenadines', 'VC'],
        '377' => ['Saint Vincent and the Grenadines', 'VC'],
        '403' => ['Saudi Arabia', 'SA'],
        '412' => ['China', 'CN'],
        '413' => ['China', 'CN'],
        '414' => ['China', 'CN'],
        '416' => ['Taiwan', 'TW'],
        '419' => ['India', 'IN'],
        '431' => ['Japan', 'JP'],
        '432' => ['Japan', 'JP'],
        '440' => ['South Korea', 'KR'],
        '441' => ['South Korea', 'KR'],
        '470' => ['United Arab Emirates', 'AE'],
        '471' => ['United Arab Emirates', 'AE'],
        '477' => ['Hong Kong', 'HK'],
        '503' => ['Australia', 'AU'],
        '512' => ['New Zealand', 'NZ'],
        '525' => ['Indonesia', 'ID'],
        '533' => ['Malaysia', 'MY'],
        '538' => ['Marshall Islands', 'MH'],
        '548' => ['Philippines', 'PH'],
        '563' => ['Singapore', 'SG'],
        '564' => ['Singapore', 'SG'],
        '565' => ['Singapore', 'SG'],
        '566' => ['Singapore', 'SG'],
        '567' => ['Thailand', 'TH'],
        '574' => ['Vietnam', 'VN'],
        '636' => ['Liberia', 'LR'],
        '637' => ['Liberia', 'LR'],
    ];

    /**
     * Resolve flag country and ISO-2 code from a 9-digit MMSI MID prefix.
     */
    public static function flagFromMmsi(?string $mmsi): array
    {
        $clean = preg_replace('/\D+/', '', (string) $mmsi);
        if (strlen($clean) < 3) {
            return ['country' => null, 'code' => null];
        }

        $mid = substr($clean, 0, 3);
        if (isset(self::MID_FLAGS[$mid])) {
            return [
                'country' => self::MID_FLAGS[$mid][0],
                'code' => self::MID_FLAGS[$mid][1],
            ];
        }

        return ['country' => null, 'code' => null];
    }

    /**
     * Normalize ITU AIS ship type codes (70-79 Cargo, 80-89 Tanker) and string labels.
     */
    public static function classifyVesselType(?int $aisTypeCode, ?string $rawType = null, ?string $vesselName = null): string
    {
        $haystack = strtolower(trim(($rawType ?? '') . ' ' . ($vesselName ?? '')));

        if (str_contains($haystack, 'container')) {
            return 'Container Ship';
        }
        if (str_contains($haystack, 'general cargo')) {
            return 'General Cargo';
        }
        if (str_contains($haystack, 'tanker') || ($aisTypeCode !== null && $aisTypeCode >= 80 && $aisTypeCode <= 89)) {
            return 'Tanker';
        }
        if ($aisTypeCode !== null && $aisTypeCode >= 70 && $aisTypeCode <= 79) {
            return match ($aisTypeCode) {
                71, 72, 73, 74 => 'Container Ship',
                79 => 'General Cargo',
                default => 'Cargo Ship',
            };
        }
        if (str_contains($haystack, 'cargo') || str_contains($haystack, 'bulk') || str_contains($haystack, 'ro-ro')) {
            return 'Cargo Ship';
        }

        return $rawType ? ucwords(strtolower(trim($rawType))) : 'Cargo Ship';
    }

    public static function isCargoOrTanker(?int $aisTypeCode, ?string $rawType = null): bool
    {
        if ($aisTypeCode !== null) {
            return ($aisTypeCode >= 70 && $aisTypeCode <= 89);
        }

        $raw = strtolower((string) $rawType);
        return str_contains($raw, 'cargo')
            || str_contains($raw, 'container')
            || str_contains($raw, 'tanker')
            || str_contains($raw, 'bulk');
    }

    public static function navStatusLabel(?int $code, ?string $raw = null): string
    {
        if ($code !== null) {
            return match ($code) {
                0 => 'Underway Using Engine',
                1 => 'At Anchor',
                2 => 'Not Under Command',
                3 => 'Restricted Manoeuvrability',
                4 => 'Constrained by Draught',
                5 => 'Moored',
                6 => 'Aground',
                7 => 'Engaged in Fishing',
                8 => 'Underway Sailing',
                14 => 'AIS-SART Active',
                default => $raw ? trim($raw) : 'Unknown Status',
            };
        }

        return $raw ? trim($raw) : 'Unknown Status';
    }

    public static function regionFromCoordinates(?float $lat, ?float $lng): string
    {
        if ($lat === null || $lng === null) {
            return 'Global High Seas';
        }

        if ($lat >= -11 && $lat <= 25 && $lng >= 92 && $lng <= 141) {
            return 'Southeast Asia';
        }
        if ($lat > 20 && $lat <= 50 && $lng >= 105 && $lng <= 155) {
            return 'East Asia';
        }
        if ($lat >= 10 && $lat <= 35 && $lng >= 32 && $lng <= 78) {
            return 'Middle East & Red Sea';
        }
        if ($lat >= 34 && $lat <= 72 && $lng >= -15 && $lng <= 42) {
            return 'Europe & Mediterranean';
        }
        if ($lat >= -58 && $lat <= 72 && $lng >= -170 && $lng <= -30) {
            return 'Americas';
        }
        if ($lat >= -50 && $lat < -11 && $lng >= 110 && $lng <= 180) {
            return 'Oceania';
        }

        return 'Global High Seas';
    }

    public static function parseAisEta(mixed $eta): ?Carbon
    {
        if (empty($eta)) {
            return null;
        }

        if (is_string($eta)) {
            try {
                return Carbon::parse($eta);
            } catch (Throwable) {
                return null;
            }
        }

        if (is_array($eta) && isset($eta['Month'], $eta['Day'])) {
            $month = (int) $eta['Month'];
            $day = (int) $eta['Day'];
            $hour = (int) ($eta['Hour'] ?? 0);
            $minute = (int) ($eta['Minute'] ?? 0);

            if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
                return null;
            }
            if ($hour > 23) {
                $hour = 0;
            }
            if ($minute > 59) {
                $minute = 0;
            }

            try {
                $year = Carbon::now('UTC')->year;
                $parsed = Carbon::create($year, $month, $day, $hour, $minute, 0, 'UTC');
                if ($parsed->lt(Carbon::now('UTC')->subDays(30))) {
                    $parsed->addYear();
                }
                return $parsed;
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }
}
