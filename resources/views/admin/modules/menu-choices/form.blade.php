@extends('admin.layouts.app')
@section('title', $record ? 'Edit menu choice' : 'Add menu choice')
@section('content')
<x-admin.page-header :title="$record ? 'Edit menu choice' : 'Add menu choice'" :actions="[['label' => 'Cancel', 'href' => route('admin.menu-choices.index')]]" />
<section class="admin-card profile-card">
    @include('admin.partials.alerts')
    <form class="admin-form profile-form" method="POST" action="{{ $record ? route('admin.menu-choices.update', $record->id) : route('admin.menu-choices.store') }}">
        @csrf @if($record) @method('PUT') @endif
        <div><label for="menu_name">Menu name</label><input id="menu_name" name="menu_name" required maxlength="255" value="{{ old('menu_name', $record?->menu_name) }}"></div>
        <div><label for="category">Category</label><select id="category" name="category" required>@foreach([1=>'Starters',2=>'Main Course',3=>'Dessert',4=>'Wine',5=>'Accompaniments'] as $value=>$label)<option value="{{ $value }}" @selected((int)old('category', $record?->category ?? 1) === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="event_type">Event type</label><select id="event_type" name="event_type" required><option value="0" @selected((int)old('event_type', $record?->event_type ?? 0) === 0)>Christmas Party</option><option value="1" @selected((int)old('event_type', $record?->event_type ?? 0) === 1)>New Year Eve</option></select></div>
        <x-admin.form-actions label="Save menu choice" />
    </form>
</section>
@endsection
