@props(['label', 'value', 'icon', 'color' => 'primary'])
<div class="small-box text-bg-{{ $color }}">
    <div class="inner">
        <h3>{{ $value }}</h3>
        <p>{{ $label }}</p>
        {{ $slot }}
    </div>
    <i class="small-box-icon bi bi-{{ $icon }} d-none d-xl-block" style="font-size:2.5rem; top:.6rem;"></i>
</div>
