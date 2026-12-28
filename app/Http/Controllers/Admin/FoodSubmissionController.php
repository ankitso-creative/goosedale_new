<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FoodSubmissions\FilterRequest;
use App\Http\Requests\Admin\FoodSubmissions\StoreRequest;
use App\Http\Requests\Admin\Profile\ShowRequest;
use App\Services\Admin\DocumentService;
use App\Services\Admin\FoodSubmissionService;
use App\Services\Admin\MenuExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FoodSubmissionController extends Controller
{
    public function export(FilterRequest $request, MenuExportService $export): StreamedResponse
    {
        return $export->food($request->validated());
    }

    public function singleExport(ShowRequest $request, int $record, MenuExportService $export): StreamedResponse
    {
        return $export->food([], $record);
    }

    public function __construct(private FoodSubmissionService $service) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.food-submissions.index', ['records' => $this->service->paginate($request->validated())]);
    }

    public function create(ShowRequest $request): View
    {
        return view('admin.modules.food-submissions.form', $this->service->formData());
    }

    public function edit(ShowRequest $request, int $record): View
    {
        return view('admin.modules.food-submissions.form', $this->service->formData($record));
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->service->save($request->validated());

        return to_route('admin.food-submissions.index')->with('status', 'Saved with private PDF.');
    }

    public function update(StoreRequest $request, int $record): RedirectResponse
    {
        $this->service->save($request->validated(), $this->service->find($record));

        return to_route('admin.food-submissions.index')->with('status', 'Updated with private PDF.');
    }

    public function download(ShowRequest $request, int $record, DocumentService $documents): StreamedResponse
    {
        return $documents->download($this->service->find($record)->menu_order_pdf, 'food-submissions-'.$record.'.pdf');
    }

    public function destroy(ShowRequest $request, int $record): RedirectResponse
    {
        $this->service->delete($this->service->find($record));

        return to_route('admin.food-submissions.index')->with('status', 'Menu deleted.');
    }
}
