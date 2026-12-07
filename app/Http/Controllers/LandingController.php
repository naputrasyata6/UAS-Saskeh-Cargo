<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $totalShipments = Shipment::count();
        $inTransitCount = Shipment::whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'BOOKED'])->count();
        $deliveredCount = Shipment::where('current_status', 'DELIVERED')->count();
        $onTimeCount = Shipment::where('is_delayed', false)->count();
        $onTimeRate = $totalShipments > 0 ? round(($onTimeCount / $totalShipments) * 100, 1) : 100.0;
        $locationsCount = Location::count();
        $carriersCount = Carrier::where('status', 'Active')->count();

        $sampleNumbers = Shipment::orderBy('id')->limit(3)->pluck('shipment_number');

        return view('landing', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'onTimeRate',
            'locationsCount',
            'carriersCount',
            'sampleNumbers'
        ));
    }

    public function track(Request $request, WeatherService $weatherService): View
    {
        $shipmentNumber = strtoupper(trim((string) $request->input('shipment_number', '')));
        $shipment = null;
        $weather = null;
        $searched = $shipmentNumber !== '';

        if ($searched) {
            $shipment = Shipment::with([
                'carrier',
                'vessel',
                'origin',
                'destination',
                'trackingEvents.location',
                'exceptions',
            ])->where('shipment_number', $shipmentNumber)->first();

            if ($shipment) {
                $latest = $shipment->trackingEvents->last();
                $lat = $latest?->latitude ?? $shipment->destination->latitude;
                $lng = $latest?->longitude ?? $shipment->destination->longitude;
                $weather = $weatherService->getWeather((float) $lat, (float) $lng);
            }
        }

        $sampleNumbers = Shipment::orderBy('id')->limit(4)->pluck('shipment_number');

        return view('public-track', compact('shipment', 'shipmentNumber', 'searched', 'weather', 'sampleNumbers'));
    }
}
