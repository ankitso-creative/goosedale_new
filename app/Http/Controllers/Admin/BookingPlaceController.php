<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingPlaces\FilterRequest;
use App\Http\Requests\Admin\BookingPlaces\SoldRequest;
use App\Http\Requests\Admin\BookingPlaces\StoreRequest;
use App\Http\Requests\Admin\BookingPlaces\UpdateRequest;
use App\Services\Admin\BookingPlaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingPlaceController extends Controller
{
    public function __construct(private BookingPlaceService $records) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.booking-places.index', ['administrator' => $request->user('admin'), 'records' => $this->records->paginate($request->validated())]);
    }

    public function create(FilterRequest $request): View
    {
        return view('admin.modules.booking-places.form', ['administrator' => $request->user('admin'), 'record' => null]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->records->create($request->validated(), $request->user('admin'));

        return to_route('admin.booking-places.index')->with('status', 'Record created.');
    }

    public function edit(FilterRequest $request, int $record): View
    {
        return view('admin.modules.booking-places.form', ['administrator' => $request->user('admin'), 'record' => $this->records->find($record)]);
    }

    public function update(UpdateRequest $request, int $record): RedirectResponse
    {
        $this->records->update($record, $request->validated(), $request->user('admin'));

        return to_route('admin.booking-places.index')->with('status', 'Record updated.');
    }

    public function destroy(FilterRequest $request, int $record): RedirectResponse
    {
        $this->records->delete($record);

        return to_route('admin.booking-places.index')->with('status', 'Record deleted.');
    }

    public function download(FilterRequest $request, int $record): StreamedResponse
    {
        return $this->records->download($record);
    }

    public function sold(SoldRequest $request, int $record): RedirectResponse|JsonResponse
    {
        $result = $this->records->sold($record, (int) $request->validated('sold'));

        return $request->expectsJson() ? response()->json(['status' => 'success', 'data' => ['sold' => $result->sold]]) : to_route('admin.booking-places.index')->with('status', 'Availability updated.');
    }
}
