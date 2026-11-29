<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\SupplierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_create_supplier_with_a_polymorphic_address(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('suppliers.store'), [
            'name' => 'Auto Peças Central Ltda.',
            'name_fantasy' => 'Auto Peças Central',
            'cpf_cnpj' => '12345678000190',
            'email' => 'contato@pecas.example',
            'phone' => '(11) 5555-0100',
            'website' => 'pecas.example',
            'address' => [
                'street' => 'Rua das Oficinas',
                'number' => '100',
                'city' => 'São Paulo',
                'state' => 'SP',
                'country' => 'Brasil',
                'zip_code' => '01000-000',
            ],
        ]);

        $supplier = Supplier::firstOrFail();

        $response->assertRedirect(route('suppliers.show', $supplier));
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'company_id' => $company->id,
            'name' => 'Auto Peças Central Ltda.',
            'cpf_cnpj' => '12345678000190',
        ]);
        $this->assertDatabaseHas('addresses', [
            'addressable_type' => Supplier::class,
            'addressable_id' => $supplier->id,
            'street' => 'Rua das Oficinas',
            'city' => 'São Paulo',
        ]);
    }

    #[Test]
    public function supplier_list_and_details_are_scoped_to_the_current_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        Supplier::factory()->for($company)->create(['name' => 'Fornecedor da empresa']);
        $otherSupplier = Supplier::factory()->for($otherCompany)->create(['name' => 'Fornecedor externo']);

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Fornecedor da empresa')
            ->assertDontSee('Fornecedor externo');

        $this->get(route('suppliers.show', $otherSupplier))->assertNotFound();
        $this->get(route('suppliers.edit', $otherSupplier))->assertNotFound();
    }

    #[Test]
    public function admin_can_update_supplier_and_remove_its_address(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $supplier = Supplier::factory()->for($company)->create();
        $supplier->address()->create([
            'street' => 'Rua Antiga',
            'number' => '10',
        ]);

        $response = $this->actingAs($admin)->put(route('suppliers.update', $supplier), [
            'name' => 'Fornecedor Atualizado',
            'name_fantasy' => 'Atualizado',
            'cpf_cnpj' => $supplier->cpf_cnpj,
            'email' => $supplier->email,
            'phone' => '11999990000',
            'website' => null,
            'address' => [
                'street' => '',
                'number' => '',
                'complement' => '',
                'district' => '',
                'city' => '',
                'state' => '',
                'country' => '',
                'zip_code' => '',
            ],
        ]);

        $response->assertRedirect(route('suppliers.show', $supplier));
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Fornecedor Atualizado',
            'phone' => '11999990000',
        ]);
        $this->assertDatabaseMissing('addresses', [
            'addressable_type' => Supplier::class,
            'addressable_id' => $supplier->id,
        ]);
    }

    #[Test]
    public function supplier_document_must_be_unique_within_the_same_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        Supplier::factory()->for($company)->create(['cpf_cnpj' => '12345678000190']);

        $this->actingAs($admin)
            ->from(route('suppliers.create'))
            ->post(route('suppliers.store'), [
                'name' => 'Fornecedor Duplicado',
                'cpf_cnpj' => '12345678000190',
            ])
            ->assertSessionHasErrors('cpf_cnpj');
    }

    #[Test]
    public function supplier_can_be_deactivated_without_deleting_its_data(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $supplier = Supplier::factory()->for($company)->create(['active' => true]);

        $this->actingAs($admin)
            ->patch(route('suppliers.active', $supplier))
            ->assertRedirect();

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'active' => false,
        ]);
    }

    #[Test]
    public function supplier_list_is_paginated_with_ten_records_per_page(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);

        for ($number = 1; $number <= 25; $number++) {
            Supplier::factory()->for($company)->create([
                'name' => sprintf('Fornecedor teste %02d', $number),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Fornecedor teste 01')
            ->assertSee('Fornecedor teste 10')
            ->assertDontSee('Fornecedor teste 11');

        $this->get(route('suppliers.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Fornecedor teste 11')
            ->assertSee('Fornecedor teste 20')
            ->assertDontSee('Fornecedor teste 21');

        $this->get(route('suppliers.index', ['page' => 3]))
            ->assertOk()
            ->assertSee('Fornecedor teste 21')
            ->assertSee('Fornecedor teste 25')
            ->assertDontSee('Fornecedor teste 20');
    }

    #[Test]
    public function supplier_seeder_creates_fifty_addressed_suppliers_without_duplicates(): void
    {
        Company::factory()->create();

        $this->seed(SupplierSeeder::class);
        $this->seed(SupplierSeeder::class);

        $this->assertDatabaseCount('suppliers', 50);
        $this->assertDatabaseCount('addresses', 50);
    }

    #[Test]
    public function supplier_list_honors_the_selected_page_size_and_marks_inactive_records_red(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);

        for ($number = 1; $number <= 30; $number++) {
            Supplier::factory()->for($company)->create([
                'name' => sprintf('Fornecedor página %02d', $number),
                'active' => $number !== 5,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('suppliers.index', ['per_page' => 25]))
            ->assertOk()
            ->assertSee('Fornecedor página 01')
            ->assertSee('Fornecedor página 25')
            ->assertDontSee('Fornecedor página 26')
            ->assertSee('value="25" selected', false)
            ->assertSee('id="supplier-page-size-form"', false)
            ->assertSee('onchange="this.form.submit()"', false)
            ->assertSee('class="xl:hidden space-y-3"', false)
            ->assertSee('class="hidden xl:block', false)
            ->assertSee('bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400', false);
    }

    #[Test]
    public function responsive_layout_exposes_menu_toggle_and_user_name(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'name' => 'Administradora da Oficina',
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('aria-label="Abrir ou recolher menu"', false)
            ->assertSee('aria-label="Conta do usuário"', false)
            ->assertSee('Administradora da Oficina')
            ->assertSee('lg:relative', false);
    }

    #[Test]
    public function supplier_create_edit_and_details_views_use_full_customer_style_layout(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
        ]);
        $supplier = Supplier::factory()->for($company)->create();

        $this->actingAs($admin)
            ->get(route('suppliers.create'))
            ->assertOk()
            ->assertSee('max-w-7xl mx-auto', false)
            ->assertSee('dark:bg-gray-900', false)
            ->assertSee('border-l-green-500 dark:border-l-green-400', false)
            ->assertSee('border-l-orange-600 dark:border-l-orange-400', false)
            ->assertSee('Cadastrar Fornecedor');

        $this->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertSee('max-w-7xl mx-auto', false)
        ->assertSee('border-l-green-500 dark:border-l-green-400', false)
        ->assertSee('border-l-orange-600 dark:border-l-orange-400', false)
            ->assertSee('Atualizar Fornecedor');

        $this->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('max-w-7xl mx-auto', false)
            ->assertSee('dark:text-gray-200', false)
            ->assertSee('dark:bg-green-400', false)
            ->assertSee('border-l-orange-600 dark:border-l-orange-400', false)
            ->assertSee('Dados do Fornecedor');
    }
}
