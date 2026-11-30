<?php

namespace Database\Seeders;

use App\Models\AccountPayable;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountPayableSeeder extends Seeder
{
    private const TARGET_ACCOUNTS = 50;

    public function run(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();
        $existingCount = AccountPayable::where('company_id', $company->id)->count();
        $missingCount = max(0, self::TARGET_ACCOUNTS - $existingCount);

        $supplierIds = Supplier::query()
            ->where('company_id', $company->id)
            ->pluck('id')
            ->all();
        $userIds = User::query()
            ->where('company_id', $company->id)
            ->pluck('id')
            ->all();

        $scenarios = ['pending', 'partially_paid', 'paid', 'canceled'];

        for ($offset = 0; $offset < $missingCount; $offset++) {
            $index = $existingCount + $offset;
            $scenario = $scenarios[$index % count($scenarios)];

            DB::transaction(function () use ($company, $supplierIds, $userIds, $scenario, $index) {
                $totalCents = fake()->numberBetween(50000, 2500000);
                $installmentCount = fake()->numberBetween(1, 6);
                $baseCents = intdiv($totalCents, $installmentCount);
                $extraCents = $totalCents % $installmentCount;
                $firstDueDate = Carbon::instance(fake()->dateTimeBetween('-3 months', '+3 months'));
                $paymentMethods = ['cash', 'pix', 'boleto', 'card', 'transfer'];

                $account = AccountPayable::factory()
                    ->for($company)
                    ->create([
                        'supplier_id' => $supplierIds !== [] && $index % 5 !== 0
                            ? fake()->randomElement($supplierIds)
                            : null,
                        'created_by' => $userIds !== [] ? fake()->randomElement($userIds) : null,
                        'total' => $totalCents / 100,
                    ]);

                for ($number = 1; $number <= $installmentCount; $number++) {
                    $amountCents = $baseCents + ($number <= $extraCents ? 1 : 0);
                    $paidAmount = 0;
                    $status = 'pending';
                    $paymentMethod = null;
                    $paidAt = null;
                    $paidBy = null;

                    if ($scenario === 'paid') {
                        $paidAmount = $amountCents;
                        $status = 'paid';
                    } elseif ($scenario === 'partially_paid' && $number === 1) {
                        $paidAmount = intdiv($amountCents, 2);
                    } elseif ($scenario === 'canceled') {
                        $status = 'canceled';
                    }

                    if ($paidAmount > 0) {
                        $paymentMethod = fake()->randomElement($paymentMethods);
                        $paidAt = fake()->dateTimeBetween('-3 months', 'now');
                        $paidBy = $userIds !== [] ? fake()->randomElement($userIds) : null;
                    }

                    $account->installments()->create([
                        'number' => $number,
                        'due_date' => $number === 1
                            ? $firstDueDate->toDateString()
                            : $firstDueDate->copy()->addMonthsNoOverflow($number - 1)->toDateString(),
                        'amount' => $amountCents / 100,
                        'paid_amount' => $paidAmount / 100,
                        'status' => $status,
                        'payment_method' => $paymentMethod,
                        'paid_at' => $paidAt,
                        'paid_by' => $paidBy,
                        'barcode' => $paymentMethod === 'boleto' ? fake()->numerify(str_repeat('#', 44)) : null,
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
