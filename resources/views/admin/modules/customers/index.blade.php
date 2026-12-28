@extends('admin.layouts.app')
@section('title','Customers')
@section('content-class', 'customers-reference')
@section('content')
<section class="customers-page" aria-labelledby="customers-title">
    <div class="page-heading customers-header">
        <h1 id="customers-title">Customers</h1>
        <div class="customers-header-actions">
            <a href="{{ route('admin.customers.create') }}" class="module-action customers-button customers-button-primary">Add Customer</a>
            <a href="{{ route('admin.customers.export', request()->only(['name', 'email', 'phone', 'status'])) }}" class="customers-button customers-button-secondary">Export CSV</a>
        </div>
    </div>
    @include('admin.partials.alerts')
    <form method="GET" class="module-filters customers-filters" action="{{ route('admin.customers.index') }}">
        @foreach(['name'=>'Name', 'email'=>'Email', 'phone'=>'Phone'] as $field=>$label)
            <label>{{ $label }}<input name="{{ $field }}" value="{{ request($field) }}" maxlength="255"></label>
        @endforeach
        <label class="customers-status-filter">Status
            <select name="status">
                <option value="">All statuses</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
        </label>
        <button type="submit" class="module-action customers-button customers-button-primary">Filter</button>
        <a href="{{ route('admin.customers.index') }}" class="customers-button customers-button-secondary">Reset</a>
    </form>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead><tbody>@forelse($records as $record)<tr><td>{{ $record->name }}</td><td>{{ $record->email }}</td><td>{{ $record->phone }}</td><td>{{ $record->status ? 'Active' : 'Inactive' }}</td><td><div class="table-actions"><form method="POST" action="{{ route('admin.customers.password-reset',$record->id) }}" data-confirm="Send a password reset link?">@csrf<button type="submit">Send password reset</button></form><a href="{{ route('admin.customers.edit',$record->id) }}">Edit</a><form method="POST" action="{{ route('admin.customers.status',$record->id) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $record->status ? 0 : 1 }}"><button type="submit">{{ $record->status ? 'Deactivate' : 'Activate' }}</button></form><form method="POST" action="{{ route('admin.customers.destroy',$record->id) }}" data-confirm="Delete this customer?">@csrf @method('DELETE')<button type="submit">Delete</button></form></div></td></tr>@empty<tr><td colspan="5">No customers found.</td></tr>@endforelse</tbody></table></div><div class="module-pagination">{{ $records->links() }}</div>
</section>
@endsection

