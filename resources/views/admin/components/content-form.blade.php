<x-admin.page-header :title="($record ? 'Edit' : 'Add').' · '.$moduleTitle" :actions="[['label' => 'Cancel', 'href' => route($routeName.'.index')]]" />
<section class="admin-card profile-card">
@include('admin.partials.alerts')
<form class="admin-form profile-form" method="POST" action="{{ $record ? route($routeName.'.update', $record->id) : route($routeName.'.store') }}">
@csrf @if($record) @method('PUT') @endif
@foreach($fields as $field=>[$label,$type])
<div><label for="{{ $field }}">{{ $label }}</label>
@if($type === 'textarea')<textarea id="{{ $field }}" name="{{ $field }}" rows="10" maxlength="100000" required>{{ old($field, $record?->{$field}) }}</textarea>
@else<input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $record?->{$field}) }}" maxlength="255" required @readonly($record && in_array($field, $immutable ?? [], true))>@endif
</div>
@endforeach
<x-admin.form-actions />
</form></section>
