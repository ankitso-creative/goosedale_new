<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Orders\AvailabilityRequest;
use App\Http\Requests\Admin\Orders\EmailRequest;
use App\Http\Requests\Admin\Orders\FilterRequest;
use App\Http\Requests\Admin\Orders\PaymentRequest;
use App\Http\Requests\Admin\Orders\RefundRequest;
use App\Http\Requests\Admin\Orders\StoreRequest;
use App\Http\Requests\Admin\Profile\ShowRequest;
use App\Services\Admin\BookingEmailService;
use App\Services\Admin\DocumentService;
use App\Services\Admin\OrderService;
use App\Services\Admin\RefundService;
use App\Services\Admin\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function singleExport(ShowRequest $request, int $record): StreamedResponse
    {
        return $this->service->export([], $record);
    }

    public function refund(RefundRequest $request, int $record, RefundService $refunds): never
    {
        $refunds->request($record, $request->validated('refund_amount'));
    }

    public function email(EmailRequest $request, int $record, BookingEmailService $emails): RedirectResponse
    {
        $emails->queue('order', $record, $request->validated('kind'));

        return to_route('admin.orders.show', $record)->with('status', 'Email queued.');
    }

    public function __construct(private OrderService $service) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.orders.index', $this->service->indexData($request->validated()));
    }

    public function create(ShowRequest $request): View
    {
        return view('admin.modules.orders.form', $this->service->formData());
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $order = $this->service->save($request->validated());

        return to_route('admin.orders.show', $order->id)->with('status', 'Booking created.');
    }

    public function edit(ShowRequest $request, int $record): View
    {
        return view('admin.modules.orders.form', $this->service->formData($record));
    }

    public function update(StoreRequest $request, int $record): RedirectResponse
    {
        $this->service->save($request->validated(), $this->service->find($record));

        return to_route('admin.orders.show', $record)->with('status', 'Booking updated.');
    }

    public function show(ShowRequest $request, int $record): View
    {
        return view('admin.modules.orders.show', ['record' => $this->service->find($record)]);
    }

    public function availability(AvailabilityRequest $request, int $event): JsonResponse
    {
        return response()->json(['data' => $this->service->formAvailability($event, $request->validated('order_id'))]);
    }

    public function payment(PaymentRequest $request, int $record): RedirectResponse
    {
        $this->service->payment($this->service->find($record), $request->validated('payment_status'));

        return to_route('admin.orders.show', $record)->with('status', 'Payment status updated.');
    }

    public function generateTicket(ShowRequest $request, int $record, TicketService $tickets): RedirectResponse
    {
        $tickets->generate($this->service->find($record));

        return to_route('admin.orders.show', $record)->with('status', 'Private ticket generated.');
    }

    public function ticket(ShowRequest $request, int $record, DocumentService $documents): StreamedResponse
    {
        return $documents->download($this->service->find($record)->ticket_pdf, 'ticket-'.$record.'.pdf');
    }

    public function export(FilterRequest $request): StreamedResponse
    {
        return $this->service->export($request->validated());
    }
}
