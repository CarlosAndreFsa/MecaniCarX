<?php

namespace Tests\Feature;

use App\Mail\WebsiteContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HomeContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_contact_form_sends_message_to_company_email(): void
    {
        Mail::fake();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('contact.send'))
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
            ->assertDontSee('contact-name')
            ->assertDontSee('Enviar mensagem');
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
    }
}
