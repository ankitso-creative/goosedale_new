@extends('admin.layouts.app')
@section('title','Email logs')
@section('content')
<x-admin.page-header title="Email logs" />@include('admin.partials.alerts')
<form class="module-filters admin-filters" method="GET" action="{{ route('admin.email-logs.index') }}">@foreach(['email_to'=>'Recipient','subject'=>'Subject','action'=>'Action','role'=>'Role'] as $field=>$label)<label>{{ $label }}<input name="{{ $field }}" value="{{ request($field) }}" maxlength="255"></label>@endforeach<x-admin.filter-actions :reset-url="route('admin.email-logs.index')" /></form>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Recipient</th><th>Subject</th><th>Action</th><th>Actions</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->email_to }}</td><td>{{ $record->subject }}</td><td>{{ $record->action }}</td><td><div class="table-actions"><a href="{{ route('admin.email-logs.show',$record->id) }}">View content</a><form method="POST" action="{{ route('admin.email-logs.resend',$record->id) }}" data-confirm="Queue this email for resending?">@csrf<button type="submit">Resend</button></form><form method="POST" action="{{ route('admin.email-logs.destroy',$record->id) }}" data-confirm="Delete this log?">@csrf @method('DELETE')<button type="submit">Delete</button></form></div></td></tr>@empty<tr><td colspan="4">No email logs found.</td></tr>@endforelse
</tbody></table></div><div class="module-pagination">{{ $records->links() }}</div>
@endsection
