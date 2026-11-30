<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();

        $existingCount = Customer::where('company_id', $company->id)->count();
        $missingCount = max(0, 50 - $existingCount);

        Customer::factory()
            ->count($missingCount)
            ->for($company)
            ->create();

        Customer::where('company_id', $company->id)
            ->whereDoesntHave('address')
            ->get()
            ->each(function (Customer $customer) {
                $address = Address::factory()->make();
                $customer->address()->create($address->getAttributes());
            });
    }
}
