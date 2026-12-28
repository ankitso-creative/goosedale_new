<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\ShowRequest;
use App\Http\Requests\Admin\Settings\UpdateRequest;
use App\Services\Admin\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function edit(ShowRequest $request): View
    {
        return view('admin.modules.settings.edit', ['administrator' => $request->user('admin'), 'settings' => $this->settings->values()]);
    }

    public function update(UpdateRequest $request): RedirectResponse
    {
        $this->settings->update($request->validated(), $request->user('admin'));

        return to_route('admin.settings.edit')->with('status', 'Settings updated.');
    }
}
