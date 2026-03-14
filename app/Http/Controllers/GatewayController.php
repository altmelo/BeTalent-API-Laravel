<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGatewayPriorityRequest;
use App\Models\Gateway;
use Illuminate\Http\JsonResponse;

class GatewayController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Gateway::orderBy('priority')->get());
    }

    /**
     * Toggle gateway active/inactive status.
     */
    public function toggle(Gateway $gateway): JsonResponse
    {
        $gateway->update(['is_active' => ! $gateway->is_active]);

        return response()->json([
            'message' => 'Gateway status updated.',
            'gateway' => $gateway->fresh(),
        ]);
    }

    /**
     * Update gateway priority.
     */
    public function updatePriority(UpdateGatewayPriorityRequest $request, Gateway $gateway): JsonResponse
    {
        $gateway->update(['priority' => $request->priority]);

        return response()->json([
            'message' => 'Gateway priority updated.',
            'gateway' => $gateway->fresh(),
        ]);
    }
}
