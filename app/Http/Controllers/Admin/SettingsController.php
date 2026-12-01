<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;

class SettingsController extends Controller
{
    public function update(SettingsRequest $request): RedirectResponse
    {
        SiteSetting::query()->findOrFail(1)->update($request->settings());

        return back()->with('success', 'Informações atualizadas.');
    }
}
