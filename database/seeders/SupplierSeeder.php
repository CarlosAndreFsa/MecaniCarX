<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();

        $supplier = Supplier::firstOrCreate(
            [
                'company_id' => $company->id,
                'name' => 'Fornecedor de Peças Exemplo',
            ],
            [
                'name_fantasy' => 'Peças Exemplo',
                'email' => 'fornecedor@example.test',
                'phone' => '(11) 5555-0100',
                'active' => true,
            ]
        );

        $supplier->address()->updateOrCreate([], [
            'street' => 'Rua das Oficinas',
            'number' => '100',
            'district' => 'Centro',
            'city' => 'São Paulo',
            'state' => 'SP',
            'country' => 'Brasil',
            'zip_code' => '01000-000',
        ]);
    }
}
