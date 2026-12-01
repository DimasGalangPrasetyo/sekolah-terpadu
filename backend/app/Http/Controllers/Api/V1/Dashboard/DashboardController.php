<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    /**
     * Isi dashboard mengikuti izin: `overview` untuk yang punya reports.view (superadmin, admin TU & keuangan),
     * `homerooms` untuk guru yang menjadi wali kelas (reportcards.fill dan terhubung ke staf).
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = ['academic' => $this->dashboard->academic()];

        if ($user->can('reports.view')) {
            $data['overview'] = $this->dashboard->overview();
        }
        if ($user->staff_id !== null && $user->can('reportcards.fill')) {
            $data['homerooms'] = $this->dashboard->homerooms($user);
        }

        $data['generated_at'] = now()->toIso8601String();

        return response()->json(['data' => $data]);
    }
}
