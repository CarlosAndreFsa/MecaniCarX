<?php

namespace Tests\Feature;

use App\Mail\WebsiteContactMessage;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HomeContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_has_portuguese_search_metadata(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="pt-BR"', false)
            ->assertSee('<title>MecaniCarX | Sistema de gestão para oficinas mecânicas</title>', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="https://mecanicarx.wasmer.app/">', false)
            ->assertSee('<meta property="og:image" content="https://mecanicarx.wasmer.app/assets/img/og-mecanicarx.jpg">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('MecaniCarX para oficinas', false);
    }

    public function test_authenticated_application_pages_are_not_indexed(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->for($company)->create([
            'role' => 'admin',
            'active' => true,
            'password_must_be_changed' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('painel'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_authentication_page_is_not_indexed(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_home_contact_form_sends_message_to_company_email(): void
    {
        Mail::fake();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('contact.send'))
            ->assertSee('id="contact-panel" class="mx-auto mt-10 max-w-2xl hidden"', false)
            ->assertSee('Contato')
            ->assertDontSee('programadorfsaba@gmail.com')
            ->assertSee('Enviar mensagem');

        $this->post(route('contact.send'), [
            'name' => 'Maria Souza',
            'email' => 'maria@example.com',
            'phone' => '(75) 99999-0000',
            'subject' => 'Dúvida sobre o sistema',
            'message' => 'Gostaria de receber mais informações.',
        ])
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHas('success');

        Mail::assertSent(
            WebsiteContactMessage::class,
            fn (WebsiteContactMessage $mail) => $mail->senderName === 'Maria Souza'
                && $mail->senderEmail === 'maria@example.com'
                && $mail->topic === 'Dúvida sobre o sistema'
                && $mail->messageBody === 'Gostaria de receber mais informações.'
                && $mail->hasTo('programadorfsaba@gmail.com')
        );

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mensagem enviada!')
            ->assertSee('id="contact-form"', false)
            ->assertSee('md:p-8 hidden"', false);
    }

    public function test_home_contact_form_validates_required_fields_and_email(): void
    {
        $this->from(route('home'))
            ->post(route('contact.send'), [
                'name' => '',
                'email' => 'email-invalido',
                'subject' => '',
                'message' => '',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="contact-panel"', false)
            ->assertSee('id="contact-form"', false)
            ->assertSee('aria-expanded="true"', false);
    }
}
