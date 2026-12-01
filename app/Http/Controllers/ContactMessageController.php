<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMessageRequest;
use App\Models\ContactMessage;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;

class ContactMessageController extends Controller
{
    public function store(ContactMessageRequest $request, Notifier $notifier): RedirectResponse
    {
        $message = ContactMessage::create($request->safe()->only(['name', 'email', 'phone', 'message']));
        $notifier->contactReceived($message); // enviado após a resposta; falha só gera log

        return back()->with('success', 'Mensagem enviada! Retornaremos em breve.');
    }
}
