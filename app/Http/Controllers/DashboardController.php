<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Dashboard\DashboardMetrics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Role-adaptive MONEV Scholarship dashboard.
 */
class DashboardController extends Controller {
    public function __invoke(Request $request, DashboardMetrics $metrics): Response {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'dashboard' => $metrics->forUser($user),
        ]);
    }
}
