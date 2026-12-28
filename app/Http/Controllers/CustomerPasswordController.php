<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerPasswordResetRequest;
use App\Services\CustomerPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPasswordController extends Controller
{
    public function __construct(private CustomerPasswordService $passwords) {}

    public function show(Request $request, string $token): View
    {
        return view('customer.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(CustomerPasswordResetRequest $request): RedirectResponse
    {
        $this->passwords->reset($request->validated());

        return to_route('home')->with('status', 'Your password has been updated.');
    }
}
