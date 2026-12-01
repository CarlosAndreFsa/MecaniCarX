<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ServiceOrderSeeder extends Seeder
{
    private const TARGET_ORDERS = 50;

    public function run(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();
        $existingCount = ServiceOrder::where('company_id', $company->id)->count();
        $missingCount = max(0, self::TARGET_ORDERS - $existingCount);

        if ($missingCount === 0) {
            return;
        }

        $customerIds = Customer::query()
            ->where('company_id', $company->id)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($customerIds === []) {
            $this->call(CustomerSeeder::class);
            $customerIds = Customer::query()
                ->where('company_id', $company->id)
                ->orderBy('id')
                ->pluck('id')
                ->all();
        }
        if ($customerIds === []) {
            throw new RuntimeException('Não foi possível preparar clientes para gerar as ordens de serviço.');
        }

        $brandIds = Brand::query()->orderBy('id')->pluck('id')->all();
        if ($brandIds === []) {
            $this->call(BrandSeeder::class);
            $brandIds = Brand::query()->orderBy('id')->pluck('id')->all();
        }
        if ($brandIds === []) {
            throw new RuntimeException('Não foi possível preparar marcas para gerar os veículos das ordens de serviço.');
        }

        $vehiclesByCustomer = Vehicle::query()
            ->where('company_id', $company->id)
            ->orderBy('id')
            ->get()
            ->groupBy('customer_id');
        $scenarios = ['open', 'in_progress', 'completed', 'canceled'];
        $titles = [
            'Revisão preventiva',
            'Diagnóstico do sistema de freios',
            'Reparo do sistema elétrico',
            'Troca de óleo e filtros',
            'Alinhamento e balanceamento',
            'Revisão do motor',
        ];

        for ($offset = 0; $offset < $missingCount; $offset++) {
            $index = $existingCount + $offset;
            $scenario = $scenarios[$index % count($scenarios)];
            $customerId = $customerIds[$index % count($customerIds)];
            $numberSequence = $index + 1;

            do {
                $number = 'SEED-' . $company->id . '-' . str_pad((string) $numberSequence, 5, '0', STR_PAD_LEFT);
                $numberSequence++;
            } while (ServiceOrder::where('number', $number)->exists());

            $vehicle = $vehiclesByCustomer->get($customerId, collect())->first();
            if (! $vehicle) {
                $vehicle = Vehicle::create([
                    'company_id' => $company->id,
                    'customer_id' => $customerId,
                    'brand_id' => fake()->randomElement($brandIds),
                    'model' => fake()->randomElement(['Onix', 'Gol', 'Ka', 'Civic', 'Corolla', 'HB20', 'Argo']),
                    'plate' => $this->uniquePlate(),
                    'year' => fake()->numberBetween(2005, (int) date('Y')),
                    'color' => fake()->safeColorName(),
                    'vin' => strtoupper(fake()->bothify('#################')),
                ]);
                $vehiclesByCustomer->put($customerId, collect([$vehicle]));
            }

            $entryDate = Carbon::instance(fake()->dateTimeBetween('-12 months', '-45 days'));
            $deliveryDate = $scenario === 'completed'
                ? $entryDate->copy()->addDays(fake()->numberBetween(1, 30))->toDateString()
                : null;
            $deliveryTime = $deliveryDate ? fake()->time('H:i:s') : null;
            $laborCents = fake()->numberBetween(5000, 250000);
            $partsCents = fake()->numberBetween(0, 750000);

            DB::transaction(function () use (
                $company,
                $customerId,
                $deliveryDate,
                $deliveryTime,
                $entryDate,
                $laborCents,
                $number,
                $partsCents,
                $scenario,
                $titles,
                $vehicle,
            ) {
                ServiceOrder::create([
                    'company_id' => $company->id,
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicle->id,
                    'number' => $number,
                    'title' => fake()->randomElement($titles),
                    'technical_description' => fake()->paragraph(),
                    'customer_description' => fake()->sentence(),
                    'labor_cost' => $laborCents / 100,
                    'parts_cost' => $partsCents / 100,
                    'total' => ($laborCents + $partsCents) / 100,
                    'status' => $scenario,
                    'entry_date' => $entryDate->toDateString(),
                    'entry_time' => $entryDate->format('H:i:s'),
                    'delivery_date' => $deliveryDate,
                    'delivery_time' => $deliveryTime,
                ]);
            });
        }
    }

    private function uniquePlate(): string
    {
        do {
            $plate = strtoupper(fake()->bothify('???-####'));
        } while (Vehicle::where('plate', $plate)->exists());

        return $plate;
    }
}
