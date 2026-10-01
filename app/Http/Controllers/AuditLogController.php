<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(in_array(Auth::user()->role, ['head-of-sdru', 'sdru-head'], true), 403);
        $filters = AuditLog::filters($request->query());
        return response()->json([
            'success' => true,
            'logs' => AuditLog::listLogs($filters),
            'total' => AuditLog::countLogs($filters),
            'options' => AuditLog::filterOptions(),
            'filters' => $filters,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        return $this->index($request);
    }
}
