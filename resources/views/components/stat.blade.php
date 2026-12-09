@props(['label', 'value', 'icon', 'color' => 'primary'])
<div class="card card-sm h-100">
    <div class="card-body d-flex align-items-start gap-3">
        <span class="avatar bg-{{ $color }}-lt flex-shrink-0 d-none d-sm-inline-flex"><i class="bi bi-{{ $icon }} fs-3"></i></span>
        <div class="overflow-hidden">
            <div class="text-secondary small">{{ $label }}</div>
            <div class="h2 mb-0">{{ $value }}</div>
            <div class="small text-secondary">{{ $slot }}</div>
        </div>
    </div>
</div>
