<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Shipment;
use Carbon\CarbonInterface;

class EtaService
{
    public function getRules(?int $shipmentThresholdOverride = null): array
    {
        $configThreshold = (int) config('saskeh.delay.threshold_hours', 0);
        $lowMax = (int) config('saskeh.delay.low_max_hours', 6);
        $mediumMax = (int) config('saskeh.delay.medium_max_hours', 24);

        try {
            $settings = AppSetting::whereIn('key', [
                'delay_threshold_hours',
                'delay_low_max_hours',
                'delay_medium_max_hours',
            ])->pluck('value', 'key');

            if (isset($settings['delay_threshold_hours']) && $settings['delay_threshold_hours'] !== '') {
                $configThreshold = (int) $settings['delay_threshold_hours'];
            }
            if (isset($settings['delay_low_max_hours']) && $settings['delay_low_max_hours'] !== '') {
                $lowMax = (int) $settings['delay_low_max_hours'];
            }
            if (isset($settings['delay_medium_max_hours']) && $settings['delay_medium_max_hours'] !== '') {
                $mediumMax = (int) $settings['delay_medium_max_hours'];
            }
        } catch (\Throwable) {
            // Use config defaults if settings table is unavailable (e.g. early migration)
        }

        $threshold = $shipmentThresholdOverride !== null && $shipmentThresholdOverride > 0
            ? $shipmentThresholdOverride
            : $configThreshold;

        return [
            'threshold_hours' => max(0, $threshold),
            'low_max_hours' => max(1, $lowMax),
            'medium_max_hours' => max($lowMax + 1, $mediumMax),
        ];
    }

    /**
     * Evaluate ETA vs Expected Arrival using configurable deterministic rules.
     */
    public function evaluate(
        CarbonInterface $expectedArrival,
        CarbonInterface $estimatedArrival,
        ?int $thresholdOverride = null
    ): array {
        $rules = $this->getRules($thresholdOverride);

        if ($estimatedArrival->lte($expectedArrival)) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_minutes' => 0,
                'delay_severity' => null,
                'threshold_hours' => $rules['threshold_hours'],
                'reason' => 'Estimated arrival is on or ahead of scheduled arrival.',
            ];
        }

        $minutesLate = (int) $expectedArrival->diffInMinutes($estimatedArrival);
        $hoursLate = (int) ceil($minutesLate / 60);

        $isDelayed = $rules['threshold_hours'] <= 0
            ? $minutesLate > 0
            : $hoursLate >= $rules['threshold_hours'];

        $severity = match (true) {
            $hoursLate <= $rules['low_max_hours'] => 'LOW',
            $hoursLate <= $rules['medium_max_hours'] => 'MEDIUM',
            default => 'HIGH',
        };

        $reason = $isDelayed
            ? "Estimated arrival exceeds expected arrival by {$hoursLate} hour(s) (Severity: {$severity}, Threshold: {$rules['threshold_hours']}h)."
            : "Estimated arrival is {$hoursLate} hour(s) late, within configured {$rules['threshold_hours']}h tolerance threshold.";

        return [
            'is_delayed' => $isDelayed,
            'delay_hours' => $hoursLate,
            'delay_minutes' => $minutesLate,
            'delay_severity' => $isDelayed ? $severity : null,
            'threshold_hours' => $rules['threshold_hours'],
            'reason' => $reason,
        ];
    }

    /**
     * Apply delay evaluation to a Shipment instance (without saving unless requested).
     */
    public function applyDelayEvaluation(Shipment $shipment, bool $save = false): array
    {
        if (!$shipment->expected_arrival || !$shipment->estimated_arrival) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'reason' => 'Missing arrival timestamps.',
            ];
        }

        // Delivered shipments preserve historical delay metrics or stay non-active
        $result = $this->evaluate(
            $shipment->expected_arrival,
            $shipment->estimated_arrival,
            $shipment->delay_threshold_hours > 0 ? $shipment->delay_threshold_hours : null
        );

        $shipment->is_delayed = $result['is_delayed'];
        $shipment->delay_hours = $result['delay_hours'];
        $shipment->delay_severity = $result['delay_severity'];
        $shipment->delay_threshold_hours = $result['threshold_hours'];

        if ($result['is_delayed'] && empty($shipment->delay_reason)) {
            $shipment->delay_reason = $result['reason'];
        } elseif (!$result['is_delayed']) {
            $shipment->delay_reason = null;
        }

        if ($save) {
            $shipment->save();
        }

        return $result;
    }
}
