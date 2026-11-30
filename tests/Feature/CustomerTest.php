<?php

namespace Tests\Feature;

use App\Mail\ClientAccessCredentials;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_authenticated_user_can_view_customers_list()
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);

        $this->actingAs($user);

        Customer::factory()->for($company)->create([
            'name' => 'Cliente Teste Visualização',
        ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Cliente Teste Visualização',
            'company_id' => $company->id,
        ]);

        $response = $this->get(route('customer.index'));

        $response->assertStatus(200);
        $response->assertSee('Cliente Teste Visualização');
    }

    #[Test]
    public function an_authenticated_user_can_create_a_customer()
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);

        $this->actingAs($user);

        $customerData = [
            'name' => 'João da Silva',
            'name_fantasy' => 'Oficina do João',
            'cpf_cnpj' => '529.982.247-25',
            'email' => 'joao@example.com',
            'phone' => '11999999999',
        ];

        $response = $this->post(route('customer.store'), $customerData);

        $this->assertDatabaseHas('customers', [
            'name' => 'João da Silva',
            'company_id' => $company->id,
            'active' => 1, // Por padrão, o controller cria como true
            'cpf_cnpj' => '52998224725',
        ]);

        $response->assertRedirect(route('customer.index'));
    }

    #[Test]
    public function creating_a_customer_creates_and_displays_temporary_client_credentials_by_default()
    {
        Mail::fake();

        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);
        $this->actingAs($user);

        $formResponse = $this->get(route('customer.create'));
        $formResponse->assertSee('id="create-user" name="create_user" value="1" checked', false);

        $this->post(route('customer.store'), [
            'name' => 'Cliente com Acesso',
            'name_fantasy' => 'Cliente Acesso',
            'email' => 'cliente-acesso@example.com',
            'create_user' => '1',
        ])->assertRedirect(route('customer.index'))
            ->assertSessionHas('temporary_password');

        $temporaryPassword = session('temporary_password');
        Mail::assertSent(ClientAccessCredentials::class, function (ClientAccessCredentials $mail) use ($temporaryPassword) {
            return $mail->customer->email === 'cliente-acesso@example.com'
                && $mail->temporaryPassword === $temporaryPassword;
        });

        $this->get(route('customer.index'))
            ->assertOk()
            ->assertSee('Senha temporária:')
            ->assertSee($temporaryPassword);
    }

    #[Test]
    public function an_authenticated_user_can_update_a_customer()
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);

        $this->actingAs($user);

        $customer = Customer::factory()->for($company)->create([
            'name' => 'Nome Antigo',
        ]);

        $updateData = [
            'name' => 'Nome Atualizado',
            'email' => 'novoemail@example.com',
        ];

        $response = $this->put(route('customer.update', $customer), $updateData);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Nome Atualizado',
            'email' => 'novoemail@example.com',
        ]);
    }

    #[Test]
    public function an_authenticated_user_can_toggle_customer_status()
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);

        $this->actingAs($user);

        $customer = Customer::factory()->for($company)->create(['active' => true]);
        $response = $this->patch(route('customer.active', $customer));

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'active' => 0, // Inativou
        ]);
    }

    #[Test]
    public function customer_form_views_follow_supplier_layout_and_keep_user_access_feature_on_create_only(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);
        $customer = Customer::factory()->for($company)->create(['active' => true]);
        $customer->address()->create([
            'street' => 'Rua do Cliente',
            'number' => '25',
            'zip_code' => '01000-000',
            'country' => 'Brasil',
        ]);

        $this->actingAs($user)
            ->get(route('customer.create'))
            ->assertOk()
            ->assertSee('sticky top-0 z-30', false)
            ->assertSee('border-l-green-500 dark:border-l-green-400', false)
            ->assertSee('border-l-orange-600 dark:border-l-orange-400', false)
            ->assertSee('id="create-user"', false)
            ->assertSee('id="customer-document-feedback"', false)
            ->assertSee('id="customer-cep-feedback"', false)
            ->assertSeeInOrder(['CPF / CNPJ', 'Razão Social / Nome *', 'CEP', 'Rua / Logradouro']);

        $this->get(route('customer.edit', $customer))
            ->assertOk()
            ->assertSee('sticky top-0 z-30', false)
            ->assertDontSee('id="create-user"', false)
            ->assertSeeInOrder(['CPF / CNPJ', 'Razão Social / Nome *', 'CEP', 'Rua / Logradouro']);

        $this->withSession(['success' => 'Status do cliente atualizado.'])
            ->get(route('customer.show', $customer))
            ->assertOk()
            ->assertSee('sticky top-0 z-30', false)
            ->assertSee('dark:bg-green-400', false)
            ->assertSee('setTimeout(() => show = false, 3000)', false)
            ->assertSee('aria-label="Fechar notificação"', false)
            ->assertSeeInOrder(['CPF / CNPJ', 'Razão Social / Nome', 'CEP', 'Logradouro']);
    }

    #[Test]
    public function customer_index_is_responsive_and_allows_selecting_page_size(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);

        for ($number = 1; $number <= 30; $number++) {
            Customer::factory()->for($company)->create([
                'name' => sprintf('Cliente responsivo %02d', $number),
            ]);
        }

        $this->actingAs($user)
            ->get(route('customer.index', ['per_page' => 25]))
            ->assertOk()
            ->assertSee('Cliente responsivo 01')
            ->assertSee('Cliente responsivo 25')
            ->assertDontSee('Cliente responsivo 26')
            ->assertSee('value="25" selected', false)
            ->assertSee('id="customer-page-size-form"', false)
            ->assertSee('onchange="this.form.submit()"', false)
            ->assertSee('class="xl:hidden space-y-3"', false)
            ->assertSee('class="hidden xl:block', false);
    }

    #[Test]
    public function customer_document_validates_and_normalizes_cpf_and_cnpj(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['role' => 'admin', 'active' => true]);

        foreach ([
            ['529.982.247-25', '52998224725'],
            ['04.252.011/0001-10', '04252011000110'],
        ] as $index => [$document, $normalizedDocument]) {
            $this->actingAs($user)
                ->post(route('customer.store'), [
                    'name' => 'Cliente documento válido '.$index,
                    'name_fantasy' => '',
                    'cpf_cnpj' => $document,
                    'create_user' => '0',
                ])
                ->assertRedirect(route('customer.index'));

            $this->assertDatabaseHas('customers', [
                'company_id' => $company->id,
                'cpf_cnpj' => $normalizedDocument,
            ]);
        }

        $this->from(route('customer.create'))
            ->post(route('customer.store'), [
                'name' => 'Cliente documento inválido',
                'name_fantasy' => '',
                'cpf_cnpj' => '529.982.247-24',
                'create_user' => '0',
            ])
            ->assertSessionHasErrors('cpf_cnpj');
    }
}
