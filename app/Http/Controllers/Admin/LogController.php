<?php

namespace App\Http\Controllers\Admin;

use App\Models\IntegrationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = IntegrationLog::query()->latest();

        if ($request->has('type')) {
            $query->where('integration_type', $request->input('type'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('supplier')) {
            $query->whereHas('supplier', fn ($q) => $q->where('slug', $request->input('supplier')));
        }

        $logs = $query->paginate($request->integer('per_page', 50));

        return response()->json($logs);
    }

    public function summary(): JsonResponse
    {
        $last24h = now()->subHours(24);

        $summary = IntegrationLog::where('created_at', '>=', $last24h)
            ->selectRaw("
                integration_type,
                status,
                COUNT(*) as total,
                AVG(response_time_ms) as avg_time_ms
            ")
            ->groupBy('integration_type', 'status')
            ->get();

        return response()->json($summary);
    }
}
