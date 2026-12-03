<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPreviewTest extends TestCase
{
    use RefreshDatabase;

    private const CSRF_TOKEN = 'client-preview-test-token';

    public function test_admin_can_preview_a_linked_client_in_local_environment_and_return(): void
    {
        app()->detectEnvironment(fn () => 'local');

        $company = Company::factory()->create();
        $customer = Customer::factory()->for($company)->create([
            'name' => 'Cliente para simulação',
        ]);
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
            'password_must_be_changed' => false,
        ]);
        $client = User::factory()->for($company)->create([
            'role' => 'client',
            'customer_id' => $customer->id,
            'active' => true,
            'password_must_be_changed' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('customer.show', $customer))
            ->assertOk()
            ->assertSee('Simular portal do cliente');

        $this->withSession(['_token' => self::CSRF_TOKEN])
            ->post(route('client-preview.start', $customer), ['_token' => self::CSRF_TOKEN])
            ->assertRedirect(route('painel'));
        $this->assertAuthenticatedAs($client);

        $this->get(route('painel'))
            ->assertOk()
            ->assertSee('Olá, Cliente para simulação')
            ->assertSee('Modo de simulação')
            ->assertSee('Voltar para administração');

        $this->withSession(['_token' => self::CSRF_TOKEN])
            ->post(route('client-preview.stop'), ['_token' => self::CSRF_TOKEN])
            ->assertRedirect(route('painel'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_client_preview_is_unavailable_outside_local_environment(): void
    {
        app()->detectEnvironment(fn () => 'testing');

        $company = Company::factory()->create();
        $customer = Customer::factory()->for($company)->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
            'password_must_be_changed' => false,
        ]);

        $this->actingAs($admin)
            ->withSession(['_token' => self::CSRF_TOKEN])
            ->post(route('client-preview.start', $customer), ['_token' => self::CSRF_TOKEN])
            ->assertNotFound();

        $this->get(route('customer.show', $customer))
            ->assertOk()
            ->assertDontSee('Simular portal do cliente');
    }

    public function test_admin_cannot_preview_a_customer_from_another_company(): void
    {
        app()->detectEnvironment(fn () => 'local');

        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
            'password_must_be_changed' => false,
        ]);
        $otherCustomer = Customer::factory()->for($otherCompany)->create();

        $this->actingAs($admin)
            ->withSession(['_token' => self::CSRF_TOKEN])
            ->post(route('client-preview.start', $otherCustomer), ['_token' => self::CSRF_TOKEN])
            ->assertNotFound();
    }
}
