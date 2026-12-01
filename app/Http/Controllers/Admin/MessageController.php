<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['read' => ['required', 'boolean']]);
        $message->forceFill(['read' => $data['read']])->save();

        return back();
    }

    /** Exclusão restrita a administradores (rota protegida por can:admin). */
    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Mensagem excluída.');
    }
}
