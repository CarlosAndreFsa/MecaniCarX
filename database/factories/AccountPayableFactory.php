<?php

namespace Database\Factories;

use App\Models\AccountPayable;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountPayable>
 */
class AccountPayableFactory extends Factory
{
    protected $model = AccountPayable::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'supplier_id' => null,
            'created_by' => null,
            'category' => fake()->randomElement(['parts', 'utilities', 'rent', 'payroll', 'taxes', 'other']),
            'document_number' => fake()->unique()->numerify('DOC-########'),
            'description' => fake()->sentence(4),
            'issue_date' => fake()->dateTimeBetween('-12 months', 'now')->format('Y-m-d'),
            'total' => fake()->randomFloat(2, 100, 25000),
            'status' => 'pending',
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
