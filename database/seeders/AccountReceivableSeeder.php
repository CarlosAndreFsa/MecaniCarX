<?php

namespace Database\Seeders;

use App\Models\AccountReceivable;
use App\Models\Company;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountReceivableSeeder extends Seeder
{
    private const TARGET_ACCOUNTS = 50;

    public function run(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();
        $existingCount = AccountReceivable::where('company_id', $company->id)->count();
        $missingCount = max(0, self::TARGET_ACCOUNTS - $existingCount);

        $customerIds = Customer::query()
            ->where('company_id', $company->id)
            ->pluck('id')
            ->all();

        if ($customerIds === []) {
            $customerIds[] = Customer::factory()->for($company)->create()->id;
        }

        $scenarios = ['pending', 'partially_paid', 'paid', 'canceled'];
        $paymentMethods = ['cash', 'pix', 'card'];

        for ($offset = 0; $offset < $missingCount; $offset++) {
            $index = $existingCount + $offset;
            $scenario = $scenarios[$index % count($scenarios)];

            DB::transaction(function () use ($company, $customerIds, $paymentMethods, $scenario, $index) {
                $totalCents = fake()->numberBetween(50000, 2500000);
                $installmentCount = fake()->numberBetween(1, 6);
                $baseCents = intdiv($totalCents, $installmentCount);
                $extraCents = $totalCents % $installmentCount;
                $issueDate = Carbon::instance(fake()->dateTimeBetween('-9 months', '-1 day'));
                $firstDueDate = $issueDate->copy()->addDays(fake()->numberBetween(0, 120));

                $account = AccountReceivable::create([
                    'company_id' => $company->id,
                    'customer_id' => fake()->randomElement($customerIds),
                    'description' => fake()->sentence(4),
                    'issue_date' => $issueDate->toDateString(),
                    'total' => $totalCents / 100,
                    'status' => 'pending',
                    'notes' => fake()->optional()->sentence(),
                ]);

                for ($number = 1; $number <= $installmentCount; $number++) {
                    $amountCents = $baseCents + ($number <= $extraCents ? 1 : 0);
                    $interestCents = ($index + $number) % 3 === 0
                        ? fake()->numberBetween(100, min(5000, $amountCents))
                        : 0;
                    $fineCents = ($index + $number) % 4 === 0
                        ? fake()->numberBetween(100, min(5000, $amountCents))
                        : 0;
                    $discountCents = ($index + $number) % 5 === 0
                        ? fake()->numberBetween(100, min(5000, $amountCents))
                        : 0;
                    $amountDueCents = max(0, $amountCents + $interestCents + $fineCents - $discountCents);
                    $receivedCents = match ($scenario) {
                        'paid' => $amountDueCents,
                        'partially_paid' => $number === 1 ? intdiv($amountDueCents, 2) : 0,
                        default => 0,
                    };
                    $status = $scenario === 'canceled'
                        ? 'canceled'
                        : ($receivedCents >= $amountDueCents && $scenario === 'paid' ? 'paid' : 'pending');
                    $paymentMethod = $receivedCents > 0
                        ? fake()->randomElement($paymentMethods)
                        : null;

                    $account->installments()->create([
                        'number' => $number,
                        'due_date' => $number === 1
                            ? $firstDueDate->toDateString()
                            : $firstDueDate->copy()->addMonthsNoOverflow($number - 1)->toDateString(),
                        'amount' => $amountCents / 100,
                        'interest' => $interestCents / 100,
                        'fine' => $fineCents / 100,
                        'discount' => $discountCents / 100,
                        'received_amount' => $receivedCents / 100,
                        'status' => $status,
                        'payment_method' => $paymentMethod,
                        'paid_at' => $receivedCents > 0 ? fake()->dateTimeBetween('-3 months', 'now') : null,
                        'notes' => fake()->optional()->sentence(),
                    ]);
                }

                if ($scenario === 'canceled') {
                    $account->update(['status' => 'canceled']);
                } else {
                    $account->refreshStatus();
                }
            });
        }
    }
}
