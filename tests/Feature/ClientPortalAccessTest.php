<?php

namespace Tests\Feature;

use App\Models\AccountReceivable;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Customer $customer;
    private User $client;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->customer = Customer::factory()->for($this->company)->create([
            'name' => 'Cliente Portal',
            'active' => true,
        ]);
        $this->client = User::factory()->for($this->company)->create([
            'role' => 'client',
            'customer_id' => $this->customer->id,
            'active' => true,
            'password_must_be_changed' => false,
        ]);
        $this->vehicle = Vehicle::factory()->create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'brand_id' => Brand::factory()->create()->id,
            'model' => 'Veículo do cliente',
            'plate' => 'ABC-1234',
        ]);
    }

    public function test_client_dashboard_and_menu_show_only_customer_portal_options(): void
    {
        $ownOrder = $this->createOrder($this->customer, $this->vehicle, [
            'number' => 'OS-PORTAL-OWN',
            'title' => 'Revisão do veículo',
            'total' => 999,
        ]);
        $otherCustomer = Customer::factory()->for($this->company)->create();
        $otherVehicle = Vehicle::factory()->create([
            'company_id' => $this->company->id,
            'customer_id' => $otherCustomer->id,
            'brand_id' => Brand::factory()->create()->id,
        ]);
        $this->createOrder($otherCustomer, $otherVehicle, [
            'number' => 'OS-PORTAL-OTHER',
            'title' => 'Outro cliente',
        ]);
        $this->createReceivable($this->customer, 'Saldo próprio', 120, 20, 'pending');
        $this->createReceivable($otherCustomer, 'Saldo de outro cliente', 900, 0, 'pending');

        $this->actingAs($this->client)
            ->get(route('painel'))
            ->assertOk()
            ->assertSee('Olá, Cliente Portal')
            ->assertSee('OS-PORTAL-OWN')
            ->assertDontSee('OS-PORTAL-OTHER')
            ->assertSee('R$ 100,00')
            ->assertDontSee('R$ 900,00')
            ->assertSee('Meus veículos')
            ->assertSee('Minhas OS')
            ->assertSee('Contas em aberto')
            ->assertDontSee('Fornecedores')
            ->assertDontSee('Contas a Pagar')
            ->assertDontSee('Agendamentos');
    }

    public function test_client_can_read_only_its_customer_record_and_vehicles(): void
    {
        $otherCustomer = Customer::factory()->for($this->company)->create();
        $otherVehicle = Vehicle::factory()->create([
            'company_id' => $this->company->id,
            'customer_id' => $otherCustomer->id,
            'brand_id' => Brand::factory()->create()->id,
        ]);

        $this->actingAs($this->client)
            ->get(route('customer.show', $this->customer))
            ->assertOk()
            ->assertSee('Cliente Portal')
            ->assertDontSee('Editar Cliente')
            ->assertDontSee('Cadastrar Veículo');

        $this->get(route('customer.show', $otherCustomer))->assertNotFound();
        $this->get(route('customer.index'))->assertForbidden();
        $this->get(route('customer.edit', $this->customer))->assertForbidden();
        $this->put(route('customer.update', $this->customer), ['name' => 'Alterado'])->assertForbidden();

        $this->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('ABC-1234')
            ->assertDontSee($otherVehicle->plate);
        $this->get(route('vehicles.show', $this->vehicle))
            ->assertOk()
            ->assertDontSee('Editar Veículo');
        $this->get(route('vehicles.show', $otherVehicle))->assertForbidden();
        $this->get(route('vehicles.edit', $this->vehicle))->assertForbidden();
        $this->post(route('vehicles.store'), [])->assertForbidden();
    }

    public function test_client_only_sees_own_service_orders_without_prices_or_internal_actions(): void
    {
        $ownOrder = $this->createOrder($this->customer, $this->vehicle, [
            'number' => 'OS-CLIENT-OWN',
            'title' => 'Serviço do cliente',
            'labor_cost' => 123.45,
            'parts_cost' => 67.89,
            'total' => 191.34,
        ]);
        $otherCustomer = Customer::factory()->for($this->company)->create();
        $otherVehicle = Vehicle::factory()->create([
            'company_id' => $this->company->id,
            'customer_id' => $otherCustomer->id,
            'brand_id' => Brand::factory()->create()->id,
        ]);
        $otherOrder = $this->createOrder($otherCustomer, $otherVehicle, [
            'number' => 'OS-CLIENT-OTHER',
            'title' => 'Serviço de outro cliente',
        ]);

        $this->actingAs($this->client)
            ->get(route('service-orders.index'))
            ->assertOk()
            ->assertSee('OS-CLIENT-OWN')
            ->assertDontSee('OS-CLIENT-OTHER');

        $this->get(route('service-orders.show', $ownOrder))
            ->assertOk()
            ->assertDontSee('R$ 123,45')
            ->assertDontSee('R$ 67,89')
            ->assertDontSee('R$ 191,34')
            ->assertDontSee('Editar')
            ->assertDontSee('PDF');

        $this->get(route('customer.show', $this->customer))
            ->assertOk()
            ->assertDontSee('Total: R$ 191,34');

        $this->get(route('service-orders.show', $otherOrder))->assertNotFound();
        $this->get(route('service-orders.edit', $ownOrder))->assertForbidden();
        $this->get(route('service-orders.pdf', $ownOrder))->assertForbidden();
        $this->post(route('service-orders.store'), [])->assertForbidden();
    }

    public function test_client_can_see_only_its_open_receivable_installments(): void
    {
        $otherCustomer = Customer::factory()->for($this->company)->create();
        $this->createReceivable($this->customer, 'Parcela própria em aberto', 120, 20, 'pending');
        $this->createReceivable($otherCustomer, 'Parcela de outro cliente', 80, 0, 'pending');
        $this->createReceivable($this->customer, 'Parcela própria quitada', 50, 50, 'paid');

        $this->actingAs($this->client)
            ->get(route('client.accounts-receivable.index'))
            ->assertOk()
            ->assertSee('Parcela própria em aberto')
            ->assertSee('R$ 100,00')
            ->assertDontSee('Parcela de outro cliente')
            ->assertDontSee('Parcela própria quitada');

        $this->get(route('accounts-receivable.index'))->assertForbidden();
        $this->get(route('accounts-payable.index'))->assertForbidden();
    }

    private function createOrder(Customer $customer, Vehicle $vehicle, array $attributes = []): ServiceOrder
    {
        static $sequence = 0;
        $sequence++;

        return ServiceOrder::create(array_merge([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'OS-PORTAL-' . $sequence,
            'title' => 'Serviço de teste',
            'customer_description' => 'Solicitação do cliente.',
            'labor_cost' => 0,
            'parts_cost' => 0,
            'total' => 0,
            'status' => 'open',
            'entry_date' => now()->toDateString(),
            'entry_time' => '09:00:00',
        ], $attributes));
    }

    private function createReceivable(
        Customer $customer,
        string $description,
        float $amount,
        float $receivedAmount,
        string $status
    ): AccountReceivable {
        $account = AccountReceivable::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'description' => $description,
            'issue_date' => now()->toDateString(),
            'total' => $amount,
            'status' => $status,
        ]);

        $account->installments()->create([
            'number' => 1,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => $amount,
            'received_amount' => $receivedAmount,
            'status' => $status === 'paid' ? 'paid' : 'pending',
        ]);

        return $account;
    }
}
