<?php

namespace Tests\Feature;

use App\Models\AccountPayable;
use App\Models\AccountReceivable;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PayableInstallment;
use App\Models\ReceivableInstallment;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_calculates_company_scoped_cash_and_workshop_metrics(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(12, 0));
        $company = Company::factory()->create();
        $customer = Customer::factory()->for($company)->create();
        $user = User::factory()->create([
            'company_id' => $company->id,
            'active' => true,
            'role' => 'admin',
        ]);

        $receivedAccount = AccountReceivable::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'description' => 'Serviço concluído',
            'issue_date' => '2026-11-01',
            'total' => 100,
            'status' => 'paid',
        ]);
        ReceivableInstallment::create([
            'account_receivable_id' => $receivedAccount->id,
            'number' => 1,
            'due_date' => '2026-11-15',
            'amount' => 100,
            'received_amount' => 100,
            'status' => 'paid',
            'payment_method' => 'pix',
            'paid_at' => '2026-11-15 10:00:00',
        ]);

        $overdueAccount = AccountReceivable::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'description' => 'Parcela vencida',
            'issue_date' => '2026-10-01',
            'total' => 90,
            'status' => 'partially_paid',
        ]);
        ReceivableInstallment::create([
            'account_receivable_id' => $overdueAccount->id,
            'number' => 1,
            'due_date' => '2026-11-20',
            'amount' => 90,
            'received_amount' => 30,
            'status' => 'pending',
        ]);

        $futureReceivable = AccountReceivable::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'description' => 'Parcela futura',
            'issue_date' => '2026-11-01',
            'total' => 200,
            'status' => 'pending',
        ]);
        ReceivableInstallment::create([
            'account_receivable_id' => $futureReceivable->id,
            'number' => 1,
            'due_date' => '2026-12-03',
            'amount' => 200,
            'status' => 'pending',
        ]);

        $paidAccount = AccountPayable::factory()->for($company)->create([
            'category' => 'parts',
            'issue_date' => '2026-11-05',
            'total' => 40,
            'status' => 'paid',
        ]);
        PayableInstallment::create([
            'account_payable_id' => $paidAccount->id,
            'number' => 1,
            'due_date' => '2026-11-10',
            'amount' => 40,
            'paid_amount' => 40,
            'status' => 'paid',
            'paid_at' => '2026-11-10 10:00:00',
        ]);

        $futurePayable = AccountPayable::factory()->for($company)->create([
            'issue_date' => '2026-11-20',
            'total' => 50,
        ]);
        PayableInstallment::create([
            'account_payable_id' => $futurePayable->id,
            'number' => 1,
            'due_date' => '2026-12-02',
            'amount' => 50,
            'status' => 'pending',
        ]);

        ServiceOrder::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'number' => 'DASH-OS-001',
            'title' => 'Revisão',
            'labor_cost' => 200,
            'parts_cost' => 300,
            'total' => 500,
            'status' => 'completed',
            'entry_date' => '2026-11-25',
            'delivery_date' => '2026-11-28',
        ]);

        $otherCompany = Company::factory()->create();
        $otherCustomer = Customer::factory()->for($otherCompany)->create();
        $otherAccount = AccountReceivable::create([
            'company_id' => $otherCompany->id,
            'customer_id' => $otherCustomer->id,
            'description' => 'Não deve aparecer no painel',
            'issue_date' => '2026-11-01',
            'total' => 1000,
            'status' => 'paid',
        ]);
        ReceivableInstallment::create([
            'account_receivable_id' => $otherAccount->id,
            'number' => 1,
            'due_date' => '2026-11-15',
            'amount' => 1000,
            'received_amount' => 1000,
            'status' => 'paid',
            'paid_at' => '2026-11-15 10:00:00',
        ]);

        $response = $this->actingAs($user)->get(route('painel'));

        $response->assertOk()
            ->assertViewHas('kpis', function (array $kpis): bool {
                return $kpis['received']['value'] === 100.0
                    && $kpis['paid']['value'] === 40.0
                    && $kpis['balance']['value'] === 60.0
                    && $kpis['overdue']['value'] === 60.0
                    && $kpis['overdue']['count'] === 1
                    && $kpis['average_ticket']['value'] === 500.0;
            })
            ->assertViewHas('forecast', fn (array $forecast): bool => $forecast['receivables'][0] === 200.0
                && $forecast['payables'][0] === 50.0)
            ->assertViewHas('overdueAging', fn (array $aging): bool => $aging['values'] === [0.0, 60.0, 0.0, 0.0])
            ->assertViewHas('expenseChart', fn (array $chart): bool => $chart['labels']->all() === ['Peças']
                && $chart['values']->all() === [40.0])
            ->assertViewHas('paymentMethodChart', fn (array $chart): bool => $chart['labels']->all() === ['Pix']
                && $chart['values']->all() === [100.0])
            ->assertViewHas('topOverdueCustomers', fn ($customers): bool => $customers->count() === 1
                && (float) $customers->first()->outstanding === 60.0)
            ->assertViewHas('upcomingPayables', fn ($payables): bool => $payables->count() === 1)
            ->assertSee('Fluxo de caixa')
            ->assertSee('Maiores valores em atraso');
    }
}
