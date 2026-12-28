<x-admin.page-header :title="($record ? 'Edit' : 'Add').' · '.$moduleTitle" :actions="[['label' => 'Cancel', 'href' => route($routeName.'.index')]]" />
<section class="admin-card profile-card">@include('admin.partials.alerts')
<form method="POST" class="admin-form profile-form" enctype="multipart/form-data" action="{{ $record ? route($routeName.'.update',$record->id) : route($routeName.'.store') }}">@csrf @if($record) @method('PUT') @endif
@if($isBooking)
<div><label for="table_booking_date">Event date</label><input type="date" name="table_booking_date" id="table_booking_date" value="{{ old('table_booking_date',$record ? \Carbon\Carbon::createFromTimestamp($record->table_booking_date,config('legacy.timezone'))->format('Y-m-d') : '') }}" required></div>
@foreach(['table_of_ten'=>'Tables of ten','table_of_twelve'=>'Tables of twelve','price'=>'Price','discount'=>'Discount (%)'] as $field=>$label)<div><label for="{{ $field }}">{{ $label }}</label><input type="number" min="0" step="{{ $field === 'price' ? '0.01' : '1' }}" name="{{ $field }}" id="{{ $field }}" value="{{ old($field,$record?->{$field} ?? 0) }}" required></div>@endforeach
<div><label for="category">Event type</label><select id="category" name="category"><option value="0" @selected((int)old('category',$record?->category ?? 0) === 0)>Christmas Party</option><option value="1" @selected((int)old('category',$record?->category ?? 0) === 1)>New Year Eve</option></select></div>
@else<div><label for="title">Title</label><input id="title" name="title" value="{{ old('title',$record?->title) }}" maxlength="255" required></div>@endif
<div><label for="image">{{ $record ? 'Replacement image (optional)' : 'Image' }}</label><input type="file" id="image" name="image" accept=".jpg,.jpeg,.png" @required(!$isBooking && !$record)><p>JPEG or PNG, maximum 20,048 KiB. Images in this module are intentionally public.</p></div>
<x-admin.form-actions />
</form></section>
