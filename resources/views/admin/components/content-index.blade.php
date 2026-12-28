@php($headerActions = [['label' => $labelField === 'email' ? 'Add Recipient' : ($routeName === 'admin.pages' ? 'Add Page' : 'Add Email Template'), 'href' => route($routeName.'.create'), 'variant' => 'primary']])
@if($hasStatus ?? false)
    @php($headerActions[] = ['label' => 'Export CSV', 'href' => route($routeName.'.export', request()->only(['q', 'status']))])
@endif
<x-admin.page-header :title="$moduleTitle" :actions="$headerActions" />
@include('admin.partials.alerts')
<form class="module-filters admin-filters" method="GET" action="{{ route($routeName.'.index') }}"><label>Search<input name="q" value="{{ request('q') }}" maxlength="255"></label>
@if($hasStatus ?? false)<label>Status<select name="status"><option value="">All statuses</option><option value="1" @selected(request('status') === '1')>Active</option><option value="0" @selected(request('status') === '0')>Inactive</option></select></label>@endif
<x-admin.filter-actions :reset-url="route($routeName.'.index')" /></form>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>{{ $labelField === 'email' ? 'Email address' : 'Title' }}</th>@if($hasStatus ?? false)<th>Status</th>@endif<th>Actions</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->{$labelField} }}</td>@if($hasStatus ?? false)<td><x-admin.status-badge :tone="$record->status ? 'positive' : 'neutral'">{{ $record->status ? 'Active' : 'Inactive' }}</x-admin.status-badge></td>@endif<td><div class="table-actions"><a href="{{ route($routeName.'.show', $record->id) }}">View</a><a href="{{ route($routeName.'.edit', $record->id) }}">Edit</a>
@if($hasStatus ?? false)<form method="POST" action="{{ route($routeName.'.status', $record->id) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $record->status ? 0 : 1 }}"><button type="submit">{{ $record->status ? 'Deactivate' : 'Activate' }}</button></form>@endif
<form method="POST" action="{{ route($routeName.'.destroy', $record->id) }}" data-confirm="Delete this record?">@csrf @method('DELETE')<button type="submit">Delete</button></form></div></td></tr>@empty<tr><td colspan="{{ ($hasStatus ?? false) ? 3 : 2 }}">No records found.</td></tr>@endforelse
</tbody></table></div><div class="module-pagination">{{ $records->links() }}</div>
