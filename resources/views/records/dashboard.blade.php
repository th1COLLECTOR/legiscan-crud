@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $safeTotal = max($totalRecords, 1);

        $typeBreakdown = [
            [
                'label' => 'Ordinances',
                'filter' => 'Ordinance',
                'count' => $ordinancesCount,
                'thisYear' => $ordinancesThisYear,
                'pct' => $totalRecords > 0 ? round(($ordinancesCount / $safeTotal) * 100) : 0,
                'hex' => '#dc2626',
                'dot' => 'bg-red-600',
                'badge' => 'bg-red-50 text-red-700 border-red-200',
                'text' => 'text-red-700',
                'iconBg' => 'bg-red-50 text-red-700',
                'borderTop' => 'border-t-red-500',
            ],
            [
                'label' => 'Resolutions',
                'filter' => 'Resolution',
                'count' => $resolutionsCount,
                'thisYear' => $resolutionsThisYear,
                'pct' => $totalRecords > 0 ? round(($resolutionsCount / $safeTotal) * 100) : 0,
                'hex' => '#16a34a',
                'dot' => 'bg-green-600',
                'badge' => 'bg-green-50 text-green-700 border-green-200',
                'text' => 'text-green-700',
                'iconBg' => 'bg-green-50 text-green-700',
                'borderTop' => 'border-t-green-500',
            ],
            [
                'label' => 'Committee Reports',
                'filter' => 'Committee Report',
                'count' => $reportsCount,
                'thisYear' => $reportsThisYear,
                'pct' => $totalRecords > 0 ? round(($reportsCount / $safeTotal) * 100) : 0,
                'hex' => '#eab308',
                'dot' => 'bg-yellow-500',
                'badge' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
                'text' => 'text-yellow-800',
                'iconBg' => 'bg-yellow-50 text-yellow-700',
                'borderTop' => 'border-t-yellow-400',
            ],
        ];

        $ordStop = $totalRecords > 0 ? round(($ordinancesCount / $safeTotal) * 100, 2) : 0;
        $resStop = $totalRecords > 0 ? round((($ordinancesCount + $resolutionsCount) / $safeTotal) * 100, 2) : 0;
        $donutGradient = $totalRecords > 0
            ? "conic-gradient(#dc2626 0% {$ordStop}%, #16a34a {$ordStop}% {$resStop}%, #eab308 {$resStop}% 100%)"
            : 'conic-gradient(#e2e8f0 0% 100%)';

        $statusPalette = [
            'Approved' => ['bar' => 'bg-emerald-500', 'dot' => 'bg-emerald-500', 'text' => 'text-emerald-700'],
            '3rd Reading' => ['bar' => 'bg-amber-500', 'dot' => 'bg-amber-500', 'text' => 'text-amber-700'],
            '2nd Reading' => ['bar' => 'bg-sky-500', 'dot' => 'bg-sky-500', 'text' => 'text-sky-700'],
            '1st Reading' => ['bar' => 'bg-slate-400', 'dot' => 'bg-slate-400', 'text' => 'text-slate-600'],
            'Vetoed' => ['bar' => 'bg-rose-500', 'dot' => 'bg-rose-500', 'text' => 'text-rose-700'],
            'Held for Erratum' => ['bar' => 'bg-red-600', 'dot' => 'bg-red-600', 'text' => 'text-red-700'],
        ];

        $approvedCount = $statusCounts['Approved'] ?? 0;
        $approvalRate = $totalRecords > 0 ? round(($approvedCount / $safeTotal) * 100) : 0;
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Legislative Records Dashboard</h1>
            <p class="text-sm text-slate-500 mt-0.5">Automated legislative records management console</p>
        </div>

        @if($canEncode)
            <a href="{{ route('records.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition">
                <span>+ Encode New Record</span>
            </a>
        @endif
    </div>

    @if(! $canDashboard)
        <section class="rounded-2xl bg-white border border-amber-200 p-8 text-center shadow-sm">
            <h2 class="text-base font-bold text-slate-900">Dashboard Access Restricted</h2>
            <p class="text-xs text-slate-600 mt-1">
                Dashboard metrics and recent records are currently disabled for <strong>{{ $roleMeta['full'] }}</strong> in RBAC settings.
            </p>
            <a href="{{ route('records.rbac') }}" class="mt-4 inline-flex rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white">
                View RBAC Permissions
            </a>
        </section>
    @else

    <!-- KPI SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach($typeBreakdown as $item)
            <section class="rounded-2xl bg-white border border-slate-200 border-t-4 {{ $item['borderTop'] }} p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">{{ $item['label'] }}</p>
                        <p class="text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $item['count'] }}</p>
                    </div>
                    <span class="h-9 w-9 rounded-xl {{ $item['iconBg'] }} flex items-center justify-center shrink-0" aria-hidden="true">
                        @if($item['filter'] === 'Ordinance')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                            </svg>
                        @elseif($item['filter'] === 'Resolution')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        @endif
                    </span>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="{{ $item['text'] }} font-medium">{{ $item['thisYear'] }} in {{ now()->year }}</span>
                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $item['badge'] }}">{{ $item['pct'] }}%</span>
                </div>
            </section>
        @endforeach

        <section class="rounded-2xl bg-white border border-slate-200 border-t-4 border-t-forest-700 p-5 shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Total Archived</p>
                    <p class="text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ $totalRecords }}</p>
                </div>
                <span class="h-9 w-9 rounded-xl bg-emerald-50 text-forest-800 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                </span>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-600 font-medium">{{ $approvedCount }} approved ({{ $approvalRate }}%)</span>
                @if($alerts->count() > 0 && ($isAdmin || $isSecretariat))
                    <a href="{{ route('records.duplicates') }}" class="rounded-full bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 text-[11px] font-semibold hover:bg-rose-100 transition">
                        {{ $alerts->count() }} {{ \Illuminate\Support\Str::plural('alert', $alerts->count()) }}
                    </a>
                @elseif($alerts->count() > 0)
                    <span class="rounded-full bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 text-[11px] font-semibold">
                        {{ $alerts->count() }} {{ \Illuminate\Support\Str::plural('alert', $alerts->count()) }}
                    </span>
                @else
                    <span class="rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold">Clear</span>
                @endif
            </div>
        </section>
    </div>

    <!-- COLOR-CATEGORIZED ANALYTICS CHARTS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Document Type Donut Chart -->
        <section class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm" aria-labelledby="chart-type-heading">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 id="chart-type-heading" class="text-sm font-bold text-slate-900">Document Type Breakdown</h2>
                    <p class="text-xs text-slate-500">Color-coded archive distribution by category</p>
                </div>
                <span class="text-[11px] font-semibold text-slate-500 bg-slate-100 rounded-full px-2.5 py-1">{{ $totalRecords }} total</span>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative h-40 w-40 shrink-0 rounded-full flex items-center justify-center shadow-inner" style="background: {{ $donutGradient }};" role="img" aria-label="Donut chart showing {{ $ordinancesCount }} Ordinances, {{ $resolutionsCount }} Resolutions, and {{ $reportsCount }} Committee Reports">
                    <div class="h-24 w-24 rounded-full bg-white shadow-sm flex flex-col items-center justify-center text-center">
                        <span class="text-2xl font-bold text-slate-900 tabular-nums leading-none">{{ $totalRecords }}</span>
                        <span class="text-[11px] font-medium text-slate-500 mt-1">Records</span>
                    </div>
                </div>

                <dl class="w-full space-y-2.5">
                    @foreach($typeBreakdown as $item)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 hover:bg-slate-50 transition">
                            <dt class="flex items-center gap-2.5 text-xs font-semibold text-slate-800">
                                <span class="h-3 w-3 rounded-full {{ $item['dot'] }} shrink-0" aria-hidden="true"></span>
                                <a href="{{ route('dashboard', ['type' => $item['filter']]) }}" class="hover:underline">
                                    {{ $item['label'] }}
                                </a>
                            </dt>
                            <dd class="flex items-center gap-2 text-xs tabular-nums">
                                <span class="font-bold text-slate-900">{{ $item['count'] }}</span>
                                <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $item['badge'] }}">{{ $item['pct'] }}%</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        <!-- Legislative Status Pipeline Chart -->
        <section class="rounded-2xl bg-white border border-slate-200 p-5 shadow-sm" aria-labelledby="chart-status-heading">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 id="chart-status-heading" class="text-sm font-bold text-slate-900">Legislative Status Pipeline</h2>
                    <p class="text-xs text-slate-500">Click any status bar to filter records below</p>
                </div>
                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2.5 py-1">{{ $approvalRate }}% approved</span>
            </div>

            <!-- Stacked Proportion Bar -->
            <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex mb-4" aria-hidden="true">
                @foreach($statusCounts as $statusLabel => $count)
                    @if($count > 0)
                        @php
                            $segPct = round(($count / $safeTotal) * 100, 2);
                            $segColor = $statusPalette[$statusLabel]['bar'] ?? 'bg-slate-400';
                        @endphp
                        <div class="{{ $segColor }} h-full" style="width: {{ $segPct }}%" title="{{ $statusLabel }}: {{ $count }}"></div>
                    @endif
                @endforeach
            </div>

            <!-- Individual Categorized Bars -->
            <dl class="space-y-2.5">
                @foreach($statusCounts as $statusLabel => $count)
                    @php
                        $pct = $totalRecords > 0 ? round(($count / $safeTotal) * 100) : 0;
                        $palette = $statusPalette[$statusLabel] ?? ['bar' => 'bg-slate-400', 'dot' => 'bg-slate-400', 'text' => 'text-slate-600'];
                    @endphp
                    <div class="group">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <dt class="flex items-center gap-2 font-medium text-slate-700">
                                <span class="h-2 w-2 rounded-full {{ $palette['dot'] }}" aria-hidden="true"></span>
                                <a href="{{ route('dashboard', ['status' => $statusLabel]) }}" class="group-hover:text-slate-950 group-hover:underline">
                                    {{ $statusLabel }}
                                </a>
                            </dt>
                            <dd class="tabular-nums text-[11px] font-semibold {{ $palette['text'] }}">
                                {{ $count }} <span class="text-slate-400 font-normal">({{ $pct }}%)</span>
                            </dd>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $palette['bar'] }} transition-all duration-300" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <!-- FILTER BAR -->
    <form action="{{ route('dashboard') }}" method="GET" class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[220px]">
                <label for="dashboard-search" class="block text-xs font-semibold text-slate-700 mb-1">Search</label>
                <input id="dashboard-search" name="search" value="{{ $search }}" type="search" placeholder="Document number, title, author, or remarks" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label for="dashboard-type" class="block text-xs font-semibold text-slate-700 mb-1">Document Type</label>
                <select id="dashboard-type" name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">All Types</option>
                    @foreach($documentTypes as $documentType)
                        <option value="{{ $documentType }}" @selected($type === $documentType)>{{ $documentType }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dashboard-year" class="block text-xs font-semibold text-slate-700 mb-1">Series Year</label>
                <select id="dashboard-year" name="year" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">All Years</option>
                    @foreach($availableYears as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === $availableYear)>Series {{ $availableYear }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dashboard-status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select id="dashboard-status" name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $statusOption)
                        <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ $statusOption }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-forest-800 hover:bg-forest-700 text-white text-xs font-semibold px-4 py-2 transition">Apply Filters</button>
            @if($search !== '' || $type !== '' || $year !== '' || $status !== '')
                <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline py-2">Reset</a>
            @endif
        </div>
    </form>

    <!-- LEGISLATIVE RECORDS TABLE -->
    <section class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h2 id="dashboard-records-heading" class="text-sm font-bold text-slate-900">Showing {{ $records->count() }} Legislative {{ \Illuminate\Support\Str::plural('Record', $records->count()) }}</h2>
            <span class="text-xs text-slate-500">SQLite Local Archive</span>
        </div>
        <div tabindex="0" role="region" aria-labelledby="dashboard-records-heading" class="table-wrapper">
            <table class="compact-responsive-table w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="py-3 px-3">Document</th>
                        <th scope="col" class="py-3 px-3">Type</th>
                        <th scope="col" class="py-3 px-3">Title &amp; Author</th>
                        <th scope="col" class="py-3 px-3">Status</th>
                        <th scope="col" class="py-3 px-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $record)
                        @php
                            $typeBadge = match ($record->document_type) {
                                'Ordinance' => 'bg-red-50 text-red-700 border-red-200',
                                'Resolution' => 'bg-green-50 text-green-700 border-green-200',
                                'Committee Report' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/90">
                            <td data-label="Document" class="py-3 px-3 font-bold text-slate-900 whitespace-nowrap">
                                {{ $record->shortCode() }}
                                <span class="block text-[11px] font-normal text-slate-500">Series {{ $record->series_year }}</span>
                            </td>
                            <td data-label="Type" class="py-3 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $typeBadge }}">
                                    {{ $record->document_type }}
                                </span>
                            </td>
                            <td data-label="Title & Author" class="py-3 px-3 min-w-0">
                                <div class="font-semibold text-slate-900">{{ $record->title }}</div>
                                @if($record->author)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Sponsor/Author: {{ $record->author }}</div>
                                @endif
                            </td>
                            <td data-label="Status" class="py-3 px-3 whitespace-nowrap">
                                @include('records.partials.status-badge', ['status' => $record->status])
                            </td>
                            <td data-label="Actions" class="actions-cell py-3 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="{{ route('records.show', $record) }}" class="inline-flex items-center gap-1 text-emerald-700 hover:text-emerald-900 font-semibold">
                                        @include('records.partials.action-icon', ['icon' => 'view'])
                                        <span>View</span>
                                    </a>
                                    @if($canVerify || $canResolveErratum)
                                        <a href="{{ route('records.edit', $record) }}" class="inline-flex items-center gap-1 text-sky-700 hover:text-sky-900 font-semibold">
                                            @include('records.partials.action-icon', ['icon' => 'edit'])
                                            <span>Edit</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-4 text-center text-slate-400">No legislative records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif
@endsection
