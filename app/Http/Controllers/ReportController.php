<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $role = strtolower(str_replace(['_', ' '], '-', (string) Auth::user()->role));
        abort_unless(in_array($role, ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'], true), 403);
        $filters = Report::normalizeFilters($request->query());
        return response()->json(['success' => true] + Report::getDashboardData($filters));
    }
}
