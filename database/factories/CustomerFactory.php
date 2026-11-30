<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Customer::class;

    public function definition(): array
    {
        $cnpjBase = $this->faker->unique()->numerify('############');

        return [
            'name' => $this->faker->name(),
            'name_fantasy' => $this->faker->company(),
            'email' => $this->faker->unique()->safeEmail(),
            'cpf_cnpj' => $this->appendCnpjCheckDigits($cnpjBase),
            'phone' => $this->faker->phoneNumber(),
            'active' => $this->faker->boolean(90), // 90% chance of being active
            'website' => $this->faker->url(),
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
