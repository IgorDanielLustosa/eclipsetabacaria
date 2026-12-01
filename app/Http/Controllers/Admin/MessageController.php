<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** Mensagens do formulário de contato do site institucional. */
class MessageController extends AdminController
{
    public function index(): Response
    {
        $this->requirePermission('messages.view');

        return $this->page('Admin/Messages', [
            'messages' => ContactMessage::query()->latest()->paginate(30),
            'canDelete' => $this->can('messages.manage'),
        ], 'Mensagens');
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $this->requirePermission('messages.view');
        $data = $request->validate(['read' => ['required', 'boolean']]);
        $message->forceFill(['read' => $data['read']])->save();

        return back();
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $this->requirePermission('messages.manage');
        $message->delete();

        return back()->with('success', 'Mensagem excluída.');
    }
}
