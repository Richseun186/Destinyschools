@props(['status'])
@php
    $map = [
        'draft' => 'bg-gray-100 text-gray-700',
        'submitted' => 'bg-blue-100 text-blue-700',
        'approved' => 'bg-amber-100 text-amber-800',
        'published' => 'bg-green-100 text-green-700',
        'active' => 'bg-green-100 text-green-700',
        'graduated' => 'bg-blue-100 text-blue-700',
        'withdrawn' => 'bg-gray-100 text-gray-700',
        'suspended' => 'bg-red-100 text-red-700',
    ];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $map[$status] ?? 'bg-gray-100 text-gray-700' }}">
    {{ ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
