<?php

namespace Tests\Feature;

use App\Models\AccountPayable;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountPayableSettlementTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function listing_is_ordered_by_due_date_and_offers_individual_and_bulk_actions(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $supplier = Supplier::factory()->for($company)->create(['name' => 'Fornecedor do teste']);

        $laterAccount = AccountPayable::factory()->for($company)->create([
            'status' => 'partially_paid',
            'supplier_id' => $supplier->id,
            'description' => 'Vence depois',
        ]);
        $laterAccount->installments()->create([
            'number' => 1,
            'due_date' => now()->subDays(5)->toDateString(),
            'amount' => 100,
            'paid_amount' => 100,
            'status' => 'paid',
        ]);
        $laterAccount->installments()->create([
            'number' => 2,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 100,
        ]);

        $earlierAccount = AccountPayable::factory()->for($company)->create([
            'supplier_id' => $supplier->id,
            'description' => 'Vence primeiro',
        ]);
        $earlierAccount->installments()->create([
            'number' => 1,
            'due_date' => now()->addDays(2)->toDateString(),
            'amount' => 100,
        ]);

        $this->actingAs($admin)
            ->withSession(['success' => 'Baixa concluída.'])
            ->get(route('accounts-payable.index'))
            ->assertOk()
            ->assertSee('Baixa concluída.')
            ->assertSee('setTimeout(() => show = false, 3000)', false)
            ->assertSee('aria-label="Fechar notificação"', false)
            ->assertSeeInOrder(['Vence primeiro', 'Vence depois'])
            ->assertSee('form="bulk-payment-form"', false)
            ->assertSee('name="installment_ids[]"', false)
            ->assertSee('name="payment_method"', false)
            ->assertSee('name="paid_at"', false)
            ->assertSee('data-payable-amount="100.00"', false)
            ->assertSee('R$ 0,00 a pagar')
            ->assertSee('data-all-statuses', false)
            ->assertSee('data-sticky-financial-actions', false)
            ->assertSee('sticky top-0', false)
            ->assertSee(route('accounts-payable.export.csv'), false)
            ->assertSee(route('accounts-payable.export.pdf'), false)
            ->assertSee(route('accounts-payable.print'), false)
            ->assertSee(route('accounts-payable.create'), false)
            ->assertDontSee('>Pagar</a>', false)
            ->assertDontSee('#parcela-', false)
            ->assertSee('Ver')
            ->assertSee('Contas a Pagar')
            ->assertSee(route('accounts-payable.show', $earlierAccount), false);
    }

    #[Test]
    public function admin_can_open_the_new_account_form_and_create_installments(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $supplier = Supplier::factory()->for($company)->create(['name' => 'Fornecedor para pagar']);

        $this->actingAs($admin)
            ->get(route('accounts-payable.create'))
            ->assertOk()
            ->assertSee('Nova Conta a Pagar')
            ->assertSee('name="supplier_id"', false)
            ->assertSee('name="first_due_date"', false)
            ->assertSee('Fornecedor para pagar');

        $response = $this->post(route('accounts-payable.store'), [
            'supplier_id' => $supplier->id,
            'category' => 'parts',
            'document_number' => 'NF-100',
            'description' => 'Compra de peças',
            'issue_date' => '2026-11-29',
            'total' => 100.01,
            'installments_count' => 3,
            'first_due_date' => '2026-12-15',
            'notes' => 'Pagamento parcelado',
        ]);

        $account = AccountPayable::query()->where('description', 'Compra de peças')->firstOrFail();

        $response
            ->assertRedirect(route('accounts-payable.show', $account))
            ->assertSessionHas('success', 'Conta a pagar criada com sucesso.');

        $this->assertDatabaseHas('accounts_payable', [
            'id' => $account->id,
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'created_by' => $admin->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('payable_installments', [
            'account_payable_id' => $account->id,
            'number' => 1,
            'amount' => 33.34,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('payable_installments', [
            'account_payable_id' => $account->id,
            'number' => 3,
            'amount' => 33.33,
            'status' => 'pending',
        ]);

        $installments = $account->installments()->orderBy('number')->get();
        $this->assertSame('2026-12-15', $installments[0]->due_date->toDateString());
        $this->assertSame('2027-01-15', $installments[1]->due_date->toDateString());
        $this->assertSame('2027-02-15', $installments[2]->due_date->toDateString());
    }

    #[Test]
    public function payable_print_and_export_actions_respect_the_selected_filters(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $account = AccountPayable::factory()->for($company)->create([
            'description' => 'Conta do relatório',
        ]);
        $account->installments()->create([
            'number' => 1,
            'due_date' => '2026-12-10',
            'amount' => 125,
        ]);

        $otherCompany = Company::factory()->create();
        $otherAccount = AccountPayable::factory()->for($otherCompany)->create([
            'description' => 'Conta de outra empresa',
        ]);
        $otherAccount->installments()->create([
            'number' => 1,
            'due_date' => '2026-12-10',
            'amount' => 300,
        ]);

        $filters = [
            'search' => 'Conta do relatório',
            'status' => ['all'],
        ];

        $this->actingAs($admin)
            ->get(route('accounts-payable.print', $filters))
            ->assertOk()
            ->assertSee('Conta do relatório')
            ->assertDontSee('Conta de outra empresa');

        $this->get(route('accounts-payable.print', array_merge($filters, ['format' => 'thermal'])))
            ->assertOk()
            ->assertSee('80mm auto');

        $this->get(route('accounts-payable.export.csv', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->get(route('accounts-payable.export.pdf', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    #[Test]
    public function listing_defaults_to_open_statuses_and_can_filter_multiple_statuses(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);

        $pendingAccount = AccountPayable::factory()->for($company)->create([
            'status' => 'pending',
            'description' => 'Conta pendente',
        ]);
        $pendingAccount->installments()->create([
            'number' => 1,
            'due_date' => '2026-12-10',
            'amount' => 100,
        ]);

        $partialAccount = AccountPayable::factory()->for($company)->create([
            'status' => 'partially_paid',
            'description' => 'Conta parcial',
        ]);
        $partialAccount->installments()->create([
            'number' => 1,
            'due_date' => '2026-12-11',
            'amount' => 100,
            'paid_amount' => 25,
        ]);

        $paidAccount = AccountPayable::factory()->for($company)->create([
            'status' => 'paid',
            'description' => 'Conta quitada',
        ]);
        $paidInstallment = $paidAccount->installments()->create([
            'number' => 1,
            'due_date' => '2026-11-10',
            'amount' => 100,
            'paid_amount' => 100,
            'status' => 'paid',
            'paid_at' => '2026-11-15 10:30:00',
            'payment_method' => 'pix',
        ]);

        $canceledAccount = AccountPayable::factory()->for($company)->create([
            'status' => 'canceled',
            'description' => 'Conta cancelada',
        ]);
        $canceledAccount->installments()->create([
            'number' => 1,
            'due_date' => '2026-11-12',
            'amount' => 100,
            'status' => 'canceled',
        ]);

        $this->actingAs($admin)
            ->get(route('accounts-payable.index'))
            ->assertOk()
            ->assertSee('Conta pendente')
            ->assertSee('Conta parcial')
            ->assertDontSee('Conta quitada');

        $this->get(route('accounts-payable.index', [
            'status' => ['pending', 'paid'],
        ]))
            ->assertOk()
            ->assertSee('Conta pendente')
            ->assertSee('Conta quitada')
            ->assertDontSee('Conta parcial')
            ->assertSee('15/11/2026')
            ->assertSee('1/1 · 10/11/2026')
            ->assertSee('Cancelar pagamento')
            ->assertSee(route('accounts-payable.installments.cancel-payment', $paidInstallment), false);

        $this->get(route('accounts-payable.index', [
            'status' => ['all'],
        ]))
            ->assertOk()
            ->assertSee('Conta pendente')
            ->assertSee('Conta parcial')
            ->assertSee('Conta quitada')
            ->assertSee('Conta cancelada');
    }

    #[Test]
    public function bulk_payment_settles_only_selected_installments_using_one_method_and_date(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);

        $selectedAccount = AccountPayable::factory()->for($company)->create([
            'status' => 'partially_paid',
            'total' => 100,
        ]);
        $partiallyPaidInstallment = $selectedAccount->installments()->create([
            'number' => 1,
            'due_date' => now()->toDateString(),
            'amount' => 50,
            'discount' => 5,
            'interest_fine' => 2,
            'paid_amount' => 10,
        ]);
        $openInstallment = $selectedAccount->installments()->create([
            'number' => 2,
            'due_date' => now()->addMonth()->toDateString(),
            'amount' => 50,
        ]);

        $otherSelectedAccount = AccountPayable::factory()->for($company)->create(['total' => 25]);
        $otherSelectedInstallment = $otherSelectedAccount->installments()->create([
            'number' => 1,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => 25,
        ]);

        $this->actingAs($admin)
            ->post(route('accounts-payable.bulk-pay'), [
                'installment_ids' => [$partiallyPaidInstallment->id, $otherSelectedInstallment->id],
                'payment_method' => 'transfer',
                'paid_at' => '2026-11-29',
            ])
            ->assertRedirect(route('accounts-payable.index'))
            ->assertSessionHas('success', '2 parcelas baixadas com sucesso.');

        $this->assertDatabaseHas('payable_installments', [
            'id' => $partiallyPaidInstallment->id,
            'paid_amount' => 47,
            'discount' => 5,
            'interest_fine' => 2,
            'payment_method' => 'transfer',
            'paid_by' => $admin->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('payable_installments', [
            'id' => $openInstallment->id,
            'paid_amount' => 0,
            'payment_method' => null,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('payable_installments', [
            'id' => $otherSelectedInstallment->id,
            'paid_amount' => 25,
            'payment_method' => 'transfer',
            'status' => 'paid',
        ]);
        $this->assertSame('partially_paid', $selectedAccount->fresh()->status);
        $this->assertSame('paid', $otherSelectedAccount->fresh()->status);
    }

    #[Test]
    public function individual_payment_remains_available_from_the_account_details(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $supplier = Supplier::factory()->for($company)->create(['name' => 'Fornecedor detalhado']);
        $account = AccountPayable::factory()->for($company)->create([
            'supplier_id' => $supplier->id,
            'total' => 100,
        ]);
        $installment = $account->installments()->create([
            'number' => 1,
            'due_date' => now()->toDateString(),
            'amount' => 100,
        ]);

        $this->actingAs($admin)
            ->withSession(['success' => 'Detalhes atualizados.'])
            ->get(route('accounts-payable.show', $account))
            ->assertOk()
            ->assertSee('Detalhes atualizados.')
            ->assertSee('setTimeout(() => show = false, 3000)', false)
            ->assertSee('aria-label="Fechar notificação"', false)
            ->assertSee('data-account-detail-header', false)
            ->assertSee('data-account-summary', false)
            ->assertSee('data-account-details-summary', false)
            ->assertSeeInOrder(['data-account-detail-header', 'data-account-summary', 'data-account-details-summary'], false)
            ->assertSee('sticky top-0', false)
            ->assertSee('Voltar')
            ->assertSee('Fornecedor detalhado')
            ->assertSee('Categoria')
            ->assertSee('Juros e multa')
            ->assertSee('name="interest_fine"', false)
            ->assertSee('name="discount"', false);

        $this->post(route('accounts-payable.installments.pay', $installment), [
            'paid_amount' => 97,
            'discount' => 5,
            'interest_fine' => 2,
            'payment_method' => 'pix',
        ])->assertRedirect();

        $this->assertSame('paid', $account->fresh()->status);
        $this->assertDatabaseHas('payable_installments', [
            'id' => $installment->id,
            'paid_amount' => 97,
            'status' => 'paid',
        ]);
    }

    #[Test]
    public function paid_installment_payment_can_be_canceled_and_reopened(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $account = AccountPayable::factory()->for($company)->create([
            'status' => 'paid',
            'total' => 80,
        ]);
        $installment = $account->installments()->create([
            'number' => 1,
            'due_date' => '2026-11-20',
            'amount' => 80,
            'paid_amount' => 80,
            'status' => 'paid',
            'payment_method' => 'pix',
            'paid_at' => '2026-11-29 12:00:00',
            'paid_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('accounts-payable.installments.cancel-payment', $installment))
            ->assertRedirect();

        $this->assertDatabaseHas('payable_installments', [
            'id' => $installment->id,
            'paid_amount' => 0,
            'status' => 'pending',
            'payment_method' => null,
            'paid_at' => null,
            'paid_by' => null,
        ]);
        $this->assertSame('pending', $account->fresh()->status);
    }
}
