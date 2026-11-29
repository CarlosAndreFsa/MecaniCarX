<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function customer_seeder_creates_fifty_addressed_customers_without_duplicates(): void
    {
        Company::factory()->create();

        $this->seed(\Database\Seeders\CustomerSeeder::class);
        $this->seed(\Database\Seeders\CustomerSeeder::class);

        $this->assertDatabaseCount('customers', 50);
        $this->assertDatabaseCount('addresses', 50);
    }
}
