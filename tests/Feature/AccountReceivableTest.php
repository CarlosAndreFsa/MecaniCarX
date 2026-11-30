<?php

namespace Tests\Feature;

use App\Models\AccountReceivable;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountReceivableTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function employee_cannot_access_accounts_receivable(): void
    {
        $company = Company::factory()->create();
        $employee = User::factory()->for($company)->create([
            'role' => 'employee',
            'active' => true,
        ]);

        $this->actingAs($employee)
            ->get(route('accounts-receivable.index'))
            ->assertForbidden();
    }

    #[Test]
    public function admin_can_create_direct_account_with_installments(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $response = $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Serviço particular',
            'issue_date' => '2026-11-23',
            'total' => 300,
            'installments_count' => 3,
            'first_due_date' => '2026-11-23',
        ]);

        $account = AccountReceivable::first();

        $response->assertRedirect(route('accounts-receivable.show', $account));
        $this->assertDatabaseCount('receivable_installments', 3);
        $this->assertEquals('300.00', $account->total);
    }

    #[Test]
    public function immediate_payment_marks_account_as_paid(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Pagamento PIX',
            'issue_date' => '2026-11-23',
            'total' => 150,
            'installments_count' => 1,
            'first_due_date' => '2026-11-23',
            'immediate_payment' => 1,
            'payment_method' => 'pix',
        ]);

        $account = AccountReceivable::first();

        $this->assertSame('paid', $account->status);
        $this->assertDatabaseHas('receivable_installments', [
            'account_receivable_id' => $account->id,
            'status' => 'paid',
            'payment_method' => 'pix',
            'received_amount' => 150,
        ]);
    }

    #[Test]
    public function admin_can_filter_and_group_accounts_by_customer(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create(['name' => 'Cliente Agrupado']);

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta agrupada',
            'issue_date' => '2026-11-23',
            'total' => 100,
            'installments_count' => 1,
            'first_due_date' => '2026-12-10',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['success' => 'Filtros aplicados com sucesso.'])
            ->get(route('accounts-receivable.index', [
                'customer_id' => $customer->id,
                'group_by' => 'customer',
            ]));

        $response->assertOk();
        $response->assertSee('Cliente Agrupado');
        $response->assertSee('10/12/2026');
        $response->assertSee('Filtros aplicados com sucesso.')
            ->assertSee('setTimeout(() => show = false, 3000)', false)
            ->assertSee('aria-label="Fechar notificação"', false);
    }

    #[Test]
    public function admin_can_export_accounts_as_csv(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta CSV',
            'issue_date' => '2026-11-23',
            'total' => 90,
            'installments_count' => 1,
            'first_due_date' => '2026-12-01',
        ]);

        $this->actingAs($admin)
            ->get(route('accounts-receivable.export.csv'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin)
            ->get(route('accounts-receivable.print'))
            ->assertOk()
            ->assertSee('Juros')
            ->assertSee('Multa')
            ->assertSee('Desconto')
            ->assertSee('Valor devido')
            ->assertSee('Saldo');
    }

    #[Test]
    public function receivable_details_keep_the_sticky_summary_and_delivery_actions(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create([
            'phone' => '11999998888',
        ]);

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta para conferir detalhes',
            'issue_date' => '2026-11-23',
            'total' => 100,
            'installments_count' => 1,
            'first_due_date' => '2026-11-23',
        ]);
        $account = AccountReceivable::firstOrFail();

        $this->actingAs($admin)
            ->withSession(['success' => 'Recebimento concluído.'])
            ->get(route('accounts-receivable.show', $account))
            ->assertOk()
            ->assertSee('Recebimento concluído.')
            ->assertSee('setTimeout(() => show = false, 3000)', false)
            ->assertSee('aria-label="Fechar notificação"', false)
            ->assertSee('data-account-detail-header', false)
            ->assertSee('data-account-summary', false)
            ->assertSee('data-account-details-summary', false)
            ->assertSee('md:ml-auto md:w-auto md:max-w-3xl md:shrink-0 md:justify-end', false)
            ->assertSee('class="space-y-2"', false)
            ->assertSee('class="grid grid-cols-2 gap-2"', false)
            ->assertSee('class="w-full px-3 py-2 bg-green-600', false)
            ->assertSee(route('accounts-receivable.export.pdf', ['customer_id' => $customer->id]), false)
            ->assertSee(route('accounts-receivable.send-email'), false)
            ->assertSee('WhatsApp')
            ->assertSee('Registrar recebimento')
            ->assertSee('name="interest"', false)
            ->assertSee('name="fine"', false)
            ->assertSee('name="discount"', false)
            ->assertSee('name="paid_at"', false);
    }

    #[Test]
    public function receiving_adjustments_are_saved_and_used_to_calculate_the_remaining_balance(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta com encargos',
            'issue_date' => '2026-11-23',
            'total' => 100,
            'installments_count' => 1,
            'first_due_date' => '2026-11-23',
        ]);
        $account = AccountReceivable::firstOrFail();
        $installment = $account->installments()->firstOrFail();

        $this->actingAs($admin)->post(route('accounts-receivable.installments.receive', $installment), [
            'received_amount' => 80,
            'interest' => 5,
            'fine' => 10,
            'discount' => 15,
            'payment_method' => 'pix',
        ]);

        $this->assertDatabaseHas('receivable_installments', [
            'id' => $installment->id,
            'interest' => 5,
            'fine' => 10,
            'discount' => 15,
            'received_amount' => 80,
            'status' => 'pending',
        ]);
        $this->assertSame('partially_paid', $account->fresh()->status);

        $this->actingAs($admin)->post(route('accounts-receivable.installments.receive', $installment), [
            'received_amount' => 20,
            'interest' => 5,
            'fine' => 10,
            'discount' => 15,
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('receivable_installments', [
            'id' => $installment->id,
            'received_amount' => 100,
            'status' => 'paid',
        ]);
        $this->assertSame('paid', $account->fresh()->status);
    }

    #[Test]
    public function discount_can_clear_the_remaining_balance_without_an_additional_cash_receipt(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta com desconto de quitação',
            'issue_date' => '2026-11-23',
            'total' => 100,
            'installments_count' => 1,
            'first_due_date' => '2026-11-23',
        ]);
        $account = AccountReceivable::firstOrFail();
        $installment = $account->installments()->firstOrFail();

        $this->actingAs($admin)->post(route('accounts-receivable.installments.receive', $installment), [
            'received_amount' => 50,
            'payment_method' => 'cash',
        ]);
        $this->actingAs($admin)->post(route('accounts-receivable.installments.receive', $installment), [
            'received_amount' => 0,
            'discount' => 50,
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('receivable_installments', [
            'id' => $installment->id,
            'discount' => 50,
            'received_amount' => 50,
            'status' => 'paid',
        ]);
        $this->assertSame('paid', $account->fresh()->status);
    }

    #[Test]
    public function ungrouped_accounts_are_ordered_by_the_next_due_date_and_status_filters_work(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Recebida com vencimento posterior',
            'issue_date' => '2026-11-23',
            'total' => 100,
            'installments_count' => 1,
            'first_due_date' => '2026-12-10',
            'immediate_payment' => 1,
            'payment_method' => 'pix',
        ]);

        $paidAccount = AccountReceivable::firstOrFail();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Pendente com vencimento anterior',
            'issue_date' => '2026-11-23',
            'total' => 200,
            'installments_count' => 1,
            'first_due_date' => '2026-12-01',
        ]);

        $pendingAccount = AccountReceivable::latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Recebimento parcial',
            'issue_date' => '2026-11-23',
            'total' => 150,
            'installments_count' => 1,
            'first_due_date' => '2026-12-05',
        ]);
        $partialAccount = AccountReceivable::latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('accounts-receivable.installments.receive', $partialAccount->installments()->first()), [
            'received_amount' => 50,
            'payment_method' => 'cash',
        ]);

        $this->actingAs($admin)
            ->get(route('accounts-receivable.index'))
            ->assertOk()
            ->assertSee('Financeiro')
            ->assertSeeInOrder([
                '#' . $pendingAccount->id,
                '#' . $partialAccount->id,
                '#' . $paidAccount->id,
            ]);

        $this->actingAs($admin)
            ->get(route('accounts-receivable.index', ['status' => 'open']))
            ->assertOk()
            ->assertSee('#' . $pendingAccount->id)
            ->assertSee('#' . $partialAccount->id)
            ->assertDontSee('#' . $paidAccount->id);

        $this->actingAs($admin)
            ->get(route('accounts-receivable.index', ['status' => 'received']))
            ->assertOk()
            ->assertSee('#' . $partialAccount->id)
            ->assertSee('#' . $paidAccount->id)
            ->assertDontSee('#' . $pendingAccount->id);

        $this->actingAs($admin)
            ->get(route('accounts-receivable.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('#' . $paidAccount->id)
            ->assertDontSee('#' . $pendingAccount->id);
    }

    #[Test]
    public function due_date_range_must_match_the_same_installment(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Parcelas fora da faixa',
            'issue_date' => '2026-11-23',
            'total' => 200,
            'installments_count' => 2,
            'first_due_date' => '2026-11-01',
        ]);

        $account = AccountReceivable::firstOrFail();

        $this->actingAs($admin)
            ->get(route('accounts-receivable.index', [
                'from' => '2026-11-15',
                'to' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertDontSee('#' . $account->id);
    }

    #[Test]
    public function ungrouped_list_is_paginated_and_page_size_is_configurable(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        for ($number = 1; $number <= 17; $number++) {
            $account = AccountReceivable::create([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'description' => 'Conta de teste ' . $number,
                'issue_date' => '2026-11-23',
                'total' => 100,
                'status' => 'pending',
            ]);

            $account->installments()->create([
                'number' => 1,
                'due_date' => now()->addDays($number)->toDateString(),
                'amount' => 100,
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('accounts-receivable.index', ['group_by' => '']));

        $response->assertOk()
            ->assertSee('#1')
            ->assertSee('#10')
            ->assertDontSee('#11')
            ->assertSee('aria-label="Pagination Navigation"', false);
        $this->assertSame(10, substr_count($response->getContent(), 'data-installment-row='));
        $this->assertLessThan(
            strpos($response->getContent(), 'id="per-page"'),
            strpos($response->getContent(), 'data-installment-row='),
        );

        $response = $this->actingAs($admin)
            ->get(route('accounts-receivable.index', ['group_by' => '', 'per_page' => 25]));

        $response->assertOk()->assertSee('#17');
        $this->assertSame(17, substr_count($response->getContent(), 'data-installment-row='));
    }

    #[Test]
    public function bulk_receive_settles_only_selected_installments_and_preserves_partial_receipts(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta para baixa em lote',
            'issue_date' => '2026-11-23',
            'total' => 300,
            'installments_count' => 3,
            'first_due_date' => '2026-11-23',
        ]);

        $account = AccountReceivable::firstOrFail();
        $installments = $account->installments;
        $installments[1]->update([
            'interest' => 20,
            'fine' => 10,
            'discount' => 5,
        ]);

        $this->actingAs($admin)->post(route('accounts-receivable.installments.receive', $installments[0]), [
            'received_amount' => 30,
            'payment_method' => 'cash',
        ]);

        $response = $this->actingAs($admin)->post(route('accounts-receivable.bulk-receive'), [
            'installment_ids' => [$installments[1]->id],
            'payment_method' => 'pix',
            'paid_at' => '2026-12-01',
        ]);

        $response->assertRedirect(route('accounts-receivable.index'));
        $this->assertDatabaseHas('receivable_installments', [
            'id' => $installments[0]->id,
            'status' => 'pending',
            'received_amount' => 30,
            'payment_method' => 'cash',
        ]);
        $this->assertDatabaseHas('receivable_installments', [
            'id' => $installments[1]->id,
            'status' => 'paid',
            'received_amount' => 125,
            'payment_method' => 'pix',
            'interest' => 20,
            'fine' => 10,
            'discount' => 5,
        ]);
        $this->assertDatabaseHas('receivable_installments', [
            'id' => $installments[2]->id,
            'status' => 'pending',
            'received_amount' => 0,
        ]);
        $this->assertSame('2026-12-01', $installments[1]->fresh()->paid_at->toDateString());
        $this->assertSame('partially_paid', $account->fresh()->status);
    }

    #[Test]
    public function bulk_receive_rejects_installments_from_another_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $otherCompany = Company::factory()->create();
        $otherCustomer = Customer::factory()->for($otherCompany)->create();
        $otherAccount = AccountReceivable::create([
            'company_id' => $otherCompany->id,
            'customer_id' => $otherCustomer->id,
            'description' => 'Conta de outra empresa',
            'issue_date' => '2026-11-23',
            'total' => 100,
            'status' => 'pending',
        ]);
        $otherInstallment = $otherAccount->installments()->create([
            'number' => 1,
            'due_date' => '2026-11-23',
            'amount' => 100,
        ]);

        $this->actingAs($admin)
            ->from(route('accounts-receivable.index'))
            ->post(route('accounts-receivable.bulk-receive'), [
                'installment_ids' => [$otherInstallment->id],
                'payment_method' => 'pix',
                'paid_at' => '2026-12-01',
            ])
            ->assertSessionHasErrors('installment_ids');

        $this->assertDatabaseHas('receivable_installments', [
            'id' => $otherInstallment->id,
            'status' => 'pending',
            'received_amount' => 0,
        ]);
    }

    #[Test]
    public function ungrouped_list_shows_each_installment_in_due_date_order(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $customer = Customer::factory()->for($company)->create();

        $this->actingAs($admin)->post(route('accounts-receivable.store'), [
            'customer_id' => $customer->id,
            'description' => 'Conta em três parcelas',
            'issue_date' => '2026-11-23',
            'total' => 300,
            'installments_count' => 3,
            'first_due_date' => '2026-11-26',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('accounts-receivable.index', ['group_by' => '']));

        $response->assertOk()
            ->assertSeeInOrder([
                '26/11/2026',
                '26/12/2026',
                '26/01/2027',
            ])
            ->assertSee('1/3')
            ->assertSee('2/3')
            ->assertSee('3/3');

        $this->assertSame(3, substr_count($response->getContent(), 'data-installment-row='));
    }
}
