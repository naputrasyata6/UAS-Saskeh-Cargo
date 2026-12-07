<?php

namespace App\Console\Commands;

use App\Services\Ais\AisService;
use Illuminate\Console\Command;

class SyncAisVessels extends Command
{
    protected $signature = 'ais:sync
                            {--provider= : AIS provider override (aisstream, vesselfinder, marinetraffic)}
                            {--mmsi=* : Specific MMSI numbers to query/filter}
                            {--duration=8 : WebSocket listen duration in seconds for AISstream}
                            {--limit=150 : Maximum messages to read per WebSocket sync}';

    protected $description = 'Fetch real-world cargo vessel positions from configured AIS API provider';

    public function handle(AisService $aisService): int
    {
        $provider = $this->option('provider') ?: $aisService->activeProvider();
        $this->info("Synchronizing real-world AIS vessel data via [{$provider}]...");

        $result = $aisService->sync($provider, [
            'mmsi' => $this->option('mmsi'),
            'duration' => (int) $this->option('duration'),
            'limit' => (int) $this->option('limit'),
        ]);

        if (!$result['success']) {
            $this->warn($result['message']);
            return self::FAILURE;
        }

        $this->info($result['message']);
        return self::SUCCESS;
    }
}
