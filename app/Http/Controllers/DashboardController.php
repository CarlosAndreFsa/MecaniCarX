<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DashboardMetricsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardMetricsService $metrics)
    {
        $user = $request->user();
        $companyId = $user->company_id;

        abort_unless($companyId, 403);

        $data = [
            'usersCount' => User::where('company_id', $companyId)->count(),
        ];
        if (in_array($user->role, ['admin', 'super-admin'], true)) {
            $request->validate([
                'period' => ['nullable', Rule::in(['this_month', 'last_30_days', 'last_6_months', 'this_year', 'custom'])],
            ]);
            $period = $request->input('period') ?: 'this_month';
            $today = now();

            if ($period === 'custom') {
                $dates = $request->validate([
                    'from' => ['required', 'date'],
                    'to' => ['required', 'date', 'after_or_equal:from'],
                ]);
                $from = Carbon::parse($dates['from'])->startOfDay();
                $to = Carbon::parse($dates['to'])->endOfDay();
            } else {
                [$from, $to] = match ($period) {
                    'last_30_days' => [$today->copy()->subDays(29)->startOfDay(), $today->copy()->endOfDay()],
                    'last_6_months' => [$today->copy()->subMonths(5)->startOfMonth(), $today->copy()->endOfDay()],
                    'this_year' => [$today->copy()->startOfYear(), $today->copy()->endOfDay()],
                    default => [$today->copy()->startOfMonth(), $today->copy()->endOfDay()],
                };
            }

            $periodLength = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
            $previousTo = $from->copy()->subDay()->endOfDay();
            $previousFrom = $previousTo->copy()->subDays($periodLength - 1)->startOfDay();

            $data = array_merge($data, [
                'employeesCount' => User::where('company_id', $companyId)->where('role', 'employee')->count(),
                'clientsCount' => Customer::where('company_id', $companyId)->count(),
                'serviceOrderCount' => ServiceOrder::where('company_id', $companyId)->count(),
                'vehicleCount' => Vehicle::where('company_id', $companyId)->count(),
                'openOrdersCount' => ServiceOrder::where('company_id', $companyId)
                    ->whereIn('status', ['open', 'in_progress'])
                    ->count(),
            ], $metrics->build($companyId, $from, $to, $previousFrom, $previousTo, $period));

            return view('dashboards.admin', $data);
        }

        if ($user->role === 'employee') {
            return view('dashboards.employee', $data);
        }

        abort(403);
    }
}
