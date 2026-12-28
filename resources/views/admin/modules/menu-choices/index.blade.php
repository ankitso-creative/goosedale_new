@extends('admin.layouts.app')
@section('title', 'Menu choices')
@section('content')
<x-admin.page-header title="Menu choices" :actions="[['label' => 'Add Menu Choice', 'href' => route('admin.menu-choices.create'), 'variant' => 'primary']]" />
@include('admin.partials.alerts')
<form method="GET" action="{{ route('admin.menu-choices.index') }}" class="module-filters admin-filters">
    <label>Menu name<input name="menu_name" value="{{ request('menu_name') }}" maxlength="255"></label>
    <label>Category<select name="category"><option value="">All categories</option>@foreach([1=>'Starters',2=>'Main Course',3=>'Dessert',4=>'Wine',5=>'Accompaniments'] as $value=>$label)<option value="{{ $value }}" @selected((string)request('category') === (string)$value)>{{ $label }}</option>@endforeach</select></label>
    <label>Event<select name="event_type"><option value="">All events</option><option value="0" @selected(request('event_type') === '0')>Christmas Party</option><option value="1" @selected(request('event_type') === '1')>New Year Eve</option></select></label>
    <label>Status<select name="status"><option value="">All statuses</option><option value="1" @selected(request('status') === '1')>Active</option><option value="0" @selected(request('status') === '0')>Inactive</option></select></label>
    <x-admin.filter-actions :reset-url="route('admin.menu-choices.index')" />
</form>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Name</th><th>Category</th><th>Event</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($records as $record)
<tr><td>{{ $record->menu_name }}</td><td>{{ [1=>'Starters',2=>'Main Course',3=>'Dessert',4=>'Wine',5=>'Accompaniments'][$record->category] ?? $record->category }}</td><td>{{ $record->event_type === 1 ? 'New Year Eve' : 'Christmas Party' }}</td><td><x-admin.status-badge :tone="$record->status ? 'positive' : 'neutral'">{{ $record->status ? 'Active' : 'Inactive' }}</x-admin.status-badge></td><td><div class="table-actions">
<a href="{{ route('admin.menu-choices.edit', $record->id) }}">Edit</a>
<form method="POST" action="{{ route('admin.menu-choices.status', $record->id) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $record->status ? 0 : 1 }}"><button type="submit">{{ $record->status ? 'Deactivate' : 'Activate' }}</button></form>
<form method="POST" action="{{ route('admin.menu-choices.destroy', $record->id) }}" data-confirm="Delete this menu choice?">@csrf @method('DELETE')<button type="submit">Delete</button></form>
</div></td></tr>
@empty<tr><td colspan="5">No menu choices found.</td></tr>@endforelse
</tbody></table></div>
<div class="module-pagination">{{ $records->links() }}</div>
@endsection
