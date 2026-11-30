<?php

namespace Tests\Feature;

use App\Models\AccountPayable;
use App\Models\Company;
use App\Models\PayableInstallment;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountPayableModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function account_payable_models_expose_their_relations_and_cast_financial_fields(): void
    {
        $company = Company::factory()->create();
        $supplier = Supplier::factory()->for($company)->create();
        $account = AccountPayable::create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'category' => 'parts',
            'description' => 'Compra de peças',
            'issue_date' => '2026-11-29',
            'total' => 100,
        ]);
        $installment = $account->installments()->create([
            'number' => 1,
            'due_date' => '2026-12-10',
            'amount' => 100,
        ]);

        $this->assertSame('2026-11-29', $account->issue_date->toDateString());
        $this->assertSame('100.00', $account->total);
        $this->assertTrue($account->supplier->is($supplier));
        $this->assertTrue($account->installments->first()->is($installment));
        $this->assertSame('100.00', $installment->amount);
        $this->assertSame('2026-12-10', $installment->due_date->toDateString());
    }

    #[Test]
    public function account_categories_have_portuguese_display_labels(): void
    {
        $account = new AccountPayable;
        $labels = [
            'parts' => 'Peças',
            'utilities' => 'Contas de consumo',
            'rent' => 'Aluguel',
            'payroll' => 'Folha de pagamento',
            'taxes' => 'Impostos',
            'other' => 'Outros',
        ];

        foreach ($labels as $category => $label) {
            $account->category = $category;
            $this->assertSame($label, $account->categoryLabel());
        }
    }

    #[Test]
    public function account_status_tracks_partial_and_complete_payments_but_preserves_cancellation(): void
    {
        $company = Company::factory()->create();
        $account = AccountPayable::create([
            'company_id' => $company->id,
            'category' => 'utilities',
            'description' => 'Conta de energia',
            'issue_date' => '2026-11-29',
            'total' => 100,
        ]);
        $installment = PayableInstallment::create([
            'account_payable_id' => $account->id,
            'number' => 1,
            'due_date' => '2026-12-10',
            'amount' => 100,
            'paid_amount' => 25,
        ]);

        $account->refreshStatus();
        $this->assertSame('partially_paid', $account->fresh()->status);

        $installment->update([
            'paid_amount' => 100,
            'status' => 'paid',
        ]);
        $account->refreshStatus();
        $this->assertSame('paid', $account->fresh()->status);

        $account->update(['status' => 'canceled']);
        $account->refreshStatus();
        $this->assertSame('canceled', $account->fresh()->status);
    }
}
