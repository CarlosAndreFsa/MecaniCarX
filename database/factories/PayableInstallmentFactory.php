<?php

namespace Database\Factories;

use App\Models\AccountPayable;
use App\Models\PayableInstallment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayableInstallment>
 */
class PayableInstallmentFactory extends Factory
{
    protected $model = PayableInstallment::class;

    public function definition(): array
    {
        return [
            'account_payable_id' => AccountPayable::factory(),
            'paid_by' => null,
            'number' => 1,
            'due_date' => fake()->dateTimeBetween('-3 months', '+3 months')->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'discount' => 0,
            'interest_fine' => 0,
            'paid_amount' => 0,
            'status' => 'pending',
            'payment_method' => null,
            'barcode' => null,
            'paid_at' => null,
            'notes' => null,
        ];
    }
}
