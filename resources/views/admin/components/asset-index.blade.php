@php($headerActions = [['label' => $isBooking ? 'Add Event Date' : 'Add Media', 'href' => route($routeName.'.create'), 'variant' => 'primary']])
<x-admin.page-header :title="$moduleTitle" :actions="$headerActions" />
@include('admin.partials.alerts')
<form class="module-filters admin-filters" method="GET" action="{{ route($routeName.'.index') }}">
@if($isBooking)
<label>From<input type="date" name="from" value="{{ request('from') }}"></label><label>To<input type="date" name="to" value="{{ request('to') }}"></label>
<label>Event<select name="category"><option value="">All events</option><option value="0" @selected(request('category') === '0')>Christmas Party</option><option value="1" @selected(request('category') === '1')>New Year Eve</option></select></label>
<label>Availability<select name="sold"><option value="">All</option><option value="0" @selected(request('sold') === '0')>Available</option><option value="1" @selected(request('sold') === '1')>Sold out</option></select></label>
@else<label>Title<input name="q" value="{{ request('q') }}" maxlength="255"></label>@endif
<x-admin.filter-actions :reset-url="route($routeName.'.index')" /></form>
<div class="table-scroll"><table class="admin-table"><thead><tr><th>{{ $isBooking ? 'Event date' : 'Title' }}</th>@if($isBooking)<th>Tables (10 / 12)</th><th>Price</th><th>Availability</th>@endif<th>Actions</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $isBooking ? \Carbon\Carbon::createFromTimestamp($record->table_booking_date,config('legacy.timezone'))->format('d M Y') : $record->title }}</td>
@if($isBooking)<td>{{ $record->table_of_ten }} / {{ $record->table_of_twelve }} ({{ $record->numbers_of_table }} total)</td><td>{{ $record->price }}</td><td><x-admin.status-badge :tone="$record->sold ? 'warning' : 'positive'">{{ $record->sold ? 'Sold out' : 'Available' }}</x-admin.status-badge></td>@endif
<td><div class="table-actions"><a href="{{ route($routeName.'.edit',$record->id) }}">Edit</a>
@if($record->attachment)<a href="{{ route($routeName.'.download',$record->id) }}">Download image</a>@endif
@if($isBooking)<form method="POST" action="{{ route($routeName.'.sold',$record->id) }}">@csrf @method('PATCH')<input type="hidden" name="sold" value="{{ $record->sold ? 0 : 1 }}"><button type="submit">{{ $record->sold ? 'Mark available' : 'Mark sold out' }}</button></form>@endif
<form method="POST" action="{{ route($routeName.'.destroy',$record->id) }}" data-confirm="Delete this record?">@csrf @method('DELETE')<button type="submit">Delete</button></form></div></td></tr>
@empty<tr><td colspan="{{ $isBooking ? 5 : 2 }}">No records found.</td></tr>@endforelse
</tbody></table></div><div class="module-pagination">{{ $records->links() }}</div>
