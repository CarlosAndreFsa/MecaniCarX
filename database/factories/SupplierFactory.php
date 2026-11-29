<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        $cnpjBase = fake()->unique()->numerify('############');

        return [
            'company_id' => Company::factory(),
            'name' => fake()->company(),
            'name_fantasy' => fake()->company(),
            'cpf_cnpj' => $this->appendCnpjCheckDigits($cnpjBase),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'website' => fake()->url(),
            'active' => true,
        ];
    }

    private function appendCnpjCheckDigits(string $base): string
    {
        $firstDigit = $this->calculateCnpjCheckDigit($base, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        $secondDigit = $this->calculateCnpjCheckDigit(
            $base.$firstDigit,
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );

        return $base.$firstDigit.$secondDigit;
    }

    private function calculateCnpjCheckDigit(string $base, array $weights): string
    {
        $sum = 0;

        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * $weights[$index];
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
