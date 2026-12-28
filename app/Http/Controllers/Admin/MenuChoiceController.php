<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MenuChoices\FilterRequest;
use App\Http\Requests\Admin\MenuChoices\StatusRequest;
use App\Http\Requests\Admin\MenuChoices\StoreRequest;
use App\Http\Requests\Admin\MenuChoices\UpdateRequest;
use App\Services\Admin\MenuChoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MenuChoiceController extends Controller
{
    public function __construct(private MenuChoiceService $choices) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.menu-choices.index', ['administrator' => $request->user('admin'), 'records' => $this->choices->paginate($request->validated())]);
    }

    public function create(FilterRequest $request): View
    {
        return view('admin.modules.menu-choices.form', ['administrator' => $request->user('admin'), 'record' => null]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->choices->create($request->validated());

        return to_route('admin.menu-choices.index')->with('status', 'Menu choice created.');
    }

    public function edit(FilterRequest $request, int $menuChoice): View
    {
        return view('admin.modules.menu-choices.form', ['administrator' => $request->user('admin'), 'record' => $this->choices->find($menuChoice)]);
    }

    public function update(UpdateRequest $request, int $menuChoice): RedirectResponse
    {
        $this->choices->update($menuChoice, $request->validated());

        return to_route('admin.menu-choices.index')->with('status', 'Menu choice updated.');
    }

    public function destroy(FilterRequest $request, int $menuChoice): RedirectResponse|JsonResponse
    {
        $this->choices->delete($menuChoice);

        return $request->expectsJson() ? response()->json(['status' => 'success', 'message' => 'Menu choice deleted.']) : to_route('admin.menu-choices.index')->with('status', 'Menu choice deleted.');
    }

    public function status(StatusRequest $request, int $menuChoice): RedirectResponse|JsonResponse
    {
        $record = $this->choices->status($menuChoice, (int) $request->validated('status'));

        return $request->expectsJson() ? response()->json(['status' => 'success', 'data' => ['id' => $record->id, 'status' => $record->status]]) : to_route('admin.menu-choices.index')->with('status', 'Menu status updated.');
    }
}
