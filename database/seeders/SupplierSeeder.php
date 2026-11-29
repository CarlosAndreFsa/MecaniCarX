<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();

        $existingCount = Supplier::where('company_id', $company->id)->count();
        $missingCount = max(0, 50 - $existingCount);

        Supplier::factory()
            ->count($missingCount)
            ->for($company)
            ->create();

        Supplier::where('company_id', $company->id)
            ->whereDoesntHave('address')
            ->get()
            ->each(function (Supplier $supplier) {
                $address = Address::factory()->make();
                $supplier->address()->create($address->getAttributes());
            });
    }
}
