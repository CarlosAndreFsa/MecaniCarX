<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use PHPUnit\Framework\Attributes\Test;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Concerns\AssertsStatusCodes;
use Tests\TestCase;

class VehicleTest extends TestCase
{
    use RefreshDatabase;     
   
    protected $company;
    protected $user;
    protected $customer;
    protected $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->user = User::factory()->for($this->company)->create(['role' => 'admin', 'active' => true]);
        $this->customer = Customer::factory()->for($this->company)->create();
        $this->brand = Brand::factory()->create();
    }

    #[Test]
    public function an_authenticated_admin_can_create_a_vehicle()
    {
        // Simula que o usuário está logado no sistema
        $this->actingAs($this->user);

        // Dados do veículo que serão enviados no formulário
        $vehicleData = [
            'customer_id' => $this->customer->id,
            'brand_id' => $this->brand->id,
            'model' => 'Gol',
            'plate' => 'ABC-1234',
        ];

        // 2. Act (Ação)
        // Fazemos uma requisição POST para a rota que (ainda não existe) salvará o veículo.
        $response = $this->post(route('vehicles.store'), $vehicleData);

        // 3. Assert (Verificação)
        // Verificamos se o veículo foi realmente salvo no banco de dados com a placa correta
        // e se pertence à empresa do usuário logado.
        $this->assertDatabaseHas('vehicles', [
            'plate' => 'ABC-1234',
            'company_id' => $this->company->id,
            'year' => null,
            'color' => null,
        ]);

        // Verificamos se o usuário foi redirecionado para a página de listagem de veículos
        $response->assertRedirect(route('vehicles.index'));
    }
    
    #[Test]
    public function an_authenticated_user_can_view_vehicles_list()
    {
        
        $vehicle = Vehicle::factory()->create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'brand_id' => $this->brand->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('vehicles.index'));

        $response->assertStatus(200);
        $response->assertSee($vehicle->plate);
    }

    #[Test]
    public function vehicle_creation_from_customer_details_preselects_customer_and_returns_to_details(): void
    {
        $this->actingAs($this->user)
            ->get(route('vehicles.create', ['customer_id' => $this->customer->id]))
            ->assertOk()
            ->assertSee('value="'.$this->customer->id.'" selected', false)
            ->assertSee('return_to_customer='.$this->customer->id, false);

        $this->post(route('vehicles.store', ['return_to_customer' => $this->customer->id]), [
            'customer_id' => $this->customer->id,
            'brand_id' => $this->brand->id,
            'model' => 'Corolla',
            'plate' => 'XYZ-9876',
            'year' => 2022,
            'color' => 'Prata',
        ])
            ->assertRedirect(route('customer.show', $this->customer))
            ->assertSessionHas('success', 'Veículo cadastrado com sucesso!');

        $this->assertDatabaseHas('vehicles', [
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'plate' => 'XYZ-9876',
        ]);
    }

    #[Test]
    public function vehicle_form_shows_portuguese_customer_search_messages(): void
    {
        $this->actingAs($this->user)
            ->get(route('vehicles.create'))
            ->assertOk()
            ->assertSee('Digite pelo menos 2 letras para buscar um cliente.')
            ->assertSee('Nenhum cliente encontrado.')
            ->assertSee('qsearch=');
    }

    #[Test]
    public function vehicle_validation_displays_a_friendly_portuguese_message(): void
    {
        $this->actingAs($this->user)
            ->from(route('vehicles.create'))
            ->followingRedirects()
            ->post(route('vehicles.store'), [
                'customer_id' => $this->customer->id,
                'model' => 'Gol',
                'plate' => 'ABC-1234',
            ])
            ->assertOk()
            ->assertSee('Selecione a marca do veículo.');
    }

    #[Test]
    public function customer_vehicle_modal_requires_year_and_color(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('vehicles.store'), [
                'customer_id' => $this->customer->id,
                'brand_id' => $this->brand->id,
                'model' => 'Civic',
                'plate' => 'MOD-1234',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year', 'color'])
            ->assertJsonPath('errors.year.0', 'Informe o ano de fabricação do veículo.')
            ->assertJsonPath('errors.color.0', 'Informe a cor do veículo.');
    }

    #[Test]
    public function vehicle_creation_cannot_preselect_a_customer_from_another_company(): void
    {
        $otherCompany = Company::factory()->create();
        $otherCustomer = Customer::factory()->for($otherCompany)->create();

        $this->actingAs($this->user)
            ->get(route('vehicles.create', ['customer_id' => $otherCustomer->id]))
            ->assertNotFound();
    }
}
