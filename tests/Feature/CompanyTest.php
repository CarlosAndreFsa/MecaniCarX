<?php

namespace Tests\Feature;

use App\Mail\CompanyAdminCredentials;
use App\Mail\CompanyBlockedNotification;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithCompany(string $role = 'admin'): User
    {
        $company = Company::factory()->create();

        return User::factory()->create([
            'company_id' => $company->id,
            'role' => $role,
            'active' => true,
        ]);
    }

    public function test_company_user_can_view_own_company(): void
    {
        $user = $this->createUserWithCompany();

        $this->actingAs($user)
            ->get(route('company.show'))
            ->assertOk()
            ->assertSee($user->company->name);
    }

    public function test_company_admin_can_update_company_without_changing_cnpj(): void
    {
        $user = $this->createUserWithCompany();
        $originalCnpj = $user->company->cpf_cnpj;

        $this->actingAs($user)
            ->put(route('company.update'), [
                'name' => 'Empresa atualizada',
                'name_fantasy' => 'Oficina atualizada',
                'cpf_cnpj' => '11222333000181',
            ])
            ->assertRedirect(route('company.show'));

        $this->assertDatabaseHas('companies', [
            'id' => $user->company_id,
            'name' => 'Empresa atualizada',
            'cpf_cnpj' => $originalCnpj,
        ]);
    }

    public function test_company_name_is_required(): void
    {
        $user = $this->createUserWithCompany();

        $this->actingAs($user)
            ->put(route('company.update'), [
                'name' => '',
                'name_fantasy' => 'Oficina',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_only_super_admin_can_open_company_management(): void
    {
        $admin = $this->createUserWithCompany();

        $this->actingAs($admin)
            ->get(route('companies.index'))
            ->assertForbidden();

        $superAdmin = $this->createUserWithCompany('super-admin');

        $this->actingAs($superAdmin)
            ->get(route('companies.index'))
            ->assertOk();
    }

    public function test_super_admin_can_view_another_company(): void
    {
        $superAdmin = $this->createUserWithCompany('super-admin');
        $otherCompany = Company::factory()->create(['name' => 'Outra Oficina']);

        $this->actingAs($superAdmin)
            ->get(route('companies.show', $otherCompany))
            ->assertOk()
            ->assertSee('Outra Oficina')
            ->assertSee(route('companies.index'));
    }

    public function test_company_forms_follow_the_company_role_permissions(): void
    {
        $companyAdmin = $this->createUserWithCompany();
        $superAdmin = $this->createUserWithCompany('super-admin');

        $this->actingAs($companyAdmin)
            ->get(route('company.edit'))
            ->assertOk()
            ->assertSee('O CNPJ não pode ser alterado por usuários da empresa');

        $this->actingAs($superAdmin)
            ->get(route('companies.create'))
            ->assertOk()
            ->assertSee('Primeiro administrador');

        $company = Company::factory()->create();
        $this->actingAs($superAdmin)
            ->get(route('companies.edit', $company))
            ->assertOk()
            ->assertSee('Status atual');
    }

    public function test_company_creation_provisions_first_admin_and_sends_credentials(): void
    {
        Mail::fake();
        $superAdmin = $this->createUserWithCompany('super-admin');

        $this->actingAs($superAdmin)
            ->post(route('companies.store'), [
                'name' => 'Oficina Exemplo Ltda',
                'name_fantasy' => 'Oficina Exemplo',
                'cpf_cnpj' => '11222333000181',
                'email' => 'contato@oficina.test',
                'admin' => [
                    'name' => 'Admin Exemplo',
                    'email' => 'admin@oficina.test',
                ],
                'address' => [
                    'street' => 'Rua Central',
                    'number' => '100',
                    'city' => 'Salvador',
                    'state' => 'BA',
                    'zip_code' => '40000000',
                    'country' => 'Brasil',
                ],
            ])
            ->assertRedirect(route('companies.index'))
            ->assertSessionHas('temporary_email', 'admin@oficina.test')
            ->assertSessionHas('temporary_password');

        $company = Company::where('cpf_cnpj', '11222333000181')->firstOrFail();
        $this->assertTrue($company->active);
        $this->assertDatabaseHas('addresses', [
            'addressable_type' => Company::class,
            'addressable_id' => $company->id,
            'city' => 'Salvador',
        ]);

        $admin = User::where('email', 'admin@oficina.test')->firstOrFail();
        $this->assertSame($company->id, $admin->company_id);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->active);
        $this->assertTrue($admin->password_must_be_changed);

        Mail::assertSent(CompanyAdminCredentials::class, fn (CompanyAdminCredentials $mail) => $mail->adminEmail === $admin->email);
    }

    public function test_blocked_company_users_cannot_access_the_system(): void
    {
        Mail::fake();
        $superAdmin = $this->createUserWithCompany('super-admin');
        $company = Company::factory()->create();
        $admin = User::factory()->create([
            'company_id' => $company->id,
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('companies.block', $company))
            ->assertOk()
            ->assertSee('Motivo do bloqueio');

        $this->actingAs($superAdmin)
            ->patch(route('companies.block.submit', $company), [])
            ->assertSessionHasErrors('reason');

        $this->assertTrue($company->fresh()->active);

        $this->actingAs($superAdmin)
            ->patch(route('companies.block.submit', $company), [
                'reason' => 'Pendência cadastral não regularizada.',
            ])
            ->assertRedirect(route('companies.show', $company));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'active' => false,
            'blocked_reason' => 'Pendência cadastral não regularizada.',
        ]);
        Mail::assertSent(
            CompanyBlockedNotification::class,
            fn (CompanyBlockedNotification $mail) => $mail->reason === 'Pendência cadastral não regularizada.'
        );

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->patch(route('companies.active', $company))
            ->assertRedirect();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'active' => true,
            'blocked_reason' => 'Pendência cadastral não regularizada.',
        ]);
    }

    public function test_company_list_filters_and_pagination_follow_supplier_controls(): void
    {
        $superAdmin = $this->createUserWithCompany('super-admin');
        Company::factory()->create(['name' => 'Mecânica Ativa', 'active' => true]);
        Company::factory()->create(['name' => 'Mecânica Bloqueada', 'active' => false]);

        $this->actingAs($superAdmin)
            ->get(route('companies.index', ['search' => 'Mecânica', 'status' => '0', 'per_page' => 25]))
            ->assertOk()
            ->assertSee('Mecânica Bloqueada')
            ->assertDontSee('Mecânica Ativa')
            ->assertSee('company-page-size');
    }
}
