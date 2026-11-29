<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Supplier;
use App\Models\User;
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
}
