@php
    $badgeClasses = match ($status) {
        'Approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        '3rd Reading' => 'bg-amber-50 text-amber-800 border-amber-200',
        '2nd Reading' => 'bg-sky-50 text-sky-700 border-sky-200',
        '1st Reading' => 'bg-slate-100 text-slate-700 border-slate-200',
        'Vetoed' => 'bg-rose-50 text-rose-700 border-rose-200',
        'Held for Erratum' => 'bg-red-50 text-red-700 border-red-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };

    $dotClasses = match ($status) {
        'Approved' => 'bg-emerald-500',
        '3rd Reading' => 'bg-amber-500',
        '2nd Reading' => 'bg-sky-500',
        '1st Reading' => 'bg-slate-400',
        'Vetoed', 'Held for Erratum' => 'bg-rose-500',
        default => 'bg-slate-400',
    };
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $badgeClasses }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $dotClasses }}" aria-hidden="true"></span>
    {{ $status }}
</span>
