@props(['label' => 'Save changes', 'cancelUrl' => null])
<div class="admin-form-actions">
    <button type="submit" class="admin-action admin-action-primary">{{ $label }}</button>
    @if($cancelUrl)<a href="{{ $cancelUrl }}" class="admin-action admin-action-secondary">Cancel</a>@endif
</div>
