<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\ShowRequest;
use App\Http\Requests\Admin\Profile\UpdateRequest;
use App\Services\Admin\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profiles) {}

    public function show(ShowRequest $request): View
    {
        return view('admin.modules.profile.edit', ['administrator' => $this->profiles->show($request->user('admin')->id)]);
    }

    public function update(UpdateRequest $request): RedirectResponse
    {
        $this->profiles->update($request->user('admin')->id, $request->validated());
        $request->session()->regenerate();

        return to_route('admin.profile.show')->with('status', 'Profile updated.');
    }
}
