<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vessel;
use App\Services\Ais\AisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiVesselController extends Controller
{
    public function __construct(protected AisService $aisService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'vessel_type',
            'region',
            'data_source',
            'movement',
            'include_demo',
        ]);

        $data = $this->aisService->getMapData($filters, $request->user());

        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $vessel = Vessel::with([
            'positions',
            'shipments' => function ($q) use ($request) {
                $q->with(['origin', 'destination', 'carrier']);
                if ($request->user()->isCustomer()) {
                    $q->where('customer_id', $request->user()->id);
                }
            },
        ])->find($id);

        if (!$vessel) {
            return response()->json([
                'success' => false,
                'message' => 'Vessel not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->aisService->serializeVessel($vessel, null, $request->user()),
        ], 200);
    }

    public function sync(Request $request): JsonResponse
    {
        if (!$request->user()->isOperator()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only operators or administrators can trigger AIS sync.',
            ], 403);
        }

        $result = $this->aisService->sync($request->input('provider'));

        return response()->json($result, $result['success'] ? 200 : 503);
    }
}
