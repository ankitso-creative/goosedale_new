@extends('admin.layouts.app')
@section('title','Booking')
@section('content')
<x-admin.page-header :title="$record ? 'Edit booking' : 'Add booking'" :actions="[['label' => 'Cancel', 'href' => route('admin.orders.index')]]" />
<section class="admin-card profile-card">@include('admin.partials.alerts')
@php($details=$record?->tableDetails() ?? [])
<form method="POST" action="{{ $record ? route('admin.orders.update',$record->id) : route('admin.orders.store') }}" class="profile-form" data-booking-form data-order-id="{{ $record?->id }}" data-cheese-amount="{{ $record?->cheese_board ?? 0 }}">@csrf @if($record) @method('PUT') @endif
<label>Customer<select name="user_id" required>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('user_id',$record?->user_id)==$customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>@endforeach</select></label><a href="{{ route('admin.customers.create') }}" class="admin-action admin-action-secondary">Create customer</a>
<label>Event<select name="booking_place_id" required>@foreach($events as $event)<option value="{{ $event->id }}" data-availability-url="{{ route('admin.orders.availability',$event->id) }}" @selected(old('booking_place_id',$events->firstWhere('table_booking_date',$record?->table_booking_date)?->id)==$event->id)>{{ \Carbon\Carbon::createFromTimestamp($event->table_booking_date,config('legacy.timezone'))->format('d M Y') }} — {{ $event->category ? 'New Year tickets' : 'Christmas tables' }} (£{{ $event->price }})</option>@endforeach</select></label>
<p data-booking-availability role="status" aria-live="polite">Select an event to check available places.</p>
<label data-ticket-quantity>New Year tickets<input type="number" name="tickets" min="0" value="{{ old('tickets',$record?->tickets ?? 0) }}"></label>
@foreach(['ten_people'=>['Tables of ten','table_size_of_ten_people',10],'twelve_people'=>['Larger tables (up to 13 guests)','table_size_of_twelve_people',13]] as $field=>$settings)
<fieldset data-table-people data-capacity-key="{{ $field==='ten_people' ? 'ten' : 'twelve' }}"><legend>{{ $settings[0] }}: guests per table</legend><div data-table-rows>@foreach(old($field,$details[$settings[1]] ?? []) as $people)<label>Guests<input type="number" name="{{ $field }}[]" min="1" max="{{ $settings[2] }}" value="{{ $people }}" required><button type="button" data-remove-table>Remove</button></label>@endforeach</div><button type="button" data-add-table data-field="{{ $field }}" data-max="{{ $settings[2] }}">Add table</button></fieldset>@endforeach
<p data-booking-estimate aria-live="polite"></p>
@foreach(['total_amount'=>'Total amount (blank uses event price)','deposit_amount'=>'Amount paid (blank uses £20 per person)','discount'=>'Discount amount'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" type="number" min="0" step="0.01" value="{{ old($key,$record?->$key ?? ($key==='discount' ? 0 : '')) }}"></label>@endforeach
<label>Payment status<select name="payment_status">@foreach(['SUCCESS','PENDING','CANCEL','BANK TRANSFER DEPOSIT','BANK TRANSFER PENDING','BANK TRANSFER SUCCESS'] as $status)<option @selected(old('payment_status',$record?->payment_status)===$status)>{{ $status }}</option>@endforeach</select></label>
<label>Special request<textarea name="request">{{ old('request',$record?->request) }}</textarea></label><label>Internal comments<textarea name="comments">{{ old('comments',$record?->comments) }}</textarea></label><x-admin.form-actions label="Save booking" /></form></section>
@endsection
