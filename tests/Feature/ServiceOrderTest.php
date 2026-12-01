<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderStatusHistory;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ServiceOrderTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $admin;
    private Customer $customer;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->admin = User::factory()->for($this->company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $this->customer = Customer::factory()->for($this->company)->create();
        $this->vehicle = Vehicle::factory()->create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'brand_id' => Brand::factory()->create()->id,
        ]);
    }

    #[Test]
    public function service_order_form_lists_only_active_employees_of_the_company(): void
    {
        $mechanic = User::factory()->for($this->company)->create([
            'name' => 'Mecânico Ativo',
            'role' => 'employee',
            'active' => true,
        ]);
        User::factory()->for($this->company)->create([
            'name' => 'Mecânico Inativo',
            'role' => 'employee',
            'active' => false,
        ]);

        $otherCompany = Company::factory()->create();
        User::factory()->for($otherCompany)->create([
            'name' => 'Funcionário de Outra Empresa',
            'role' => 'employee',
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('service-orders.create'))
            ->assertOk()
            ->assertSee('<option value="'.$mechanic->id.'">Mecânico Ativo</option>', false)
            ->assertDontSee('Mecânico Inativo')
            ->assertDontSee('Funcionário de Outra Empresa')
            ->assertSee('name="parts_request"', false)
            ->assertSee('name="entry_at"', false)
            ->assertSee('id="entry_date"', false)
            ->assertSee('id="entry_time"', false)
            ->assertSee('name="delivery_time"', false)
            ->assertSee("new TomSelect('#mechanic_id'", false);
    }

    #[Test]
    public function service_order_saves_mechanic_parts_request_and_entry_date_and_time(): void
    {
        $mechanic = User::factory()->for($this->company)->create([
            'role' => 'employee',
            'active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('service-orders.store'), [
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'mechanic_id' => $mechanic->id,
                'title' => 'Revisão do veículo',
                'customer_description' => 'Ruído na suspensão.',
                'technical_description' => 'Verificar amortecedores.',
                'parts_request' => "2 amortecedores dianteiros\n1 kit de batentes",
                'labor_cost' => 120,
                'parts_cost' => 450,
                'entry_at' => '2026-11-30T14:35',
                'delivery_date' => '2026-11-30',
                'delivery_time' => '17:30',
            ]);

        $order = ServiceOrder::where('title', 'Revisão do veículo')->firstOrFail();
        $response->assertRedirect(route('service-orders.show', $order))
            ->assertSessionHas('success', 'Ordem de serviço criada com sucesso!');

        $this->assertSame($mechanic->id, $order->mechanic_id);
        $this->assertSame('14:35', substr($order->entry_time, 0, 5));
        $this->assertSame('17:30', substr($order->delivery_time, 0, 5));
        $this->assertSame("2 amortecedores dianteiros\n1 kit de batentes", $order->parts_request);
        $this->assertDatabaseHas('service_order_status_histories', [
            'service_order_id' => $order->id,
            'from_status' => null,
            'to_status' => 'open',
            'changed_by' => $this->admin->id,
            'is_baseline' => false,
        ]);

        $this->get(route('service-orders.show', $order))
            ->assertOk()
            ->assertSee('Profissional selecionado')
            ->assertSee('Peças solicitadas pelo profissional')
            ->assertSee('2 amortecedores dianteiros')
            ->assertSee('Dados do veículo')
            ->assertSee($this->vehicle->plate)
            ->assertSee($this->vehicle->model)
            ->assertSee('30/11/2026')
            ->assertSee('14:35');
        $this->get(route('service-orders.show', $order))
            ->assertSee('17:30')
            ->assertSee('2 horas e 55 minutos')
            ->assertSee('Imprimir');
        $printResponse = $this->get(route('service-orders.print', $order))
            ->assertOk()
            ->assertSee('2 horas e 55 minutos')
            ->assertSee('Aberta')
            ->assertSee('Solicitação de Peças')
            ->assertDontSee('Diagnóstico do profissional e peças adicionais');

        $printContent = $printResponse->getContent();
        $this->assertLessThan(
            strpos($printContent, 'Solicitação de Peças'),
            strpos($printContent, 'Parecer Técnico')
        );
    }

    #[Test]
    public function service_order_cannot_assign_an_employee_from_another_company(): void
    {
        $otherCompany = Company::factory()->create();
        $otherMechanic = User::factory()->for($otherCompany)->create([
            'role' => 'employee',
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->from(route('service-orders.create'))
            ->post(route('service-orders.store'), [
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'mechanic_id' => $otherMechanic->id,
                'title' => 'Revisão do veículo',
                'customer_description' => 'Ruído na suspensão.',
                'entry_at' => '2026-11-30T14:35',
            ])
            ->assertSessionHasErrors('mechanic_id');
    }

    #[Test]
    public function service_order_requires_a_predicted_exit_time_when_a_date_is_set(): void
    {
        $this->actingAs($this->admin)
            ->from(route('service-orders.create'))
            ->post(route('service-orders.store'), [
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'title' => 'Revisão do veículo',
                'customer_description' => 'Ruído na suspensão.',
                'entry_at' => '2026-11-30T14:35',
                'delivery_date' => '2026-12-01',
            ])
            ->assertSessionHasErrors('delivery_time');
    }

    #[Test]
    public function service_order_rejects_a_predicted_exit_before_vehicle_entry(): void
    {
        $this->actingAs($this->admin)
            ->from(route('service-orders.create'))
            ->post(route('service-orders.store'), [
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'title' => 'Revisão do veículo',
                'customer_description' => 'Ruído na suspensão.',
                'entry_at' => '2026-11-30T14:35',
                'delivery_date' => '2026-11-30',
                'delivery_time' => '14:34',
            ])
            ->assertSessionHasErrors('delivery_date');
    }

    #[Test]
    public function completing_an_order_requires_actual_exit_and_preserves_its_system_record_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 18:00:00'));

        try {
            $order = ServiceOrder::create([
                'company_id' => $this->company->id,
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'number' => 'OS-EXIT-TEST',
                'title' => 'Troca de pneus',
                'customer_description' => 'Pneus desgastados.',
                'labor_cost' => 80,
                'parts_cost' => 0,
                'total' => 80,
                'status' => 'open',
                'entry_date' => '2026-11-30',
                'entry_time' => '14:00:00',
            ]);
            $order->statusHistories()->create([
                'to_status' => 'open',
                'changed_by' => $this->admin->id,
                'changed_at' => Carbon::parse('2026-11-30 14:00:00'),
            ]);

            $this->actingAs($this->admin)
                ->get(route('service-orders.edit', $order))
                ->assertOk()
                ->assertSee('name="actual_exit_at"', false)
                ->assertSee('name="generate_receivable" value="1"', false)
                ->assertSee('value="1" checked', false);

            $updateData = [
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'title' => 'Troca de pneus',
                'customer_description' => 'Pneus desgastados.',
                'labor_cost' => 80,
                'parts_cost' => 0,
                'status' => 'completed',
                'entry_at' => '2026-11-30T14:00',
            ];

            $this->actingAs($this->admin)
                ->from(route('service-orders.edit', $order))
                ->put(route('service-orders.update', $order), $updateData)
                ->assertSessionHasErrors('actual_exit_at');

            $this->put(route('service-orders.update', $order), $updateData + [
                'actual_exit_at' => '2026-11-30T13:59',
            ])->assertSessionHasErrors('actual_exit_at');

            $this->put(route('service-orders.update', $order), array_merge($updateData, [
                'labor_cost' => 0,
                'parts_cost' => 0,
                'actual_exit_at' => '2026-11-30T16:00',
                'generate_receivable' => '1',
                'payment_mode' => 'immediate',
                'payment_method' => 'cash',
            ]))->assertSessionHasErrors('generate_receivable');

            $this->put(route('service-orders.update', $order), $updateData + [
                'actual_exit_at' => '2026-11-30T16:00',
            ])->assertRedirect(route('service-orders.index'));

            $completion = ServiceOrderStatusHistory::where('service_order_id', $order->id)
                ->where('to_status', 'completed')
                ->firstOrFail();

            $this->assertSame('2026-11-30 16:00:00', $completion->vehicle_exit_at->format('Y-m-d H:i:s'));
            $this->assertSame('2026-11-30 18:00:00', $completion->changed_at->format('Y-m-d H:i:s'));
            $this->assertSame($this->admin->id, $completion->changed_by);

            $this->put(route('service-orders.update', $order), array_merge($updateData, [
                'entry_at' => '2026-11-30T17:00',
            ]))->assertSessionHasErrors('entry_at');

            $this->get(route('service-orders.show', $order))
                ->assertOk()
                ->assertSee('Tempo total na oficina')
                ->assertSee('2 horas')
                ->assertSee('4 horas')
                ->assertSee('Saída lançada no sistema')
                ->assertSee('30/11/2026 18:00');

            $this->put(route('service-orders.update', $order), array_merge($updateData, [
                'status' => 'in_progress',
            ]))->assertRedirect(route('service-orders.index'));

            $this->put(route('service-orders.update', $order), array_merge($updateData, [
                'status' => 'completed',
                'actual_exit_at' => '2026-11-30T17:59',
            ]))->assertSessionHasErrors('actual_exit_at');

            $this->assertDatabaseHas('service_order_status_histories', [
                'id' => $completion->id,
                'vehicle_exit_at' => '2026-11-30 16:00:00',
            ]);
            $this->assertDatabaseHas('service_order_status_histories', [
                'service_order_id' => $order->id,
                'from_status' => 'completed',
                'to_status' => 'in_progress',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    #[Test]
    public function service_order_can_advance_from_the_list_and_requires_valid_completion_data(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 18:00:00'));

        try {
            $order = ServiceOrder::create([
                'company_id' => $this->company->id,
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'number' => 'OS-ADVANCE-TEST',
                'title' => 'Revisão',
                'customer_description' => 'Verificar o veículo.',
                'labor_cost' => 0,
                'parts_cost' => 0,
                'total' => 0,
                'status' => 'open',
                'entry_date' => '2026-11-30',
                'entry_time' => '14:00:00',
            ]);

            $this->actingAs($this->admin)
                ->get(route('service-orders.index'))
                ->assertOk()
                ->assertSee('Iniciar')
                ->assertSee('xl:hidden');

            $this->from(route('service-orders.index'))
                ->patch(route('service-orders.advance-status', $order))
                ->assertRedirect(route('service-orders.index'));
            $this->assertDatabaseHas('service_order_status_histories', [
                'service_order_id' => $order->id,
                'from_status' => 'open',
                'to_status' => 'in_progress',
            ]);
            $this->get(route('service-orders.index'))
                ->assertSee('Concluir')
                ->assertSee('data-open-completion', false)
                ->assertSee('id="completion-generate-receivable"', false)
                ->assertSee('value="1" checked', false);

            $this->from(route('service-orders.index'))
                ->patch(route('service-orders.advance-status', $order), [
                    'actual_exit_at' => '2026-11-30T13:59',
                    'generate_receivable' => '0',
                ])
                ->assertSessionHasErrors('actual_exit_at');

            $this->from(route('service-orders.index'))
                ->patch(route('service-orders.advance-status', $order), [
                    'actual_exit_at' => '2026-11-30T16:00',
                    'generate_receivable' => '1',
                    'payment_mode' => 'immediate',
                    'payment_method' => 'cash',
                ])
                ->assertSessionHasErrors('generate_receivable');

            $this->from(route('service-orders.index'))
                ->patch(route('service-orders.advance-status', $order), [
                    'actual_exit_at' => '2026-11-30T16:00',
                    'generate_receivable' => '0',
                ])
                ->assertRedirect(route('service-orders.index'));

            $this->assertDatabaseHas('service_order_status_histories', [
                'service_order_id' => $order->id,
                'from_status' => 'in_progress',
                'to_status' => 'completed',
                'vehicle_exit_at' => '2026-11-30 16:00:00',
            ]);
            $this->assertDatabaseMissing('accounts_receivable', [
                'service_order_id' => $order->id,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    #[Test]
    public function service_order_update_persists_mechanic_parts_request_and_entry_datetime(): void
    {
        $mechanic = User::factory()->for($this->company)->create([
            'role' => 'employee',
            'active' => true,
        ]);
        $order = ServiceOrder::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'number' => 'OS-UPDATE-TEST',
            'title' => 'Serviço inicial',
            'customer_description' => 'Relato inicial.',
            'labor_cost' => 100,
            'parts_cost' => 20,
            'total' => 120,
            'status' => 'open',
            'entry_date' => '2026-11-20',
            'entry_time' => '11:20:00',
        ]);

        $this->actingAs($this->admin)
            ->put(route('service-orders.update', $order), [
                'customer_id' => $this->customer->id,
                'vehicle_id' => $this->vehicle->id,
                'mechanic_id' => $mechanic->id,
                'title' => 'Serviço atualizado',
                'customer_description' => 'Relato atualizado.',
                'parts_request' => 'Pastilhas de freio',
                'labor_cost' => 100,
                'parts_cost' => 80,
                'status' => 'in_progress',
                'entry_at' => '2026-11-30T16:45',
                'delivery_date' => '2026-12-01',
                'delivery_time' => '18:15',
            ])
            ->assertRedirect(route('service-orders.index'));

        $order->refresh();
        $this->assertSame($mechanic->id, $order->mechanic_id);
        $this->assertSame('Pastilhas de freio', $order->parts_request);
        $this->assertSame('2026-11-30', $order->entry_date);
        $this->assertSame('16:45', substr($order->entry_time, 0, 5));
        $this->assertSame('18:15', substr($order->delivery_time, 0, 5));
    }

    #[Test]
    public function internal_mechanic_and_parts_request_data_is_not_visible_to_customer_accounts(): void
    {
        $mechanic = User::factory()->for($this->company)->create([
            'name' => 'Mecânico interno',
            'role' => 'employee',
            'active' => true,
        ]);
        $client = User::factory()->for($this->company)->create([
            'role' => 'client',
            'customer_id' => $this->customer->id,
            'active' => true,
        ]);
        $order = ServiceOrder::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'mechanic_id' => $mechanic->id,
            'number' => 'OS-CLIENT-TEST',
            'title' => 'Serviço do cliente',
            'customer_description' => 'Ruído na suspensão.',
            'parts_request' => 'Solicitação interna confidencial',
            'labor_cost' => 100,
            'parts_cost' => 20,
            'total' => 120,
            'status' => 'open',
            'entry_date' => '2026-11-30',
            'entry_time' => '09:00:00',
        ]);

        $this->actingAs($client)
            ->get(route('service-orders.show', $order))
            ->assertOk()
            ->assertDontSee('Mecânico interno')
            ->assertDontSee('Solicitação interna confidencial');
    }
}
