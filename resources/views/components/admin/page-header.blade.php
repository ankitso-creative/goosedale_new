@props(['title', 'actions' => [], 'eyebrow' => null])
<div {{ $attributes->class(['page-heading', 'admin-page-header']) }}>
    <div>@if($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif<h1>{{ $title }}</h1></div>
    @if(count($actions))
        <div class="admin-header-actions">
            @foreach($actions as $action)
                <a href="{{ $action['href'] }}" class="admin-action {{ ($action['variant'] ?? 'secondary') === 'primary' ? 'admin-action-primary' : 'admin-action-secondary' }}">{{ $action['label'] }}</a>
            @endforeach
        </div>
    @endif
</div>
