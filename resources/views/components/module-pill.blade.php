@props(['module' => 'MM', 'label' => null])

@php
    $m = strtoupper($module);
    $classes = match ($m) {
        'SD' => 'bg-blue-100 text-blue-700 ring-1 ring-inset ring-blue-600/20',
        'MM' => 'bg-emerald-100 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
        'PR', 'AMBER' => 'bg-amber-100 text-amber-800 ring-1 ring-inset ring-amber-600/20',
        'AR', 'TEAL' => 'bg-teal-100 text-teal-700 ring-1 ring-inset ring-teal-600/20',
        default => 'bg-slate-200 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold tracking-wide uppercase {$classes}"]) }}>
    {{ $label ?? $m }}
</span>
