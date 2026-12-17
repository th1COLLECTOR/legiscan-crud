@extends('layouts.app')

@section('title', 'Duplicate & Erratum Review')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Duplicate &amp; Mismatch Review</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Inspect records flagged by SHA-256 file hash matching, exact document number duplication, SC Code mismatch, or Held for Erratum status.
            </p>
        </div>

        @if($canEncode)
            <a href="{{ route('records.create') }}" class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white shadow-sm">
                + Verify New Upload
            </a>
        @endif
    </div>

    <!-- Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Total Active Alerts</div>
            <div class="text-2xl font-bold text-rose-700 mt-1 tabular-nums">{{ $alerts->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Exact Number Conflicts</div>
            <div class="text-2xl font-bold text-amber-700 mt-1 tabular-nums">{{ $duplicateNumbers->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">SHA-256 Hash Groups</div>
            <div class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $duplicateHashes->count() }}</div>
        </div>
    </div>

    <!-- Active Alerts List -->
    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="dup-alerts-table-heading" class="text-sm font-bold text-slate-900">Flagged Records Requiring Secretary Review</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Holding an erratum saves the conflicting upload alongside the original record so you can compare both, then <strong>View Record</strong>, <strong>Edit / Renumber</strong>, or <strong>Delete Duplicate</strong>.
                </p>
            </div>
        </div>

        <div tabindex="0" role="region" aria-labelledby="dup-alerts-table-heading" class="table-wrapper">
            <table class="compact-responsive-table w-full text-left border-collapse text-xs">
                <caption class="visually-hidden">Duplicate and erratum alerts requiring resolution</caption>
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-500">
                        <th scope="col" class="py-3 px-3 w-32">Alert Type</th>
                        <th scope="col" class="py-3 px-3 w-64">Document</th>
                        <th scope="col" class="py-3 px-3">Reason / Conflict Detail</th>
                        <th scope="col" class="py-3 px-3 w-36">Status</th>
                        <th scope="col" class="py-3 px-3 text-right w-56">Resolution Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($alerts as $alert)
                        @php $rec = $alert['record']; @endphp
                        <tr class="hover:bg-slate-50 align-top">
                            <td data-label="Alert Type" class="py-3 px-3 whitespace-nowrap">
                                <span class="inline-block rounded-md border px-2 py-0.5 text-[11px] font-bold {{ $alert['tone'] === 'amber' ? 'bg-amber-50 text-amber-800 border-amber-200' : ($alert['tone'] === 'orange' ? 'bg-orange-50 text-orange-800 border-orange-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}">
                                    {{ $alert['badge'] }}
                                </span>
                            </td>
                            <td data-label="Document" class="py-3 px-3 min-w-0">
                                <div class="font-bold text-slate-900">{{ $rec->fullCode() }}</div>
                                <div class="text-slate-600 line-clamp-2">{{ $rec->title }}</div>
                            </td>
                            <td data-label="Conflict Detail" class="py-3 px-3 text-slate-600 leading-relaxed">{{ $alert['description'] }}</td>
                            <td data-label="Status" class="py-3 px-3 whitespace-nowrap">
                                @include('records.partials.status-badge', ['status' => $rec->status])
                            </td>
                            <td data-label="Actions" class="actions-cell py-3 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-x-2.5 gap-y-1">
                                    <a href="{{ route('records.show', ['record' => $rec, 'from' => 'duplicates']) }}" title="View record metadata and attached scan" class="inline-flex items-center gap-1 text-emerald-700 hover:text-emerald-900 font-semibold">
                                        @include('records.partials.action-icon', ['icon' => 'view'])
                                        <span>View Record</span>
                                    </a>
                                    @if($canVerify || $canResolveErratum)
                                        <a href="{{ route('records.edit', ['record' => $rec, 'from' => 'duplicates']) }}" title="Compare both duplicate files side-by-side and edit/renumber to resolve" class="inline-flex items-center gap-1 text-sky-700 hover:text-sky-900 font-semibold">
                                            @include('records.partials.action-icon', ['icon' => 'edit'])
                                            <span>Edit / Renumber</span>
                                        </a>
                                    @endif
                                    @if($canDelete)
                                        <button
                                            type="button"
                                            data-delete-url="{{ route('records.destroy', $rec) }}"
                                            data-delete-label="{{ $rec->fullCode() }}"
                                            title="Permanently delete this duplicate record"
                                            class="inline-flex items-center gap-1 text-rose-600 hover:text-rose-800 font-semibold"
                                        >
                                            @include('records.partials.action-icon', ['icon' => 'delete'])
                                            <span>Delete Duplicate</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-4 text-center text-emerald-700 font-semibold">
                                Zero duplicate conflicts or erratum holds found in SQLite.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
