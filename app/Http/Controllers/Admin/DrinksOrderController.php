<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DrinksOrders\FilterRequest;
use App\Http\Requests\Admin\DrinksOrders\PaymentRequest;
use App\Http\Requests\Admin\DrinksOrders\StoreRequest;
use App\Http\Requests\Admin\Profile\ShowRequest;
use App\Services\Admin\BookingEmailService;
use App\Services\Admin\DocumentService;
use App\Services\Admin\DrinksOrderService;
use App\Services\Admin\MenuExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DrinksOrderController extends Controller
{
    public function export(FilterRequest $request, MenuExportService $export): StreamedResponse
    {
        return $export->drinks($request->validated());
    }

    public function email(ShowRequest $request, int $record, BookingEmailService $emails): RedirectResponse
    {
        $emails->queue('drinks', $record);

        return to_route('admin.drinks-orders.index')->with('status', 'Confirmation email queued.');
    }

    public function __construct(private DrinksOrderService $service) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.drinks-orders.index', ['records' => $this->service->paginate($request->validated())]);
    }

    public function create(ShowRequest $request): View
    {
        return view('admin.modules.drinks-orders.form', $this->service->formData());
    }

    public function edit(ShowRequest $request, int $record): View
    {
        return view('admin.modules.drinks-orders.form', $this->service->formData($record));
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->service->save($request->validated());

        return to_route('admin.drinks-orders.index')->with('status', 'Saved with private PDF.');
    }

    public function update(StoreRequest $request, int $record): RedirectResponse
    {
        $this->service->save($request->validated(), $this->service->find($record));

        return to_route('admin.drinks-orders.index')->with('status', 'Updated with private PDF.');
    }

    public function download(ShowRequest $request, int $record, DocumentService $documents): StreamedResponse
    {
        return $documents->download($this->service->find($record)->drinks_order_pdf, 'drinks-orders-'.$record.'.pdf');
    }

    public function paid(PaymentRequest $request, int $record): RedirectResponse
    {
        $this->service->paid($this->service->find($record), $request->validated('drinks_amount_paid'));

        return to_route('admin.drinks-orders.index')->with('status', 'Payment updated.');
    }
}
