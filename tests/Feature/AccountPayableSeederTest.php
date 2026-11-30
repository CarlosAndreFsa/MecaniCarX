<?php

namespace Tests\Feature;

use App\Models\AccountPayable;
use App\Models\Company;
use App\Models\PayableInstallment;
use App\Models\Supplier;
use Database\Seeders\AccountPayableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountPayableSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function account_payable_seeder_creates_varied_accounts_and_installments_without_duplicates(): void
    {
        $company = Company::factory()->create();
        Supplier::factory()->for($company)->create();

        $this->seed(AccountPayableSeeder::class);
        $this->seed(AccountPayableSeeder::class);

        $this->assertSame(50, AccountPayable::where('company_id', $company->id)->count());
        $this->assertGreaterThanOrEqual(50, PayableInstallment::count());

        foreach (['pending', 'partially_paid', 'paid', 'canceled'] as $status) {
            $this->assertGreaterThan(
                0,
                AccountPayable::where('company_id', $company->id)->where('status', $status)->count(),
            );
        }

        $this->assertGreaterThan(0, AccountPayable::where('company_id', $company->id)->whereNotNull('supplier_id')->count());
        $this->assertGreaterThan(0, AccountPayable::where('company_id', $company->id)->whereNull('supplier_id')->count());
    }
}
