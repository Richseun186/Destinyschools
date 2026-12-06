@props(['label', 'value', 'hint' => null, 'tone' => 'indigo'])
@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-700',
        'green' => 'bg-green-50 text-green-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'blue' => 'bg-blue-50 text-blue-700',
        'gray' => 'bg-gray-100 text-gray-700',
    ];
@endphp
<div class="rounded-lg border border-gray-100 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between">
        <span class="text-sm text-gray-500">{{ $label }}</span>
        <span class="rounded-md px-2 py-0.5 text-xs font-medium {{ $tones[$tone] ?? $tones['indigo'] }}">{{ $value }}</span>
    </div>
    @if ($hint)
        <div class="mt-2 text-xs text-gray-400">{{ $hint }}</div>
    @endif
</div>
