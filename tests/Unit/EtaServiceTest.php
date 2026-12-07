<?php

namespace Tests\Unit;

use App\Services\EtaService;
use Carbon\Carbon;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    public function test_on_time_when_estimated_arrival_is_equal_or_earlier_than_expected(): void
    {
        config(['saskeh.delay.threshold_hours' => 0]);
        $etaService = new EtaService();

        $expected = Carbon::parse('2026-12-10 12:00:00');
        $estimatedOnTime = Carbon::parse('2026-12-10 12:00:00');
        $estimatedEarly = Carbon::parse('2026-12-10 09:00:00');

        $res1 = $etaService->evaluate($expected, $estimatedOnTime);
        $res2 = $etaService->evaluate($expected, $estimatedEarly);

        $this->assertFalse($res1['is_delayed']);
        $this->assertSame(0, $res1['delay_hours']);
        $this->assertNull($res1['delay_severity']);

        $this->assertFalse($res2['is_delayed']);
        $this->assertSame(0, $res2['delay_hours']);
    }

    public function test_delay_severity_tiers_low_medium_high(): void
    {
        config([
            'saskeh.delay.threshold_hours' => 0,
            'saskeh.delay.low_max_hours' => 6,
            'saskeh.delay.medium_max_hours' => 24,
        ]);

        $etaService = new EtaService();
        $expected = Carbon::parse('2026-12-10 12:00:00');

        // 0-6 hours -> LOW
        $low = $etaService->evaluate($expected, $expected->copy()->addHours(4));
        $this->assertTrue($low['is_delayed']);
        $this->assertSame(4, $low['delay_hours']);
        $this->assertSame('LOW', $low['delay_severity']);

        // >6-24 hours -> MEDIUM
        $medium = $etaService->evaluate($expected, $expected->copy()->addHours(18));
        $this->assertTrue($medium['is_delayed']);
        $this->assertSame(18, $medium['delay_hours']);
        $this->assertSame('MEDIUM', $medium['delay_severity']);

        // >24 hours -> HIGH
        $high = $etaService->evaluate($expected, $expected->copy()->addHours(30));
        $this->assertTrue($high['is_delayed']);
        $this->assertSame(30, $high['delay_hours']);
        $this->assertSame('HIGH', $high['delay_severity']);
    }

    public function test_configurable_delay_threshold_override(): void
    {
        $etaService = new EtaService();
        $expected = Carbon::parse('2026-12-10 12:00:00');
        $estimated = $expected->copy()->addHours(8);

        // With 12h threshold, 8h late is within tolerance
        $withinTolerance = $etaService->evaluate($expected, $estimated, 12);
        $this->assertFalse($withinTolerance['is_delayed']);
        $this->assertSame(8, $withinTolerance['delay_hours']);
        $this->assertNull($withinTolerance['delay_severity']);

        // With 6h threshold, 8h late is delayed
        $exceedsThreshold = $etaService->evaluate($expected, $estimated, 6);
        $this->assertTrue($exceedsThreshold['is_delayed']);
        $this->assertSame('MEDIUM', $exceedsThreshold['delay_severity']);
    }
}
