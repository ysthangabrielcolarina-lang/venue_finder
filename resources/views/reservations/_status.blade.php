@php
    $classes = [
        'pending'   => 'bg-amber-50 text-amber-800 ring-amber-200',
        'confirmed' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'rejected'  => 'bg-red-50 text-red-800 ring-red-200',
        'cancelled' => 'bg-gray-100 text-gray-700 ring-gray-200',
        'expired'   => 'bg-gray-100 text-gray-700 ring-gray-200',
    ];

    $dots = [
        'pending'   => 'bg-amber-500',
        'confirmed' => 'bg-emerald-500',
        'rejected'  => 'bg-red-500',
        'cancelled' => 'bg-gray-400',
        'expired'   => 'bg-gray-400',
    ];
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $classes[$status] ?? 'bg-gray-100 text-gray-700 ring-gray-200' }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $dots[$status] ?? 'bg-gray-400' }}" aria-hidden="true"></span>
    {{ ucfirst($status) }}
</span>