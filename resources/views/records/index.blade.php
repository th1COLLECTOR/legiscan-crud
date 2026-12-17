@extends('layouts.app')

@section('title', 'Legislative Documents & Archive')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Legislative Documents &amp; Archive</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Unified CRUD directory and full-text offline archive for Ordinances, Resolutions, and Committee Reports in SQLite.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('records.reports', ['year' => $year, 'type' => $type]) }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm">
                Printable Archive Summary
            </a>
            <a href="{{ route('records.reports') }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm">
                Monthly Reports &amp; Print
            </a>
            @if($canEncode)
                <a href="{{ route('records.create') }}" class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                    + Encode New Record
                </a>
            @endif
        </div>
    </div>

    <!-- Quick Type Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Document type quick filter">
        <a href="{{ route('records.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-semibold border transition {{ $type === '' ? 'bg-forest-800 text-white border-forest-800' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
            All Types
        </a>
        @foreach($documentTypes as $docType)
            <a href="{{ route('records.index', ['type' => $docType]) }}" class="rounded-full px-3.5 py-1.5 text-xs font-semibold border transition {{ $type === $docType ? 'bg-forest-800 text-white border-forest-800' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                {{ $docType }}s
            </a>
        @endforeach
    </div>

    <!-- Search & Multi-Filter Card -->
    <div class="rounded-2xl bg-white border border-slate-200/90 p-4 shadow-sm">
        <search>
            <form action="{{ route('records.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label for="docs-search" class="visually-hidden">Search documents</label>
                    <input
                        id="docs-search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search by document number, title, author, SC code, or SHA-256 hash..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-800"
                    >
                </div>

                <div>
                    <label for="docs-type" class="visually-hidden">Document Type</label>
                    <select id="docs-type" name="type" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Document Types</option>
                        @foreach($documentTypes as $docType)
                            <option value="{{ $docType }}" @selected($type === $docType)>{{ $docType }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="docs-year" class="visually-hidden">Series Year</label>
                    <select id="docs-year" name="year" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Series Years</option>
                        @foreach($availableYears as $availYear)
                            <option value="{{ $availYear }}" @selected($year === $availYear)>Series {{ $availYear }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="docs-sc-code" class="visually-hidden">Standing Committee SC Code</label>
                    <select id="docs-sc-code" name="sc_code" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 max-w-[210px]">
                        <option value="">All SC Codes</option>
                        @foreach($scCodes as $code => $label)
                            <option value="{{ $code }}" @selected($scCode === $code)>{{ $code }} ({{ $label }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="docs-status" class="visually-hidden">Legislative Status</label>
                    <select id="docs-status" name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="rounded-lg bg-forest-800 hover:bg-forest-700 text-white text-xs font-semibold px-4 py-2 transition">
                    Apply Filters
                </button>

                @if($search !== '' || $type !== '' || $year !== '' || $scCode !== '' || $status !== '')
                    <a href="{{ route('records.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline">
                        Reset
                    </a>
                @endif
            </form>
        </search>
    </div>

    <!-- All Records Table -->
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h2 id="all-records-heading" class="text-sm font-bold text-slate-900">
                Showing {{ $records->count() }} {{ \Illuminate\Support\Str::plural('Record', $records->count()) }}
            </h2>
            <span class="text-xs text-slate-500">SQLite Local Archive</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="all-records-heading" class="table-wrapper">
            <table class="compact-responsive-table w-full text-left border-collapse text-xs">
                <caption class="visually-hidden">All legislative records in the Sangguniang Bayan SQLite registry</caption>
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="py-3 px-3 whitespace-nowrap w-36">Document</th>
                        <th scope="col" class="py-3 px-3">Title &amp; Author</th>
                        <th scope="col" class="py-3 px-3 w-40">Committee</th>
                        <th scope="col" class="py-3 px-3 whitespace-nowrap w-32">Status</th>
                        <th scope="col" class="py-3 px-3 text-right whitespace-nowrap w-44">Actions</th>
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
                        <tr class="hover:bg-slate-50/90 transition align-top">
                            <td data-label="Document" class="py-3 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $record->shortCode() }}</div>
                                <div class="text-[11px] text-slate-500">Series {{ $record->series_year }}</div>
                                <span class="mt-1 inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] font-semibold {{ $typeBadge }}">
                                    {{ $record->document_type }}
                                </span>
                            </td>
                            <td data-label="Title & Author" class="py-3 px-3 min-w-0">
                                <div class="font-semibold text-slate-900 leading-snug">{{ $record->title }}</div>
                                @if($record->author)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Sponsor/Author: {{ $record->author }}</div>
                                @endif
                                @if($record->remarks)
                                    <div class="text-[11px] text-slate-400 mt-0.5 italic line-clamp-1" title="{{ $record->remarks }}">{{ $record->remarks }}</div>
                                @endif
                            </td>
                            <td data-label="Committee" class="py-3 px-3">
                                @if($record->sc_code)
                                    <span class="inline-block font-mono font-semibold text-sky-800 bg-sky-50 border border-sky-200 rounded px-1.5 py-0.5 text-[11px]">{{ $record->sc_code }}</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5 leading-tight">{{ $scCodes[$record->sc_code] ?? '' }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td data-label="Status" class="py-3 px-3 whitespace-nowrap">
                                @include('records.partials.status-badge', ['status' => $record->status])
                            </td>
                            <td data-label="Actions" class="actions-cell py-3 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-x-2.5 gap-y-1.5">
                                    @if($record->fileUrl())
                                        <a href="{{ $record->fileUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold">
                                            @include('records.partials.action-icon', ['icon' => 'file'])
                                            <span>Download/PDF</span>
                                        </a>
                                    @endif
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
                                    @if($canDelete)
                                        <button
                                            type="button"
                                            data-delete-url="{{ route('records.destroy', $record) }}"
                                            data-delete-label="{{ $record->fullCode() }}"
                                            class="inline-flex items-center gap-1 text-rose-600 hover:text-rose-800 font-semibold"
                                        >
                                            @include('records.partials.action-icon', ['icon' => 'delete'])
                                            <span>Delete</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-4 text-center text-slate-400">
                                No legislative records found. Click <strong>+ Encode New Record</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
