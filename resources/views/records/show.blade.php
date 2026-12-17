@extends('layouts.app')

@section('title', $record->fullCode())

@php
    $isDuplicateOrHeld = $record->status === 'Held for Erratum' || $duplicates['has_duplicate'];
    $conflictRecord = $duplicates['hash_match'] ?? $duplicates['number_match'] ?? null;
@endphp

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 no-print">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-forest-800">Dashboard</a>
                <span aria-hidden="true">/</span>
                @if($isDuplicateOrHeld && ($isAdmin || $isSecretariat))
                    <a href="{{ route('records.duplicates') }}" class="hover:text-forest-800">Duplicate Review</a>
                @else
                    <a href="{{ route('records.index') }}" class="hover:text-forest-800">Documents &amp; Archive</a>
                @endif
                <span aria-hidden="true">/</span>
                <span class="text-slate-700 font-semibold">{{ $record->shortCode() }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $record->fullCode() }}</h1>
                @if($isDuplicateOrHeld)
                    <span class="rounded-full border border-rose-300 bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">
                        Flagged Duplicate / Erratum Inspection
                    </span>
                @endif
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                @if($isDuplicateOrHeld)
                    You are inspecting a flagged duplicate/erratum record. Review its details and scan below, or click <strong>Resolve / Compare in Split-Screen</strong> to compare both files and fix the conflict.
                @else
                    Record Details &amp; Scanned File Inspection &mdash; review metadata, print, or download the attached PDF or image.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($isDuplicateOrHeld && ($isAdmin || $isSecretariat))
                <a href="{{ route('records.duplicates') }}" class="rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3.5 py-2 text-xs font-semibold text-amber-950">
                    &larr; Back to Duplicate Review
                </a>
            @endif
            @if($isCouncil)
                <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700">
                    &larr; Back to Dashboard
                </a>
            @else
                <a href="{{ route('records.index') }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700">
                    &larr; Back to Documents
                </a>
            @endif
            @if($record->fileUrl())
                <a href="{{ $record->fileUrl() }}" download="{{ $record->fileName() }}" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 px-3.5 py-2 text-xs font-semibold text-emerald-900">
                    @include('records.partials.action-icon', ['icon' => 'file'])
                    <span>Download File</span>
                </a>
            @endif
            @if($canPrintReports)
                <button
                    type="button"
                    onclick="printUploadedFile()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-forest-800 hover:bg-forest-900 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Print</span>
                </button>
            @endif
            @if($canVerify || $canResolveErratum)
                <a href="{{ route('records.edit', $isDuplicateOrHeld ? ['record' => $record, 'from' => 'duplicates'] : $record) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white shadow-sm">
                    @include('records.partials.action-icon', ['icon' => 'edit'])
                    <span>{{ $isDuplicateOrHeld ? 'Resolve / Compare in Split-Screen' : 'Split-Screen Verify / Edit' }}</span>
                </a>
            @endif
            @if($canDelete)
                <button
                    type="button"
                    data-delete-url="{{ route('records.destroy', $record) }}"
                    data-delete-label="{{ $record->fullCode() }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 px-3.5 py-2 text-xs font-semibold text-rose-700"
                >
                    @include('records.partials.action-icon', ['icon' => 'delete'])
                    <span>Delete</span>
                </button>
            @endif
        </div>
    </div>

    @if($duplicates['has_duplicate'])
        <div class="no-print rounded-2xl border-2 border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-3" role="alert">
            <div class="space-y-1">
                <div class="font-bold text-sm">Duplicate / Conflict Notice</div>
                <div>
                    @if($duplicates['hash_match'])
                        Matches SHA-256 hash of <a href="{{ route('records.show', $duplicates['hash_match']) }}" class="underline font-bold">{{ $duplicates['hash_match']->fullCode() }}</a> ({{ $duplicates['hash_match']->status }}).
                    @endif
                    @if($duplicates['number_match'])
                        Shares Document Number &amp; Series with <a href="{{ route('records.show', $duplicates['number_match']) }}" class="underline font-bold">{{ $duplicates['number_match']->fullCode() }}</a> ({{ $duplicates['number_match']->status }}).
                    @endif
                </div>
            </div>
            @if($canVerify || $canResolveErratum)
                <a href="{{ route('records.edit', $isDuplicateOrHeld ? ['record' => $record, 'from' => 'duplicates'] : $record) }}" class="rounded-lg bg-forest-800 hover:bg-forest-900 text-white px-3.5 py-2 text-xs font-semibold shadow-sm shrink-0">
                    Compare Both Files &amp; Resolve &rarr;
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Document Metadata -->
        <div class="lg:col-span-5 space-y-5 no-print">
            <section class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $record->document_type }}</span>
                    @include('records.partials.status-badge', ['status' => $record->status])
                </div>

                <h2 class="text-base font-bold text-slate-900 leading-snug">{{ $record->title }}</h2>

                <dl class="divide-y divide-slate-100 text-xs">
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Document Reference</dt>
                        <dd class="font-bold text-slate-900">{{ $record->fullCode() }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Author / Sponsor</dt>
                        <dd class="font-semibold text-slate-800 text-right">{{ $record->author ?: 'Not specified' }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Committee SC Code</dt>
                        <dd class="font-mono font-semibold text-sky-800 text-right">{{ $record->scCodeLabel() ?? '—' }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Encoded / Updated</dt>
                        <dd class="text-slate-700 text-right">{{ $record->updated_at?->format('M d, Y h:i A') }}</dd>
                    </div>
                    <div class="py-2.5 space-y-1">
                        <dt class="text-slate-500 font-medium">SHA-256 Digest</dt>
                        <dd class="font-mono text-[11px] bg-slate-50 border border-slate-200 rounded p-2 text-slate-700 break-all">
                            {{ $record->file_hash ?: 'No scanned file attached yet' }}
                        </dd>
                    </div>
                    @if($record->remarks)
                        <div class="py-2.5 space-y-1">
                            <dt class="text-slate-500 font-medium">Remarks</dt>
                            <dd class="text-slate-700">{{ $record->remarks }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        <!-- Attached Document Viewer -->
        <section id="print-attachment-section" class="lg:col-span-7 rounded-2xl bg-white border border-slate-200/90 p-5 shadow-sm space-y-3">
            <div class="no-print flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Scanned Document Attachment</h2>
                    <p class="text-xs text-slate-500">{{ $record->fileName() ?? 'No file attached' }} &bull; {{ $record->fileSizeLabel() }}</p>
                </div>
                <div class="no-print flex flex-wrap items-center gap-2">
                    @if($record->fileUrl())
                        <a href="{{ $record->fileUrl() }}" download="{{ $record->fileName() }}" class="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-900">
                            @include('records.partials.action-icon', ['icon' => 'file'])
                            <span>Download</span>
                        </a>
                        <a href="{{ $record->fileUrl() }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                            Open in New Tab &nearr;
                        </a>
                    @endif
                    @if($canPrintReports)
                        <button type="button" onclick="printUploadedFile()" class="inline-flex items-center gap-1 rounded-lg bg-forest-800 hover:bg-forest-900 px-3 py-1.5 text-xs font-semibold text-white">
                            <span>Print</span>
                        </button>
                    @endif
                </div>
            </div>

            @if($record->fileUrl())
                @if($record->isImage())
                    <img id="print-attachment-image" src="{{ $record->fileUrl() }}" alt="Scanned document for {{ $record->fullCode() }}" class="w-full max-h-[600px] object-contain rounded-xl border border-slate-200 bg-slate-50">
                @else
                    <iframe id="pdfAttachmentFrame" title="PDF viewer for {{ $record->fullCode() }}" src="{{ $record->fileUrl() }}" class="w-full h-[600px] rounded-xl border border-slate-200 bg-slate-50"></iframe>
                @endif
            @else
                <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 p-12 text-center text-xs text-slate-500">
                    No scanned PDF or image is attached to this record yet.
                    @if($canVerify || $canResolveErratum)
                        <div class="mt-3">
                            <a href="{{ route('records.edit', $record) }}" class="inline-flex rounded-lg bg-forest-700 text-white px-4 py-2 font-semibold">Attach Document in Split-Screen Verify</a>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

@push('styles')
<style>
    @media print {
        @page {
            margin: 0.2in;
        }
        html, body {
            height: auto !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
            background: #ffffff !important;
        }
        body > div,
        main,
        #main-content {
            display: block !important;
            min-height: 0 !important;
            height: auto !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        #print-attachment-section {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            background: transparent !important;
        }
        #print-attachment-image {
            display: block !important;
            margin: 0 auto !important;
            max-width: 100% !important;
            max-height: 96vh !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    function printUploadedFile() {
        const pdfFrame = document.getElementById('pdfAttachmentFrame');
        if (pdfFrame && pdfFrame.contentWindow) {
            try {
                pdfFrame.contentWindow.focus();
                pdfFrame.contentWindow.print();
                return;
            } catch (e) {
                // Fall back to printing current window
            }
        }
        window.print();
    }
</script>
@endpush
