<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\Vehicle;
use Database\Seeders\ServiceOrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ServiceOrderSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function seeder_creates_orders_with_matching_customers_and_vehicles_without_duplicates(): void
    {
        $company = Company::factory()->create();

        $this->seed(ServiceOrderSeeder::class);
        $this->seed(ServiceOrderSeeder::class);

        $orders = ServiceOrder::where('company_id', $company->id)->with('vehicle')->get();

        $this->assertCount(50, $orders);
        $this->assertGreaterThanOrEqual(50, Customer::where('company_id', $company->id)->count());
        $this->assertGreaterThan(0, Vehicle::where('company_id', $company->id)->count());

        foreach (['open', 'in_progress', 'completed', 'canceled'] as $status) {
            $this->assertGreaterThan(
                0,
                ServiceOrder::where('company_id', $company->id)->where('status', $status)->count(),
            );
        }

        foreach ($orders as $order) {
            $this->assertSame($company->id, $order->company_id);
            $this->assertSame($order->customer_id, $order->vehicle->customer_id);
            $this->assertSame($company->id, $order->vehicle->company_id);
            $this->assertSame(
                number_format((float) $order->labor_cost + (float) $order->parts_cost, 2, '.', ''),
                number_format((float) $order->total, 2, '.', ''),
            );
        }
    }
}
