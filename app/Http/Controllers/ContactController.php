<?php

namespace App\Http\Controllers;

use App\Mail\WebsiteContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    private const CONTACT_EMAIL = 'programadorfsaba@gmail.com';

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $message = new WebsiteContactMessage(
            $data['name'],
            $data['email'],
            $data['phone'] ?? '',
            $data['subject'],
            $data['message'],
        );
        $message->replyTo($data['email'], $data['name']);

        Mail::to(self::CONTACT_EMAIL)->send($message);

        return redirect()
            ->to(route('home').'#contact')
            ->with('success', 'Sua mensagem foi enviada. Em breve entraremos em contato.');
    }
}
