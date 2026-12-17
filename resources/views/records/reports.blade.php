@extends('layouts.app')

@section('title', 'Monthly Legislative Summary Reports')

@section('content')
    <!-- Formal Print-Only Municipal Letterhead -->
    <div class="print-only border-b-2 border-slate-800 pb-4 mb-6 text-center">
        <p class="text-xs uppercase tracking-widest text-slate-600">Republic of the Philippines</p>
        <p class="text-sm font-semibold text-slate-800">Province of Davao del Sur &bull; Municipality of Sulop</p>
        <h1 class="text-xl font-bold uppercase tracking-wide text-slate-900 mt-1">Office of the Sangguniang Bayan</h1>
        <p class="text-sm font-semibold text-slate-700 mt-1">
            Legislative Records Monthly Summary Report
            @if($year !== '') &mdash; Series {{ $year }} @endif
            @if($type !== '') ({{ $type }}) @endif
        </p>
        <p class="text-xs text-slate-500 mt-1">Generated Offline via SQLite Registry on {{ now()->format('F d, Y h:i A') }}</p>
    </div>

    <!-- Interactive Top Bar -->
    <div class="no-print flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Monthly Legislative Reports</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Executive legislative digest by measure type, committee SC Code, and session status with clean print formatting.
            </p>
        </div>

        @if($canPrintReports)
            <button
                type="button"
                id="printSummaryBtn"
                class="inline-flex items-center gap-2 rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Print Summary
            </button>
        @else
            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-500">
                Printing Restricted for {{ $roleMeta['label'] }}
            </span>
        @endif
    </div>

    <!-- Report Filters -->
    <div class="no-print rounded-2xl bg-white border border-slate-200/90 p-4 shadow-sm">
        <search>
            <form action="{{ route('records.reports') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="report-year" class="block text-xs font-semibold text-slate-700 mb-1">Series Year</label>
                    <select id="report-year" name="year" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Years</option>
                        @foreach($availableYears as $availYear)
                            <option value="{{ $availYear }}" @selected($year === $availYear)>Series {{ $availYear }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="report-type" class="block text-xs font-semibold text-slate-700 mb-1">Document Type</label>
                    <select id="report-type" name="type" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Document Types</option>
                        @foreach($documentTypes as $docType)
                            <option value="{{ $docType }}" @selected($type === $docType)>{{ $docType }}</option>
                        @endforeach
                    </select>
                </div>

                @if($year !== '' || $type !== '')
                    <a href="{{ route('records.reports') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline py-2">
                        Reset
                    </a>
                @endif
            </form>
        </search>
    </div>

    <!-- Report Breakdown Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="print-card rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Total Measures</div>
            <div class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $records->count() }}</div>
        </div>
        <div class="print-card rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Ordinances</div>
            <div class="text-2xl font-bold text-sky-700 mt-1 tabular-nums">{{ $byType['Ordinance'] ?? 0 }}</div>
        </div>
        <div class="print-card rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Resolutions</div>
            <div class="text-2xl font-bold text-violet-700 mt-1 tabular-nums">{{ $byType['Resolution'] ?? 0 }}</div>
        </div>
        <div class="print-card rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Committee Reports</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ $byType['Committee Report'] ?? 0 }}</div>
        </div>
    </div>

    <!-- Status & Committee Summary Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <section class="print-card rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Breakdown by Legislative Status</h2>
            <dl class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                @foreach($statuses as $st)
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                        <dt class="text-slate-500 font-medium">{{ $st }}</dt>
                        <dd class="text-lg font-bold text-slate-900 mt-0.5 tabular-nums">{{ $byStatus[$st] ?? 0 }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="print-card rounded-2xl bg-white border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Active Standing Committees (SC Codes)</h2>
            <div class="space-y-2 text-xs">
                @forelse($byCommittee as $code => $count)
                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span>
                            <span class="font-mono font-bold text-sky-800">{{ $code }}</span>
                            <span class="text-slate-600 ml-1">{{ $scCodes[$code] ?? 'Committee' }}</span>
                        </span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ $count }}</span>
                    </div>
                @empty
                    <p class="text-slate-400">No SC Code assignments in the current filter.</p>
                @endforelse
            </div>
        </section>
    </div>

    <!-- Printable Summary Table -->
    <section class="print-card rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100">
            <h2 id="summary-table-heading" class="text-sm font-bold text-slate-900">Official Legislative Summary Schedule</h2>
        </div>

        <div tabindex="0" role="region" aria-labelledby="summary-table-heading" class="table-wrapper">
            <table class="w-full text-left border-collapse text-xs">
                <caption class="visually-hidden">Printable summary of Sangguniang Bayan legislative measures</caption>
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-600">
                        <th scope="col" class="py-2.5 px-4">Reference</th>
                        <th scope="col" class="py-2.5 px-4">Type</th>
                        <th scope="col" class="py-2.5 px-4">Title</th>
                        <th scope="col" class="py-2.5 px-4">Sponsor / Author</th>
                        <th scope="col" class="py-2.5 px-4">SC Code</th>
                        <th scope="col" class="py-2.5 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $record)
                        <tr>
                            <td class="py-2.5 px-4 font-bold text-slate-900 whitespace-nowrap">{{ $record->fullCode() }}</td>
                            <td class="py-2.5 px-4 whitespace-nowrap">{{ $record->document_type }}</td>
                            <td class="py-2.5 px-4">{{ $record->title }}</td>
                            <td class="py-2.5 px-4">{{ $record->author ?: '—' }}</td>
                            <td class="py-2.5 px-4 font-mono whitespace-nowrap">{{ $record->sc_code ?: '—' }}</td>
                            <td class="py-2.5 px-4 whitespace-nowrap">{{ $record->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">No records included in this report.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Print-Only Certification Footer -->
    <div class="print-only mt-12 pt-6 grid grid-cols-2 gap-12 text-xs text-slate-800">
        <div>
            <p class="text-slate-500 mb-10">Prepared &amp; Certified Correct by:</p>
            <p class="font-bold uppercase border-t border-slate-400 pt-1 inline-block pr-12">Secretary to the Sangguniang Bayan</p>
            <p class="text-slate-500">Municipality of Sulop, Davao del Sur</p>
        </div>
        <div>
            <p class="text-slate-500 mb-10">Attested by:</p>
            <p class="font-bold uppercase border-t border-slate-400 pt-1 inline-block pr-12">Municipal Vice Mayor / Presiding Officer</p>
            <p class="text-slate-500">Sangguniang Bayan — Sulop</p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const printBtn = document.getElementById('printSummaryBtn');
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }
})();
</script>
@endpush
