@props(['tone' => 'neutral'])
<span {{ $attributes->class('admin-status-badge') }} data-tone="{{ in_array($tone, ['positive', 'neutral', 'warning'], true) ? $tone : 'neutral' }}">{{ $slot }}</span>
