<?php

namespace Tests\Feature;

use App\Models\AccountReceivable;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ReceivableInstallment;
use Database\Seeders\AccountReceivableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountReceivableSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function seeder_creates_varied_accounts_and_adjusted_installments_without_duplicates(): void
    {
        $company = Company::factory()->create();
        Customer::factory()->count(5)->for($company)->create();

        $this->seed(AccountReceivableSeeder::class);
        $this->seed(AccountReceivableSeeder::class);

        $this->assertSame(50, AccountReceivable::where('company_id', $company->id)->count());
        $this->assertGreaterThanOrEqual(50, ReceivableInstallment::count());

        foreach (['pending', 'partially_paid', 'paid', 'canceled'] as $status) {
            $this->assertGreaterThan(
                0,
                AccountReceivable::where('company_id', $company->id)->where('status', $status)->count(),
            );
        }

        $this->assertGreaterThan(0, ReceivableInstallment::where('interest', '>', 0)->count());
        $this->assertGreaterThan(0, ReceivableInstallment::where('fine', '>', 0)->count());
        $this->assertGreaterThan(0, ReceivableInstallment::where('discount', '>', 0)->count());
    }
}
