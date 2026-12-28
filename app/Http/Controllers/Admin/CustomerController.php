<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customers\FilterRequest;
use App\Http\Requests\Admin\Customers\StatusRequest;
use App\Http\Requests\Admin\Customers\StoreRequest;
use App\Http\Requests\Admin\Customers\UpdateRequest;
use App\Services\Admin\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function __construct(private CustomerService $customers) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.customers.index', ['administrator' => $request->user('admin'), 'records' => $this->customers->paginate($request->validated())]);
    }

    public function create(FilterRequest $request): View
    {
        return view('admin.modules.customers.form', ['administrator' => $request->user('admin'), 'record' => null]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->customers->create($request->validated());

        return to_route('admin.customers.index')->with('status', 'Customer created.');
    }

    public function edit(FilterRequest $request, int $record): View
    {
        return view('admin.modules.customers.form', ['administrator' => $request->user('admin'), 'record' => $this->customers->find($record)]);
    }

    public function update(UpdateRequest $request, int $record): RedirectResponse
    {
        $this->customers->update($record, $request->validated());

        return to_route('admin.customers.index')->with('status', 'Customer updated.');
    }

    public function destroy(FilterRequest $request, int $record): RedirectResponse
    {
        $this->customers->delete($record);

        return to_route('admin.customers.index')->with('status', 'Customer deleted.');
    }

    public function status(StatusRequest $request, int $record): RedirectResponse|JsonResponse
    {
        $customer = $this->customers->status($record, (int) $request->validated('status'));

        return $request->expectsJson() ? response()->json(['status' => 'success', 'data' => ['status' => $customer->status]]) : to_route('admin.customers.index')->with('status', 'Customer status updated.');
    }

    public function export(FilterRequest $request): StreamedResponse
    {
        return $this->customers->export($request->validated());
    }

    public function sendPasswordReset(FilterRequest $request, int $record): RedirectResponse
    {
        $this->customers->sendPasswordReset($record);

        return to_route('admin.customers.index')->with('status', 'Password reset email queued.');
    }
}
