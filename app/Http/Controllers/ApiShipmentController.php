<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\Logistics\TrackingService;
use Illuminate\Http\Request;

/** 物流轨迹接口：触发回写并返回最新时间线 */
class ApiShipmentController extends Controller
{
    public function __construct(private readonly TrackingService $tracking)
    {
    }

    public function tracking(Shipment $shipment)
    {
        $shipment = $this->tracking->refresh($shipment);

        return response()->json([
            'data' => [
                'id' => $shipment->id,
                'tracking_no' => $shipment->tracking_no,
                'status' => $shipment->status,
                'events' => $shipment->events,
                'last_tracked_at' => $shipment->last_tracked_at?->toDateTimeString(),
            ],
        ]);
    }
}
