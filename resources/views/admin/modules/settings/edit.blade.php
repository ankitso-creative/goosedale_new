@extends('admin.layouts.app')
@section('title','Settings')
@section('content')
<x-admin.page-header title="Settings" />
<section class="admin-card profile-card">@include('admin.partials.alerts')
<form class="admin-form profile-form settings-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')
@foreach(['website_title'=>'Website title','phone'=>'Phone','result_per_page'=>'Results per page','meta_title'=>'Meta title','meta_description'=>'Meta description','befor_discount'=>'Early booking discount (%)'] as $field=>$label)
<div><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$settings[$field] ?? '') }}" @required(in_array($field,['website_title','result_per_page','befor_discount'],true))></div>
@endforeach
<div><label for="befor_date">Early booking deadline</label><input id="befor_date" type="date" name="befor_date" value="{{ old('befor_date',empty($settings['befor_date']) ? '' : \Carbon\Carbon::createFromTimestamp($settings['befor_date'],config('legacy.timezone'))->format('Y-m-d')) }}"></div>
@foreach(['wed'=>'Wednesday','thr'=>'Thursday','sun'=>'Sunday'] as $day=>$label)<div><label for="day_{{ $day }}">{{ $label }} discount (%)</label><input id="day_{{ $day }}" name="days[{{ $day }}]" type="number" min="0" max="100" step="0.01" value="{{ old('days.'.$day,$settings['days'][$day] ?? '') }}"></div>@endforeach
<div><label for="footer_text">Footer text</label><textarea id="footer_text" name="footer_text" rows="4">{{ old('footer_text',$settings['footer_text'] ?? '') }}</textarea></div>
<div><label for="website_logo">Replacement website logo (optional)</label><input id="website_logo" name="website_logo" type="file" accept=".jpg,.jpeg,.png"></div>
<x-admin.form-actions label="Save settings" />
</form></section>
@endsection
