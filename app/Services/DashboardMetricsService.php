<?php

namespace App\Services;

use App\Models\AccountPayable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    public function build(
        int $companyId,
        Carbon $from,
        Carbon $to,
        Carbon $previousFrom,
        Carbon $previousTo,
        string $periodKey,
    ): array {
        $received = $this->settledTotal(
            'receivable_installments',
            'accounts_receivable',
            'account_receivable_id',
            'received_amount',
            $companyId,
            $from,
            $to,
        );
        $previousReceived = $this->settledTotal(
            'receivable_installments',
            'accounts_receivable',
            'account_receivable_id',
            'received_amount',
            $companyId,
            $previousFrom,
            $previousTo,
        );
        $paid = $this->settledTotal(
            'payable_installments',
            'accounts_payable',
            'account_payable_id',
            'paid_amount',
            $companyId,
            $from,
            $to,
        );
        $previousPaid = $this->settledTotal(
            'payable_installments',
            'accounts_payable',
            'account_payable_id',
            'paid_amount',
            $companyId,
            $previousFrom,
            $previousTo,
        );

        $completedOrders = DB::table('service_orders')
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->where(function ($query) use ($from, $to) {
                $query->whereBetween('delivery_date', [$from->toDateString(), $to->toDateString()])
                    ->orWhere(function ($query) use ($from, $to) {
                        $query->whereNull('delivery_date')
                            ->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()]);
                    });
            });
        $completedOrderCount = (clone $completedOrders)->count();
        $completedOrderTotal = (float) (clone $completedOrders)->sum('total');

        $previousCompletedOrders = DB::table('service_orders')
            ->where('company_id', $companyId)
            ->where('status', 'completed')
            ->where(function ($query) use ($previousFrom, $previousTo) {
                $query->whereBetween('delivery_date', [$previousFrom->toDateString(), $previousTo->toDateString()])
                    ->orWhere(function ($query) use ($previousFrom, $previousTo) {
                        $query->whereNull('delivery_date')
                            ->whereBetween('entry_date', [$previousFrom->toDateString(), $previousTo->toDateString()]);
                    });
            });
        $previousCompletedCount = (clone $previousCompletedOrders)->count();
        $previousCompletedTotal = (float) (clone $previousCompletedOrders)->sum('total');

        $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $granularity = $days <= 31 ? 'day' : 'month';
        $buckets = $this->buckets($from, $to, $granularity);
        $cashInByPeriod = $this->settledByPeriod(
            'receivable_installments',
            'accounts_receivable',
            'account_receivable_id',
            'received_amount',
            $companyId,
            $from,
            $to,
            $granularity,
        );
        $cashOutByPeriod = $this->settledByPeriod(
            'payable_installments',
            'accounts_payable',
            'account_payable_id',
            'paid_amount',
            $companyId,
            $from,
            $to,
            $granularity,
        );

        $cashFlow = [
            'labels' => array_column($buckets, 'label'),
            'received' => [],
            'paid' => [],
            'balance' => [],
        ];
        foreach ($buckets as $bucket) {
            $cashFlow['received'][] = round((float) ($cashInByPeriod[$bucket['key']] ?? 0), 2);
            $cashFlow['paid'][] = round((float) ($cashOutByPeriod[$bucket['key']] ?? 0), 2);
            $cashFlow['balance'][] = round(
                (float) ($cashInByPeriod[$bucket['key']] ?? 0) - (float) ($cashOutByPeriod[$bucket['key']] ?? 0),
                2,
            );
        }

        $overdue = $this->overdueReceivables($companyId);
        $today = now()->startOfDay();
        $overdueAging = $this->overdueByAge($companyId, $today);
        $forecast = [
            'labels' => ['Hoje a 7º dia', '8º ao 15º dia', '16º ao 30º dia'],
            'receivables' => $this->forecastTotals(
                'receivable_installments',
                'accounts_receivable',
                'account_receivable_id',
                'amount + interest + fine - discount',
                'received_amount',
                $companyId,
                $today,
            ),
            'payables' => $this->forecastTotals(
                'payable_installments',
                'accounts_payable',
                'account_payable_id',
                'amount - discount + interest_fine',
                'paid_amount',
                $companyId,
                $today,
            ),
        ];

        $expensesByCategory = DB::table('payable_installments as installment')
            ->join('accounts_payable as account', 'account.id', '=', 'installment.account_payable_id')
            ->where('account.company_id', $companyId)
            ->where('installment.status', 'paid')
            ->whereBetween('installment.paid_at', [$from, $to])
            ->select('account.category')
            ->selectRaw('SUM(installment.paid_amount) as total')
            ->groupBy('account.category')
            ->orderByDesc('total')
            ->get();
        $paymentMethods = DB::table('receivable_installments as installment')
            ->join('accounts_receivable as account', 'account.id', '=', 'installment.account_receivable_id')
            ->where('account.company_id', $companyId)
            ->where('installment.status', 'paid')
            ->whereBetween('installment.paid_at', [$from, $to])
            ->selectRaw("COALESCE(installment.payment_method, 'other') as method")
            ->selectRaw('SUM(installment.received_amount) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();
        $methodLabels = [
            'pix' => 'Pix',
            'cash' => 'Dinheiro',
            'card' => 'Cartão',
            'boleto' => 'Boleto',
            'transfer' => 'Transferência',
            'other' => 'Não informado',
        ];

        $statusLabels = [
            'open' => 'Abertas',
            'in_progress' => 'Em execução',
            'completed' => 'Concluídas',
            'canceled' => 'Canceladas',
        ];
        $ordersByStatus = DB::table('service_orders')
            ->where('company_id', $companyId)
            ->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()])
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $orderStatusChart = [
            'labels' => array_values($statusLabels),
            'values' => array_map(
                fn (string $status) => (int) ($ordersByStatus[$status] ?? 0),
                array_keys($statusLabels),
            ),
        ];

        $completedByPeriod = $this->completedByPeriod($companyId, $from, $to, $granularity);
        $completedTrend = [
            'labels' => array_column($buckets, 'label'),
            'values' => array_map(
                fn (array $bucket) => (int) ($completedByPeriod[$bucket['key']] ?? 0),
                $buckets,
            ),
        ];

        $topVehicles = DB::table('service_orders as orders')
            ->leftJoin('vehicles', 'vehicles.id', '=', 'orders.vehicle_id')
            ->leftJoin('brands', 'brands.id', '=', 'vehicles.brand_id')
            ->where('orders.company_id', $companyId)
            ->where('orders.status', '!=', 'canceled')
            ->whereBetween('orders.entry_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("COALESCE(brands.name, 'Sem marca') as brand")
            ->selectRaw("COALESCE(vehicles.model, 'Sem modelo') as model")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('brands.name', 'vehicles.model')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $newAndReturningCustomers = $this->customerRetentionByPeriod(
            $companyId,
            $from,
            $to,
            $granularity,
            $buckets,
        );

        $topSuppliers = DB::table('accounts_payable as account')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'account.supplier_id')
            ->where('account.company_id', $companyId)
            ->where('account.status', '!=', 'canceled')
            ->whereBetween('account.issue_date', [$from->toDateString(), $to->toDateString()])
            ->select('account.supplier_id')
            ->selectRaw("COALESCE(suppliers.name_fantasy, suppliers.name, 'Sem fornecedor') as supplier_name")
            ->selectRaw('SUM(account.total) as total')
            ->groupBy('account.supplier_id', 'suppliers.name_fantasy', 'suppliers.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $upcomingPayables = $this->upcomingPayables($companyId, $today);
        $topOverdueCustomers = $this->topOverdueCustomers($companyId, $today);

        return [
            'period' => [
                'key' => $periodKey,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'label' => $from->format('d/m/Y').' a '.$to->format('d/m/Y'),
            ],
            'kpis' => [
                'received' => [
                    'value' => round($received, 2),
                    'previous' => round($previousReceived, 2),
                ],
                'paid' => [
                    'value' => round($paid, 2),
                    'previous' => round($previousPaid, 2),
                ],
                'balance' => [
                    'value' => round($received - $paid, 2),
                    'previous' => round($previousReceived - $previousPaid, 2),
                ],
                'overdue' => [
                    'value' => round($overdue['amount'], 2),
                    'count' => $overdue['count'],
                ],
                'average_ticket' => [
                    'value' => $completedOrderCount > 0 ? round($completedOrderTotal / $completedOrderCount, 2) : 0,
                    'previous' => $previousCompletedCount > 0
                        ? round($previousCompletedTotal / $previousCompletedCount, 2)
                        : 0,
                ],
            ],
            'overdueAging' => $overdueAging,
            'cashFlow' => $cashFlow,
            'forecast' => $forecast,
            'expenseChart' => [
                'labels' => $expensesByCategory->map(
                    fn ($expense) => (new AccountPayable(['category' => $expense->category]))->categoryLabel(),
                )->values(),
                'values' => $expensesByCategory->pluck('total')->map(fn ($total) => round((float) $total, 2))->values(),
            ],
            'paymentMethodChart' => [
                'labels' => $paymentMethods->map(fn ($item) => $methodLabels[$item->method] ?? ucfirst($item->method))->values(),
                'values' => $paymentMethods->pluck('total')->map(fn ($total) => round((float) $total, 2))->values(),
            ],
            'orderStatusChart' => $orderStatusChart,
            'completedTrend' => $completedTrend,
            'topVehicles' => $topVehicles,
            'customerRetention' => $newAndReturningCustomers,
            'topSuppliers' => $topSuppliers,
            'upcomingPayables' => $upcomingPayables,
            'topOverdueCustomers' => $topOverdueCustomers,
            'granularity' => $granularity,
        ];
    }

    private function settledTotal(
        string $installmentsTable,
        string $accountsTable,
        string $foreignKey,
        string $amountColumn,
        int $companyId,
        Carbon $from,
        Carbon $to,
    ): float {
        return (float) DB::table($installmentsTable.' as installment')
            ->join($accountsTable.' as account', 'account.id', '=', 'installment.'.$foreignKey)
            ->where('account.company_id', $companyId)
            ->where('installment.status', 'paid')
            ->whereBetween('installment.paid_at', [$from, $to])
            ->sum('installment.'.$amountColumn);
    }

    private function settledByPeriod(
        string $installmentsTable,
        string $accountsTable,
        string $foreignKey,
        string $amountColumn,
        int $companyId,
        Carbon $from,
        Carbon $to,
        string $granularity,
    ): array {
        $dateExpression = $this->dateGroupExpression('installment.paid_at', $granularity);

        return DB::table($installmentsTable.' as installment')
            ->join($accountsTable.' as account', 'account.id', '=', 'installment.'.$foreignKey)
            ->where('account.company_id', $companyId)
            ->where('installment.status', 'paid')
            ->whereBetween('installment.paid_at', [$from, $to])
            ->selectRaw($dateExpression.' as period')
            ->selectRaw('SUM(installment.'.$amountColumn.') as total')
            ->groupBy('period')
            ->pluck('total', 'period')
            ->all();
    }

    private function overdueReceivables(int $companyId): array
    {
        $outstanding = '(installment.amount + installment.interest + installment.fine - installment.discount - installment.received_amount)';
        $result = DB::table('receivable_installments as installment')
            ->join('accounts_receivable as account', 'account.id', '=', 'installment.account_receivable_id')
            ->where('account.company_id', $companyId)
            ->where('account.status', '!=', 'canceled')
            ->where('installment.status', 'pending')
            ->whereDate('installment.due_date', '<', now()->toDateString())
            ->selectRaw('COALESCE(SUM(CASE WHEN '.$outstanding.' > 0 THEN '.$outstanding.' ELSE 0 END), 0) as amount')
            ->selectRaw('COUNT(CASE WHEN '.$outstanding.' > 0 THEN 1 END) as count')
            ->first();

        return [
            'amount' => (float) $result->amount,
            'count' => (int) $result->count,
        ];
    }

    private function overdueByAge(int $companyId, Carbon $today): array
    {
        $outstanding = '(installment.amount + installment.interest + installment.fine - installment.discount - installment.received_amount)';
        $daysOverdue = DB::connection()->getDriverName() === 'sqlite'
            ? 'CAST(julianday(?) - julianday(installment.due_date) AS INTEGER)'
            : 'DATEDIFF(?, installment.due_date)';
        $bucketExpression = 'CASE'
            .' WHEN '.$daysOverdue.' <= 7 THEN \'1-7 dias\''
            .' WHEN '.$daysOverdue.' <= 30 THEN \'8-30 dias\''
            .' WHEN '.$daysOverdue.' <= 60 THEN \'31-60 dias\''
            .' ELSE \'Mais de 60 dias\' END';
        $asOfDate = $today->toDateString();

        $amounts = DB::table('receivable_installments as installment')
            ->join('accounts_receivable as account', 'account.id', '=', 'installment.account_receivable_id')
            ->where('account.company_id', $companyId)
            ->where('account.status', '!=', 'canceled')
            ->where('installment.status', 'pending')
            ->whereDate('installment.due_date', '<', $asOfDate)
            ->whereRaw($outstanding.' > 0')
            ->selectRaw($bucketExpression.' as bucket', [$asOfDate, $asOfDate, $asOfDate])
            ->selectRaw('SUM('.$outstanding.') as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        return [
            'labels' => ['1-7 dias', '8-30 dias', '31-60 dias', 'Mais de 60 dias'],
            'values' => [
                round((float) ($amounts['1-7 dias'] ?? 0), 2),
                round((float) ($amounts['8-30 dias'] ?? 0), 2),
                round((float) ($amounts['31-60 dias'] ?? 0), 2),
                round((float) ($amounts['Mais de 60 dias'] ?? 0), 2),
            ],
        ];
    }

    private function forecastTotals(
        string $installmentsTable,
        string $accountsTable,
        string $foreignKey,
        string $dueExpression,
        string $paidColumn,
        int $companyId,
        Carbon $today,
    ): array {
        $outstanding = '('.$dueExpression.' - installment.'.$paidColumn.')';
        $cappedOutstanding = 'CASE WHEN '.$outstanding.' > 0 THEN '.$outstanding.' ELSE 0 END';
        $firstWeekEnd = $today->copy()->addDays(7)->toDateString();
        $secondWeekEnd = $today->copy()->addDays(15)->toDateString();
        $monthEnd = $today->copy()->addDays(30)->toDateString();

        $result = DB::table($installmentsTable.' as installment')
            ->join($accountsTable.' as account', 'account.id', '=', 'installment.'.$foreignKey)
            ->where('account.company_id', $companyId)
            ->where('account.status', '!=', 'canceled')
            ->where('installment.status', 'pending')
            ->whereDate('installment.due_date', '>=', $today->toDateString())
            ->whereDate('installment.due_date', '<=', $monthEnd)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN installment.due_date <= ? THEN '.$cappedOutstanding.' ELSE 0 END), 0) as first_week',
                [$firstWeekEnd],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN installment.due_date > ? AND installment.due_date <= ? THEN '.$cappedOutstanding.' ELSE 0 END), 0) as second_week',
                [$firstWeekEnd, $secondWeekEnd],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN installment.due_date > ? THEN '.$cappedOutstanding.' ELSE 0 END), 0) as third_week',
                [$secondWeekEnd],
            )
            ->first();

        return [
            round((float) $result->first_week, 2),
            round((float) $result->second_week, 2),
            round((float) $result->third_week, 2),
        ];
    }

    private function buckets(Carbon $from, Carbon $to, string $granularity): array
    {
        $cursor = $granularity === 'day' ? $from->copy()->startOfDay() : $from->copy()->startOfMonth();
        $lastDate = $to->copy()->startOfDay();
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($lastDate)) {
            $buckets[] = [
                'key' => $granularity === 'day' ? $cursor->format('Y-m-d') : $cursor->format('Y-m'),
                'label' => $granularity === 'day' ? $cursor->format('d/m') : $cursor->format('m/Y'),
            ];
            $cursor->add($granularity === 'day' ? 1 : 1, $granularity === 'day' ? 'day' : 'month');
        }

        return $buckets;
    }

    private function completedByPeriod(int $companyId, Carbon $from, Carbon $to, string $granularity): array
    {
        $date = 'COALESCE(orders.delivery_date, orders.entry_date)';
        $dateExpression = $this->dateGroupExpression($date, $granularity);

        return DB::table('service_orders as orders')
            ->where('orders.company_id', $companyId)
            ->where('orders.status', 'completed')
            ->where(function ($query) use ($from, $to) {
                $query->whereBetween('orders.delivery_date', [$from->toDateString(), $to->toDateString()])
                    ->orWhere(function ($query) use ($from, $to) {
                        $query->whereNull('orders.delivery_date')
                            ->whereBetween('orders.entry_date', [$from->toDateString(), $to->toDateString()]);
                    });
            })
            ->selectRaw($dateExpression.' as period')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period')
            ->all();
    }

    private function customerRetentionByPeriod(
        int $companyId,
        Carbon $from,
        Carbon $to,
        string $granularity,
        array $buckets,
    ): array {
        $firstOrders = DB::table('service_orders as prior')
            ->where('prior.company_id', $companyId)
            ->where('prior.status', '!=', 'canceled')
            ->select('prior.customer_id')
            ->selectRaw('MIN(prior.entry_date) as first_entry_date')
            ->groupBy('prior.customer_id');
        $dateExpression = $this->dateGroupExpression('orders.entry_date', $granularity);

        $rows = DB::table('service_orders as orders')
            ->joinSub($firstOrders, 'first_orders', function ($join) {
                $join->on('first_orders.customer_id', '=', 'orders.customer_id');
            })
            ->where('orders.company_id', $companyId)
            ->where('orders.status', '!=', 'canceled')
            ->whereBetween('orders.entry_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw($dateExpression.' as period')
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN orders.entry_date = first_orders.first_entry_date THEN orders.customer_id END) as new_customers',
            )
            ->selectRaw(
                'COUNT(DISTINCT CASE WHEN orders.entry_date > first_orders.first_entry_date THEN orders.customer_id END) as returning_customers',
            )
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        return [
            'labels' => array_column($buckets, 'label'),
            'new' => array_map(fn (array $bucket) => (int) ($rows[$bucket['key']]->new_customers ?? 0), $buckets),
            'returning' => array_map(fn (array $bucket) => (int) ($rows[$bucket['key']]->returning_customers ?? 0), $buckets),
        ];
    }

    private function upcomingPayables(int $companyId, Carbon $today)
    {
        $outstanding = '(installment.amount - installment.discount + installment.interest_fine - installment.paid_amount)';

        return DB::table('payable_installments as installment')
            ->join('accounts_payable as account', 'account.id', '=', 'installment.account_payable_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'account.supplier_id')
            ->where('account.company_id', $companyId)
            ->where('account.status', '!=', 'canceled')
            ->where('installment.status', 'pending')
            ->whereDate('installment.due_date', '>=', $today->toDateString())
            ->whereDate('installment.due_date', '<=', $today->copy()->addDays(3)->toDateString())
            ->whereRaw($outstanding.' > 0')
            ->select([
                'account.id as account_id',
                'account.description',
                'installment.due_date',
                'suppliers.name as supplier_name',
            ])
            ->selectRaw($outstanding.' as outstanding')
            ->orderBy('installment.due_date')
            ->limit(5)
            ->get();
    }

    private function topOverdueCustomers(int $companyId, Carbon $today)
    {
        $outstanding = '(installment.amount + installment.interest + installment.fine - installment.discount - installment.received_amount)';

        return DB::table('receivable_installments as installment')
            ->join('accounts_receivable as account', 'account.id', '=', 'installment.account_receivable_id')
            ->join('customers', 'customers.id', '=', 'account.customer_id')
            ->where('account.company_id', $companyId)
            ->where('account.status', '!=', 'canceled')
            ->where('installment.status', 'pending')
            ->whereDate('installment.due_date', '<', $today->toDateString())
            ->whereRaw($outstanding.' > 0')
            ->select('account.customer_id', 'customers.name')
            ->selectRaw('SUM('.$outstanding.') as outstanding')
            ->groupBy('account.customer_id', 'customers.name')
            ->orderByDesc('outstanding')
            ->limit(5)
            ->get();
    }

    private function dateGroupExpression(string $column, string $granularity): string
    {
        $format = $granularity === 'day' ? '%Y-%m-%d' : '%Y-%m';

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('".$format."', ".$column.')'
            : 'DATE_FORMAT('.$column.", '".$format."')";
    }
}
