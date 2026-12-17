@php
    $isEdit = isset($record);
    $formAction = $isEdit ? route('records.update', $record) : route('records.store');

    $staged = $stagedUpload ?? null;
    $existingUrl = $staged['file_url'] ?? ($isEdit ? $record->fileUrl() : null);
    $existingName = $staged['file_name'] ?? ($isEdit ? $record->fileName() : null);
    $existingHash = $staged['file_hash'] ?? ($isEdit ? $record->file_hash : null);
    $existingIsImage = $staged['is_image'] ?? ($isEdit ? $record->isImage() : false);
    $stagedPath = $staged['file_path'] ?? '';

    $selectedType = old('document_type', $isEdit ? $record->document_type : 'Resolution');
    $selectedNumber = old('document_number', $isEdit ? $record->document_number : '');
    $selectedYear = old('series_year', $isEdit ? $record->series_year : '2026');
    $selectedTitle = old('title', $isEdit ? $record->title : '');
    $selectedAuthor = old('author', $isEdit ? $record->author : '');
    $selectedScCode = old('sc_code', $isEdit ? $record->sc_code : '');
    $selectedStatus = old('status', $isEdit ? $record->status : '1st Reading');
    $selectedRemarks = old('remarks', $isEdit ? $record->remarks : '');

    $duplicateAlert = session('duplicate_alert') ?: ($duplicateConflict ?? null);
    $isDuplicateContext = $isEdit && ($record->status === 'Held for Erratum' || ! empty($duplicateConflict));
@endphp

<div class="space-y-5">
    <!-- Top Page Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-forest-800">Dashboard</a>
                <span aria-hidden="true">/</span>
                @if($isDuplicateContext)
                    <a href="{{ route('records.duplicates') }}" class="hover:text-forest-800">Duplicate Review</a>
                @else
                    <a href="{{ route('records.index') }}" class="hover:text-forest-800">Documents &amp; Archive</a>
                @endif
                <span aria-hidden="true">/</span>
                <span class="text-slate-700 font-semibold">{{ $isEdit ? ($isDuplicateContext ? 'Resolve '.$record->shortCode() : 'Edit '.$record->shortCode()) : 'Split-Screen Verify' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                @if($isDuplicateContext)
                    Resolve Duplicate / Erratum &mdash; {{ $record->fullCode() }}
                @elseif($isEdit)
                    Edit &amp; Verify Record &mdash; {{ $record->fullCode() }}
                @else
                    Split-Screen Legislative Verification &amp; Encoding
                @endif
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">
                @if($isDuplicateContext)
                    Compare this flagged record's scan against the conflicting saved record below, then renumber, update its status, or delete it.
                @elseif($isEdit)
                    Update legislative metadata, Committee SC Code, status, or replace the scanned document attachment.
                @else
                    Import a scanned legislative image (or try the 2 example PNGs) to automatically encode, categorize, and check for SQLite duplicates.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($isDuplicateContext)
                <a href="{{ route('records.duplicates') }}" class="rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3.5 py-2 text-xs font-semibold text-amber-950 shadow-sm">
                    &larr; Back to Duplicate Review
                </a>
            @endif
            <a href="{{ route('records.index') }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm">
                &larr; All Documents
            </a>
            @if($isEdit)
                <a href="{{ route('records.show', $record) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-3.5 py-2 text-xs font-semibold text-emerald-900">
                    View Record Details
                </a>
            @endif
        </div>
    </div>

    <!-- Server-Side Real PHP Duplicate Warning Banner -->
    @if($duplicateAlert)
        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-4 shadow-sm space-y-3" role="alert">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="h-9 w-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 font-bold" aria-hidden="true">!</div>
                    <div>
                        <h2 class="text-sm font-bold text-amber-950">Duplicate Legislative Record Detected (PHP SQLite Check)</h2>
                        <ul class="mt-1.5 space-y-1.5 text-xs text-amber-900">
                            @php
                                $hm = $duplicateAlert['hash_match'] ?? null;
                                $nm = $duplicateAlert['number_match'] ?? null;
                                $sameMatch = $hm && $nm && (($hm['id'] ?? null) === ($nm['id'] ?? null));
                            @endphp
                            @if(! empty($hm))
                                <li class="flex flex-wrap items-center gap-2">
                                    <span>
                                        <strong>SHA-256 File Hash Match:</strong> Uploaded file matches existing record
                                        <strong>{{ $hm['full_code'] }}</strong>
                                        ({{ $hm['status'] }}) — {{ \Illuminate\Support\Str::limit($hm['title'], 90) }}
                                    </span>
                                    @if(! empty($hm['file_url']))
                                        <button
                                            type="button"
                                            data-view-duplicate-file
                                            data-file-url="{{ $hm['file_url'] }}"
                                            data-file-name="{{ $hm['file_name'] ?? 'Duplicate File' }}"
                                            data-is-image="{{ ! empty($hm['is_image']) ? '1' : '0' }}"
                                            data-full-code="{{ $hm['full_code'] }}"
                                            data-show-url="{{ $hm['show_url'] ?? '' }}"
                                            class="inline-flex items-center gap-1 rounded-md border border-amber-400 bg-white hover:bg-amber-100 text-amber-950 px-2 py-0.5 text-[11px] font-semibold transition"
                                        >
                                            View Duplicate {{ ! empty($hm['is_image']) ? 'Image' : 'PDF' }}
                                        </button>
                                    @endif
                                    @if(! empty($hm['show_url']))
                                        <a href="{{ $hm['show_url'] }}" target="_blank" rel="noopener" class="underline font-semibold text-amber-950 hover:text-forest-800 text-[11px]">
                                            View Existing Record &nearr;
                                        </a>
                                    @endif
                                </li>
                            @endif
                            @if(! empty($nm))
                                <li class="flex flex-wrap items-center gap-2">
                                    <span>
                                        <strong>Exact Document Number Match:</strong> A record for
                                        <strong>{{ $nm['full_code'] }}</strong>
                                        ({{ $nm['status'] }}) already exists in SQLite.
                                    </span>
                                    @if(! $sameMatch)
                                        @if(! empty($nm['file_url']))
                                            <button
                                                type="button"
                                                data-view-duplicate-file
                                                data-file-url="{{ $nm['file_url'] }}"
                                                data-file-name="{{ $nm['file_name'] ?? 'Duplicate File' }}"
                                                data-is-image="{{ ! empty($nm['is_image']) ? '1' : '0' }}"
                                                data-full-code="{{ $nm['full_code'] }}"
                                                data-show-url="{{ $nm['show_url'] ?? '' }}"
                                                class="inline-flex items-center gap-1 rounded-md border border-amber-400 bg-white hover:bg-amber-100 text-amber-950 px-2 py-0.5 text-[11px] font-semibold transition"
                                            >
                                                View Duplicate {{ ! empty($nm['is_image']) ? 'Image' : 'PDF' }}
                                            </button>
                                        @endif
                                        @if(! empty($nm['show_url']))
                                            <a href="{{ $nm['show_url'] }}" target="_blank" rel="noopener" class="underline font-semibold text-amber-950 hover:text-forest-800 text-[11px]">
                                                View Existing Record &nearr;
                                            </a>
                                        @endif
                                    @endif
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        data-duplicate-submit="hold"
                        class="rounded-lg border border-rose-300 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold px-3.5 py-2 shadow-sm transition"
                    >
                        Hold (Erratum)
                    </button>
                    <button
                        type="button"
                        data-duplicate-submit="force"
                        class="rounded-lg bg-forest-800 hover:bg-forest-900 text-white text-xs font-semibold px-3.5 py-2 shadow-sm transition"
                    >
                        Save Anyway
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($isEdit && ! empty($duplicateAlert))
        @php
            $conflictMatch = $duplicateAlert['hash_match'] ?? $duplicateAlert['number_match'] ?? null;
        @endphp
        @if($conflictMatch)
            <!-- Embedded Side-by-Side Duplicate Comparison Viewer on Edit Page -->
            <section aria-labelledby="edit-dup-viewer-heading" class="rounded-2xl border border-amber-300 bg-white p-4 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 id="edit-dup-viewer-heading" class="text-sm font-bold text-slate-900">Side-by-Side Duplicate File Comparison</h2>
                        <p class="text-xs text-slate-500">Comparing this record (left) against conflicting record <strong>{{ $conflictMatch['full_code'] }}</strong> ({{ $conflictMatch['status'] }}) (right).</p>
                    </div>
                    @if(! empty($conflictMatch['file_url']))
                        <button
                            type="button"
                            data-view-duplicate-file
                            data-file-url="{{ $conflictMatch['file_url'] }}"
                            data-file-name="{{ $conflictMatch['file_name'] ?? 'Duplicate File' }}"
                            data-is-image="{{ ! empty($conflictMatch['is_image']) ? '1' : '0' }}"
                            data-full-code="{{ $conflictMatch['full_code'] }}"
                            data-show-url="{{ $conflictMatch['show_url'] ?? '' }}"
                            class="rounded-lg bg-forest-700 hover:bg-forest-800 text-white px-3.5 py-2 text-xs font-semibold shadow-sm transition"
                        >
                            Open Full Zoom &amp; Drag Viewer
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Left: Record Currently Being Edited -->
                    <div class="rounded-xl border border-emerald-200 bg-slate-50 p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="rounded-full bg-emerald-100 text-emerald-900 px-2.5 py-0.5 font-bold">This Record ({{ $record->status }})</span>
                            <span class="text-slate-500 truncate">{{ $existingName ?: 'No file attached' }}</span>
                        </div>
                        <div class="h-[360px] rounded-lg border border-slate-200 bg-white flex items-center justify-center p-2 overflow-hidden">
                            @if($existingUrl)
                                @if($existingIsImage)
                                    <img src="{{ $existingUrl }}" alt="Current record scan" class="max-h-full w-auto object-contain">
                                @else
                                    <iframe title="Current record PDF" src="{{ $existingUrl }}" class="w-full h-full"></iframe>
                                @endif
                            @else
                                <p class="text-xs text-slate-400 text-center px-4">No scanned file attached to this record.</p>
                            @endif
                        </div>
                    </div>

                    <!-- Right: Conflicting Existing Record -->
                    <div class="rounded-xl border border-amber-300 bg-slate-50 p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="rounded-full bg-amber-100 text-amber-900 px-2.5 py-0.5 font-bold">Conflicting Record &mdash; {{ $conflictMatch['full_code'] }} ({{ $conflictMatch['status'] }})</span>
                            <span class="text-slate-500 truncate">{{ $conflictMatch['file_name'] ?? 'No file attached' }}</span>
                        </div>
                        <div class="h-[360px] rounded-lg border border-slate-200 bg-white flex items-center justify-center p-2 overflow-hidden">
                            @if(! empty($conflictMatch['file_url']))
                                @if(! empty($conflictMatch['is_image']))
                                    <img src="{{ $conflictMatch['file_url'] }}" alt="Conflicting duplicate scan" class="max-h-full w-auto object-contain">
                                @else
                                    <iframe title="Conflicting duplicate PDF" src="{{ $conflictMatch['file_url'] }}" class="w-full h-full"></iframe>
                                @endif
                            @else
                                <p class="text-xs text-slate-400 text-center px-4">No scanned file attached to the conflicting record.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif
    @endif

    <!-- Validation Summary Errors -->
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900" role="alert">
            <p class="font-bold mb-1">Please fix the following metadata fields before saving:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Split-Screen 2-Pane Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT PANE: Document Scan Preview + SHA-256 Digest -->
        <section aria-labelledby="left-pane-heading" class="lg:col-span-6 rounded-2xl bg-white border border-slate-200/90 p-5 shadow-sm flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="left-pane-heading" class="text-sm font-bold text-slate-900">Document Preview (Left Split-Screen)</h2>
                    <p id="previewFileLabel" class="text-xs text-slate-500 mt-0.5">
                        {{ $existingName ? 'Loaded: '.$existingName : 'Import or drop an example PNG/PDF to auto-encode & check duplicates' }}
                    </p>
                </div>
                <span id="previewBadge" class="rounded-full bg-slate-100 text-slate-700 px-2.5 py-1 text-[11px] font-semibold">
                    {{ $existingUrl ? 'File Attached' : 'Awaiting Document' }}
                </span>
            </div>

            <!-- SHA-256 Digest Strip -->
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-slate-600">SHA-256 File Digest:</span>
                <code id="hashReadout" class="text-[11px] font-mono text-forest-800 break-all">
                    {{ $existingHash ?: 'No file hashed yet (computed automatically on upload)' }}
                </code>
            </div>

            <!-- Preview Container -->
            <div id="previewContainer" class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/90 min-h-[520px] flex items-center justify-center p-4 overflow-hidden">

                <!-- Empty Placeholder -->
                <div id="placeholderText" class="text-center max-w-sm space-y-2 {{ $existingUrl ? 'hidden' : '' }}">
                    <div class="mx-auto h-12 w-12 rounded-full bg-white border border-slate-200 text-slate-400 flex items-center justify-center shadow-sm" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-700">No document loaded yet</p>
                    <p class="text-xs text-slate-500">
                        Select or drop a scanned PNG/JPG/PDF here, or use one of the <strong>2 Example Images</strong> above to watch automatic encoding, categorization, and duplicate checking.
                    </p>
                </div>

                <!-- Real PDF Preview Iframe -->
                <iframe
                    id="fileFrame"
                    title="Scanned Legislative PDF Preview"
                    src="{{ ($existingUrl && ! $existingIsImage) ? $existingUrl : '' }}"
                    class="w-full h-[520px] rounded-lg border border-slate-200 bg-white {{ ($existingUrl && ! $existingIsImage) ? '' : 'hidden' }}"
                ></iframe>

                <!-- Real Image Preview -->
                <img
                    id="imagePreview"
                    src="{{ ($existingUrl && $existingIsImage) ? $existingUrl : '' }}"
                    alt="Uploaded scanned legislative document preview"
                    class="max-h-[520px] w-auto object-contain rounded-lg border border-slate-200 shadow-sm {{ ($existingUrl && $existingIsImage) ? '' : 'hidden' }}"
                >

                <!-- Realistic Simulated Scanned Sangguniang Bayan Document Sheet -->
                <article id="mockScanPaper" class="hidden w-full max-w-md bg-white border border-slate-300 shadow-md rounded-sm p-6 font-serif text-xs text-slate-800 space-y-4 relative">
                    <div class="flex items-center justify-between border-b-2 border-forest-900 pb-3">
                        <div class="h-10 w-10 rounded-full border-2 border-forest-800 bg-emerald-50 flex items-center justify-center text-[9px] font-sans font-bold text-forest-900 shrink-0">
                            SULOP
                        </div>
                        <div class="text-center leading-tight flex-1 px-2">
                            <p class="uppercase text-[10px] tracking-widest text-slate-600">Republic of the Philippines</p>
                            <p class="text-[11px] font-semibold">Province of Davao del Sur &bull; Municipality of Sulop</p>
                            <p class="font-bold text-xs uppercase text-forest-900 mt-0.5">Office of the Sangguniang Bayan</p>
                        </div>
                        <span class="rounded bg-emerald-100 border border-emerald-300 px-1.5 py-0.5 font-sans text-[9px] font-bold text-emerald-800">
                            OCR 96%
                        </span>
                    </div>

                    <div class="text-center">
                        <p id="mockHeader" class="font-bold text-sm uppercase tracking-wide text-slate-900 bg-amber-100/70 inline-block px-2 py-0.5 rounded"></p>
                    </div>

                    <div class="space-y-2">
                        <p class="font-sans text-[10px] font-bold uppercase tracking-wider text-emerald-800">Extracted Measure Title:</p>
                        <p id="mockBody" class="leading-relaxed text-justify bg-emerald-50/70 border-l-2 border-emerald-600 pl-2.5 py-1.5"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 font-sans text-[11px] bg-slate-50 border border-slate-200 rounded p-2.5">
                        <div>
                            <span class="text-slate-500 block text-[10px]">Sponsor / Author</span>
                            <strong id="mockAuthor" class="text-slate-900"></strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px]">Committee SC Code</span>
                            <strong id="mockScCode" class="font-mono text-sky-800"></strong>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between font-sans text-[10px] text-slate-500">
                        <span id="mockFooter"></span>
                        <span class="rounded border border-emerald-400 px-1.5 py-0.5 font-bold text-emerald-800">SEAL VERIFIED</span>
                    </div>
                </article>
            </div>
        </section>

        <!-- RIGHT PANE: Metadata Encoding Form -->
        <section aria-labelledby="right-pane-heading" class="lg:col-span-6 rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 id="right-pane-heading" class="text-sm font-bold text-slate-900">Record Metadata Form (Right Split-Screen)</h2>
                    <p class="text-xs text-slate-500">Verify OCR fields against the document scan before saving to SQLite.</p>
                </div>
                <span id="aiBadge" class="hidden rounded-full bg-emerald-100 border border-emerald-200 text-emerald-800 px-3 py-1 text-[11px] font-bold">
                    AI/OCR Fields Populated
                </span>
            </div>

            <!-- Live AJAX Duplicate Detection Status Box -->
            <div id="liveDuplicateBox" class="hidden rounded-xl border p-3 text-xs space-y-1.5" aria-live="polite"></div>

            <form id="record-verify-form" action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <input type="hidden" name="staged_file_path" id="staged_file_path" value="{{ $stagedPath !== '' ? $stagedPath : old('staged_file_path', '') }}">
                <input type="hidden" name="duplicate_action" id="duplicate_action" value="">
                <input type="hidden" name="from" value="{{ request()->query('from', old('from', '')) }}">
                <input type="hidden" id="client_file_hash" value="{{ $existingHash ?? '' }}">

                <div>
                    <label for="document_file" class="block text-xs font-semibold text-slate-700 mb-1">
                        Attach Scanned Document (PDF, JPG, PNG — max 50 MB)
                    </label>
                    <input
                        id="document_file"
                        type="file"
                        name="document_file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-forest-800 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-forest-700"
                    >
                    @if($existingName)
                        <p class="text-[11px] text-emerald-700 mt-1">Current file ready: <strong>{{ $existingName }}</strong> (leave empty to keep this file)</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="document_type" class="block text-xs font-semibold text-slate-700 mb-1">
                            Document Type <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <select id="document_type" name="document_type" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                            @foreach($documentTypes as $docType)
                                <option value="{{ $docType }}" @selected($selectedType === $docType)>{{ $docType }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="document_number" class="block text-xs font-semibold text-slate-700 mb-1">
                            Document No. <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="document_number"
                            type="text"
                            name="document_number"
                            value="{{ $selectedNumber }}"
                            placeholder="e.g. 045"
                            required
                            maxlength="50"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            data-error="err-doc-number"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                        >
                        <p id="err-doc-number" class="hidden text-[11px] text-rose-600 mt-1">Document number is required.</p>
                    </div>

                    <div>
                        <label for="series_year" class="block text-xs font-semibold text-slate-700 mb-1">
                            Series Year <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="series_year"
                            type="text"
                            name="series_year"
                            value="{{ $selectedYear }}"
                            required
                            pattern="\d{4}"
                            maxlength="4"
                            inputmode="numeric"
                            data-error="err-series-year"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                        >
                        <p id="err-series-year" class="hidden text-[11px] text-rose-600 mt-1">Enter a 4-digit year (e.g. 2026).</p>
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-xs font-semibold text-slate-700 mb-1">
                        Title / Subject Matter <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="title"
                        name="title"
                        rows="3"
                        required
                        placeholder="Enter full legislative title..."
                        data-error="err-title"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                    >{{ $selectedTitle }}</textarea>
                    <p id="err-title" class="hidden text-[11px] text-rose-600 mt-1">Full legislative title is required.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="author" class="block text-xs font-semibold text-slate-700 mb-1">Author / Sponsor</label>
                        <input
                            id="author"
                            type="text"
                            name="author"
                            value="{{ $selectedAuthor }}"
                            placeholder="e.g. Hon. Elena R. Gomez"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label for="sc_code" class="block text-xs font-semibold text-slate-700 mb-1">Committee SC Code (0000005–0000022)</label>
                        <select id="sc_code" name="sc_code" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                            <option value="">-- Optional / None --</option>
                            @foreach($scCodes as $code => $committee)
                                <option value="{{ $code }}" @selected($selectedScCode === $code)>{{ $code }} — {{ $committee }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">
                            Legislative Status <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" @selected($selectedStatus === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="remarks" class="block text-xs font-semibold text-slate-700 mb-1">Verification Remarks</label>
                        <input
                            id="remarks"
                            type="text"
                            name="remarks"
                            value="{{ $selectedRemarks }}"
                            placeholder="Notes, erratum details, or OCR comments..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                        >
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('records.index') }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700">
                        Cancel
                    </a>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($canWrite)
                            <button
                                type="button"
                                data-duplicate-submit="hold"
                                class="rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-800 text-xs font-semibold px-4 py-2 transition"
                            >
                                Hold (Erratum)
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-forest-700 hover:bg-forest-800 text-white text-xs font-semibold px-5 py-2.5 shadow-sm transition"
                            >
                                {{ $isEdit ? 'Update Verified Record' : 'Save Verified Record' }}
                            </button>
                        @else
                            <span class="text-xs font-semibold text-amber-700">Read-Only Role Active</span>
                        @endif
                    </div>
                </div>
            </form>
        </section>
    </div>

    <!-- Side-by-Side Duplicate Comparison Modal -->
    <div
        id="duplicatePreviewModal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/75 backdrop-blur-xs p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="dupModalTitle"
    >
        <div class="w-full max-w-6xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
                <div>
                    <h3 id="dupModalTitle" class="text-sm font-bold text-slate-900">Side-by-Side Duplicate Comparison</h3>
                    <p id="dupModalSubtitle" class="text-xs text-slate-500">Compare the incoming upload (left) against the existing saved record (right).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        id="dupModalRecordLink"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        title="Open the existing saved record details page in a new tab"
                        class="hidden rounded-lg border border-slate-300 bg-white hover:bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700"
                    >
                        View Existing Record Details &nearr;
                    </a>
                    <a
                        id="dupModalNewTabLink"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        title="Open the existing record's stored image or PDF file in a new tab"
                        class="rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-900"
                    >
                        Open Existing File in New Tab &nearr;
                    </a>
                    <button
                        type="button"
                        id="dupModalCloseBtn"
                        class="rounded-lg bg-slate-800 hover:bg-slate-900 text-white px-3 py-1.5 text-xs font-semibold"
                    >
                        Close
                    </button>
                </div>
            </div>

            <div class="p-4 bg-slate-100 flex-1 overflow-auto grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Left Pane: Incoming / Uploaded File -->
                <div class="rounded-xl bg-white border border-emerald-200 p-3 flex flex-col gap-2.5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 text-emerald-900 px-2.5 py-0.5 text-[11px] font-bold shrink-0">
                                Incoming Upload (Current)
                            </span>
                            <span id="dupModalIncomingName" class="text-[11px] text-slate-500 truncate max-w-[160px]">—</span>
                        </div>
                        <div class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-semibold">
                            <button type="button" data-zoom-pane="incoming" data-zoom-dir="out" class="px-2 py-0.5 rounded hover:bg-white text-slate-700" title="Zoom out">&minus;</button>
                            <span id="zoomLabelIncoming" class="px-1.5 text-slate-700 tabular-nums">100%</span>
                            <button type="button" data-zoom-pane="incoming" data-zoom-dir="in" class="px-2 py-0.5 rounded hover:bg-white text-slate-700" title="Zoom in">+</button>
                            <button type="button" data-zoom-pane="incoming" data-zoom-dir="reset" class="px-2 py-0.5 rounded hover:bg-white text-slate-600 border-l border-slate-200" title="Reset zoom">Reset</button>
                        </div>
                    </div>
                    <div id="dupModalIncomingViewport" class="h-[60vh] shrink-0 rounded-lg border border-slate-200 bg-slate-50 overflow-auto p-2 select-none">
                        <div id="dupModalIncomingEmpty" class="hidden h-full flex items-center justify-center text-center text-xs text-slate-500 px-4">
                            No incoming file attached yet (conflict detected via Document No. &amp; Series Year).
                        </div>
                        <img id="dupModalIncomingImage" src="" alt="Incoming uploaded document preview" draggable="false" class="hidden mx-auto max-h-[58vh] w-auto object-contain rounded border border-slate-200 bg-white cursor-zoom-in">
                        <iframe id="dupModalIncomingFrame" title="Incoming uploaded PDF preview" src="" class="hidden w-full h-[58vh] rounded border border-slate-200 bg-white"></iframe>
                    </div>
                </div>

                <!-- Right Pane: Existing Saved Duplicate -->
                <div class="rounded-xl bg-white border border-amber-300 p-3 flex flex-col gap-2.5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span id="dupModalExistingBadge" class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 text-amber-900 px-2.5 py-0.5 text-[11px] font-bold shrink-0">
                                Existing Saved Duplicate
                            </span>
                            <span id="dupModalExistingName" class="text-[11px] text-slate-500 truncate max-w-[160px]">—</span>
                        </div>
                        <div class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-semibold">
                            <button type="button" data-zoom-pane="existing" data-zoom-dir="out" class="px-2 py-0.5 rounded hover:bg-white text-slate-700" title="Zoom out">&minus;</button>
                            <span id="zoomLabelExisting" class="px-1.5 text-slate-700 tabular-nums">100%</span>
                            <button type="button" data-zoom-pane="existing" data-zoom-dir="in" class="px-2 py-0.5 rounded hover:bg-white text-slate-700" title="Zoom in">+</button>
                            <button type="button" data-zoom-pane="existing" data-zoom-dir="reset" class="px-2 py-0.5 rounded hover:bg-white text-slate-600 border-l border-slate-200" title="Reset zoom">Reset</button>
                        </div>
                    </div>
                    <div id="dupModalExistingViewport" class="h-[60vh] shrink-0 rounded-lg border border-slate-200 bg-slate-50 overflow-auto p-2 select-none">
                        <img id="dupModalImage" src="" alt="Existing duplicate document image" draggable="false" class="hidden mx-auto max-h-[58vh] w-auto object-contain rounded border border-slate-200 bg-white cursor-zoom-in">
                        <iframe id="dupModalFrame" title="Existing duplicate PDF preview" src="" class="hidden w-full h-[58vh] rounded border border-slate-200 bg-white"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const sampleCatalog = {
        resolution: {
            url: @json(asset('samples/Resolution_045_2026_Sample.png')),
            filename: 'Resolution_045_2026_Sample.png',
            sha256: '3bb94da3310c1b2ff610c3f46dde75f893336c0a35ecaba82f6842d75289e5af',
            document_type: 'Resolution',
            document_number: '045',
            series_year: '2026',
            title: 'A RESOLUTION AUTHORIZING THE PROCUREMENT OF EMERGENCY MEDICAL SUPPLIES AND DIAGNOSTIC KITS FOR THE MUNICIPAL HEALTH OFFICE OF SULOP',
            author: 'Hon. Elena R. Gomez',
            sc_code: '0000012',
            status: '2nd Reading',
            remarks: 'Auto-encoded & categorized from imported Resolution sample image (SC 0000012).'
        },
        ordinance: {
            url: @json(asset('samples/Ordinance_016_2026_Sample.png')),
            filename: 'Ordinance_016_2026_Sample.png',
            sha256: '10158aafa22a6e001624531459df257ff6334dff596bf5a514ecb10e7406c42f',
            document_type: 'Ordinance',
            document_number: '016',
            series_year: '2026',
            title: 'AN ORDINANCE MANDATING SEGREGATION AT SOURCE AND REGULATING SINGLE-USE PLASTICS IN THE PUBLIC MARKET OF SULOP, DAVAO DEL SUR',
            author: 'Hon. Carlos M. Reyes',
            sc_code: '0000016',
            status: '3rd Reading',
            remarks: 'Auto-encoded & categorized from imported Ordinance sample image (SC 0000016).'
        }
    };

    const form = document.getElementById('record-verify-form');
    const fileInput = document.getElementById('document_file');
    const previewContainer = document.getElementById('previewContainer');
    const stagedPathInput = document.getElementById('staged_file_path');
    const clientHashInput = document.getElementById('client_file_hash');
    const duplicateActionInput = document.getElementById('duplicate_action');

    const placeholderText = document.getElementById('placeholderText');
    const fileFrame = document.getElementById('fileFrame');
    const imagePreview = document.getElementById('imagePreview');
    const mockPaper = document.getElementById('mockScanPaper');
    const previewFileLabel = document.getElementById('previewFileLabel');
    const previewBadge = document.getElementById('previewBadge');
    const hashReadout = document.getElementById('hashReadout');
    const aiBadge = document.getElementById('aiBadge');
    const liveDupBox = document.getElementById('liveDuplicateBox');

    const stepImportBadge = document.getElementById('stepImportBadge');
    const stepEncodeBadge = document.getElementById('stepEncodeBadge');
    const stepDupBadge = document.getElementById('stepDupBadge');

    const docTypeEl = document.getElementById('document_type');
    const docNumEl = document.getElementById('document_number');
    const yearEl = document.getElementById('series_year');
    const titleEl = document.getElementById('title');
    const authorEl = document.getElementById('author');
    const scCodeEl = document.getElementById('sc_code');
    const statusEl = document.getElementById('status');
    const remarksEl = document.getElementById('remarks');

    const ignoreId = {{ $isEdit ? (int) $record->id : 'null' }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const setStepState = (el, state, text) => {
        if (!el) return;
        const styles = {
            idle: 'rounded-full border border-slate-300 bg-white text-slate-600 px-2.5 py-1',
            done: 'rounded-full border border-green-300 bg-green-50 text-green-800 px-2.5 py-1',
            warn: 'rounded-full border border-amber-300 bg-amber-50 text-amber-900 px-2.5 py-1',
            error: 'rounded-full border border-red-300 bg-red-50 text-red-800 px-2.5 py-1',
        };
        el.className = styles[state] || styles.idle;
        if (text) el.textContent = text;
    };

    const extractPngOcrChunk = (buffer) => {
        try {
            const bytes = new Uint8Array(buffer);
            const sig = [137, 80, 78, 71, 13, 10, 26, 10];
            for (let i = 0; i < 8; i++) {
                if (bytes[i] !== sig[i]) return null;
            }
            const view = new DataView(buffer);
            const decoder = new TextDecoder('utf-8');
            let offset = 8;
            while (offset + 12 <= bytes.length) {
                const length = view.getUint32(offset);
                const type = decoder.decode(bytes.slice(offset + 4, offset + 8));
                if (type === 'tEXt' && offset + 8 + length <= bytes.length) {
                    const chunkBytes = bytes.slice(offset + 8, offset + 8 + length);
                    const nullIndex = chunkBytes.indexOf(0);
                    if (nullIndex > 0) {
                        const key = decoder.decode(chunkBytes.slice(0, nullIndex));
                        if (key === 'LegiScanOCR') {
                            return JSON.parse(decoder.decode(chunkBytes.slice(nullIndex + 1)));
                        }
                    }
                }
                if (type === 'IEND') break;
                offset += 12 + length;
            }
        } catch (err) {
            return null;
        }
        return null;
    };

    const inferFromFilename = (filename) => {
        const lower = filename.toLowerCase();
        if (lower.includes('resolution') && lower.includes('045')) return sampleCatalog.resolution;
        if (lower.includes('ordinance') && lower.includes('016')) return sampleCatalog.ordinance;

        let docType = 'Resolution';
        if (lower.includes('ord')) docType = 'Ordinance';
        else if (lower.includes('report') || lower.includes('comm')) docType = 'Committee Report';

        const yearMatch = filename.match(/\b(20\d{2})\b/);
        const numMatch = filename.match(/(?:no[._\-\s]*|_|-)(\d{2,4})\b/i) || filename.match(/\b(\d{2,4})\b/);
        const cleanTitle = filename
            .replace(/\.[^.]+$/, '')
            .replace(/[_-]+/g, ' ')
            .trim()
            .toUpperCase();

        const scRules = [
            { keywords: ['health', 'medical', 'sanitation', 'clinic'], code: '0000012' },
            { keywords: ['environment', 'plastic', 'waste', 'solid', 'market'], code: '0000016' },
            { keywords: ['budget', 'finance', 'appropriation', 'fund'], code: '0000007' },
            { keywords: ['agri', 'farm', 'irrigation', 'fish'], code: '0000014' },
            { keywords: ['disaster', 'drrm', 'safety', 'peace'], code: '0000009' },
            { keywords: ['infra', 'road', 'bridge', 'solar'], code: '0000015' },
            { keywords: ['edu', 'school', 'sport', 'culture'], code: '0000010' },
        ];
        let scCode = '';
        for (const rule of scRules) {
            if (rule.keywords.some((kw) => lower.includes(kw))) {
                scCode = rule.code;
                break;
            }
        }

        return {
            document_type: docType,
            document_number: numMatch ? numMatch[1] : '',
            series_year: yearMatch ? yearMatch[1] : '2026',
            title: cleanTitle ? `SCANNED ${docType.toUpperCase()} — ${cleanTitle}` : '',
            author: '',
            sc_code: scCode,
            status: '1st Reading',
            remarks: `Auto-categorized from imported file (${filename}).`
        };
    };

    const applyAutoEncoding = (meta, sourceLabel) => {
        if (!meta) return false;
        if (docTypeEl && meta.document_type) docTypeEl.value = meta.document_type;
        if (docNumEl && meta.document_number !== undefined) docNumEl.value = meta.document_number;
        if (yearEl && meta.series_year) yearEl.value = meta.series_year;
        if (titleEl && meta.title) titleEl.value = meta.title;
        if (authorEl && meta.author !== undefined) authorEl.value = meta.author;
        if (scCodeEl && meta.sc_code !== undefined) scCodeEl.value = meta.sc_code;
        if (statusEl && meta.status) statusEl.value = meta.status;
        if (remarksEl && meta.remarks) remarksEl.value = meta.remarks;

        if (aiBadge) {
            aiBadge.textContent = sourceLabel || 'Auto-Encoded & Categorized';
            aiBadge.classList.remove('hidden');
        }
        setStepState(stepEncodeBadge, 'done', `2. Auto-Encoded (${meta.document_type} No. ${meta.document_number || '?'}) ✓`);
        return true;
    };

    const checkDuplicatesLive = async () => {
        if (!liveDupBox) return;
        const payload = {
            file_hash: clientHashInput?.value || '',
            document_type: docTypeEl?.value || '',
            document_number: docNumEl?.value.trim() || '',
            series_year: yearEl?.value.trim() || '',
            ignore_id: ignoreId
        };

        if (!payload.file_hash && !payload.document_number) {
            liveDupBox.classList.add('hidden');
            setStepState(stepDupBadge, 'idle', '3. Check Duplicate');
            return;
        }

        try {
            const response = await fetch('{{ route('records.check-duplicate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) return;
            const data = await response.json();

            if (data.has_duplicate) {
                const sameMatch = data.hash_match && data.number_match && data.hash_match.id === data.number_match.id;
                const buildMatchRow = (label, match, showActions = true) => {
                    const fileBtn = showActions && match.file_url
                        ? `<button type="button" data-view-duplicate-file data-file-url="${match.file_url}" data-file-name="${match.file_name || 'Duplicate File'}" data-is-image="${match.is_image ? '1' : '0'}" data-full-code="${match.full_code}" data-show-url="${match.show_url || ''}" class="ml-1.5 inline-flex items-center rounded border border-amber-400 bg-white hover:bg-amber-100 text-amber-950 px-2 py-0.5 text-[11px] font-semibold transition">View Duplicate ${match.is_image ? 'Image' : 'PDF'}</button>`
                        : '';
                    const viewLink = showActions && match.show_url
                        ? `<a href="${match.show_url}" target="_blank" rel="noopener" class="ml-1.5 underline font-semibold text-amber-950 hover:text-forest-800">View Existing Record &nearr;</a>`
                        : '';
                    return `<div class="flex flex-wrap items-center gap-1"><strong>${label}:</strong> <a href="${match.edit_url}" class="underline font-bold">${match.full_code}</a> (${match.status}) ${fileBtn} ${viewLink}</div>`;
                };

                const lines = [];
                if (data.hash_match) {
                    lines.push(buildMatchRow('SHA-256 File Hash Match', data.hash_match, true));
                }
                if (data.number_match) {
                    lines.push(buildMatchRow('Exact Number Match', data.number_match, !sameMatch));
                }
                liveDupBox.className = 'rounded-xl border border-amber-300 bg-amber-50 text-amber-900 p-3 text-xs space-y-1.5';
                liveDupBox.innerHTML = `<div class="font-bold">Duplicate Alert (Live SQLite Check)</div>${lines.join('')}<div class="text-[11px] text-amber-800">Click <strong>View Duplicate Image/PDF</strong> to inspect the existing file manually, or use <strong>Hold (Erratum)</strong> below.</div>`;
                liveDupBox.classList.remove('hidden');
                setStepState(stepDupBadge, 'warn', '3. Duplicate Detected !');
            } else if (payload.document_number) {
                liveDupBox.className = 'rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-900 p-3 text-xs flex items-center gap-2';
                liveDupBox.innerHTML = '<span class="h-4 w-4 rounded-full bg-emerald-600 text-white inline-flex items-center justify-center text-[10px] font-bold" aria-hidden="true">✓</span><span><strong>SQLite Check Passed:</strong> Document number and SHA-256 hash are unique.</span>';
                liveDupBox.classList.remove('hidden');
                setStepState(stepDupBadge, 'done', '3. Unique (Ready to Save) ✓');
            }
        } catch (err) {
            // Silently ignore transient offline check failure; server validation runs on submit
        }
    };

    const handleImportedFile = async (file) => {
        if (!file) return;

        if (stagedPathInput) stagedPathInput.value = '';
        placeholderText?.classList.add('hidden');
        mockPaper?.classList.add('hidden');

        const objectUrl = URL.createObjectURL(file);
        const isImg = file.type.startsWith('image/') || /\.(jpg|jpeg|png)$/i.test(file.name);

        if (isImg) {
            fileFrame?.classList.add('hidden');
            imagePreview.src = objectUrl;
            imagePreview.classList.remove('hidden');
        } else {
            imagePreview?.classList.add('hidden');
            fileFrame.src = objectUrl;
            fileFrame.classList.remove('hidden');
        }

        previewFileLabel.textContent = `Imported: ${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
        previewBadge.textContent = isImg ? 'Image Imported' : 'PDF Imported';
        previewBadge.className = 'rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-1 text-[11px] font-semibold';
        setStepState(stepImportBadge, 'done', `1. Image Imported (${file.name}) ✓`);

        const buffer = await file.arrayBuffer();
        let hex = '';
        if (window.crypto?.subtle) {
            hashReadout.textContent = 'Computing SHA-256 digest...';
            const digest = await crypto.subtle.digest('SHA-256', buffer);
            hex = Array.from(new Uint8Array(digest)).map((b) => b.toString(16).padStart(2, '0')).join('');
            hashReadout.textContent = hex;
            if (clientHashInput) clientHashInput.value = hex;
        }

        if (!ignoreId || !docNumEl?.value.trim()) {
            const hashMatch = Object.values(sampleCatalog).find((item) => item.sha256 === hex);
            const pngMeta = extractPngOcrChunk(buffer);
            const detected = hashMatch || pngMeta || inferFromFilename(file.name);
            const badgeText = hashMatch || pngMeta ? 'Auto-Encoded & Categorized (Sample Image)' : 'Auto-Categorized from Filename';
            applyAutoEncoding(detected, badgeText);
        }

        await checkDuplicatesLive();
    };

    if (fileInput) {
        fileInput.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (file) handleImportedFile(file);
        });
    }

    // Drag & drop directly onto the left preview area
    if (previewContainer && fileInput) {
        ['dragenter', 'dragover'].forEach((evt) => {
            previewContainer.addEventListener(evt, (e) => {
                e.preventDefault();
                previewContainer.classList.add('border-forest-600', 'bg-emerald-50/60');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            previewContainer.addEventListener(evt, (e) => {
                e.preventDefault();
                previewContainer.classList.remove('border-forest-600', 'bg-emerald-50/60');
            });
        });
        previewContainer.addEventListener('drop', (e) => {
            const droppedFile = e.dataTransfer?.files?.[0];
            if (!droppedFile) return;
            const dt = new DataTransfer();
            dt.items.add(droppedFile);
            fileInput.files = dt.files;
            handleImportedFile(droppedFile);
        });
    }

    // Live check on metadata changes
    [docTypeEl, docNumEl, yearEl].forEach((el) => {
        if (!el) return;
        el.addEventListener('change', checkDuplicatesLive);
        el.addEventListener('blur', checkDuplicatesLive);
    });

    // Side-by-Side Duplicate File Preview Modal handlers
    const dupModal = document.getElementById('duplicatePreviewModal');
    const dupModalTitle = document.getElementById('dupModalTitle');
    const dupModalSubtitle = document.getElementById('dupModalSubtitle');
    const dupModalRecordLink = document.getElementById('dupModalRecordLink');
    const dupModalNewTabLink = document.getElementById('dupModalNewTabLink');
    const dupModalCloseBtn = document.getElementById('dupModalCloseBtn');
    const dupModalIncomingName = document.getElementById('dupModalIncomingName');
    const dupModalIncomingEmpty = document.getElementById('dupModalIncomingEmpty');
    const dupModalIncomingImage = document.getElementById('dupModalIncomingImage');
    const dupModalIncomingFrame = document.getElementById('dupModalIncomingFrame');
    const dupModalExistingBadge = document.getElementById('dupModalExistingBadge');
    const dupModalExistingName = document.getElementById('dupModalExistingName');
    const dupModalImage = document.getElementById('dupModalImage');
    const dupModalFrame = document.getElementById('dupModalFrame');

    const zoomState = { incoming: 1, existing: 1 };
    let suppressNextZoomClick = false;

    const applyPaneZoom = (pane) => {
        const z = zoomState[pane] ?? 1;
        const img = pane === 'incoming' ? dupModalIncomingImage : dupModalImage;
        const frame = pane === 'incoming' ? dupModalIncomingFrame : dupModalFrame;
        const label = document.getElementById(pane === 'incoming' ? 'zoomLabelIncoming' : 'zoomLabelExisting');

        if (label) label.textContent = `${Math.round(z * 100)}%`;

        if (img) {
            const viewport = document.getElementById(pane === 'incoming' ? 'dupModalIncomingViewport' : 'dupModalExistingViewport');
            if (z <= 1) {
                img.style.width = '';
                img.style.height = '';
                img.style.maxWidth = '';
                img.style.maxHeight = '';
                img.classList.remove('cursor-grab', 'cursor-grabbing');
                img.classList.add('cursor-zoom-in');
                if (viewport) viewport.style.touchAction = '';
            } else {
                img.style.width = `${Math.round(z * 100)}%`;
                img.style.height = 'auto';
                img.style.maxWidth = 'none';
                img.style.maxHeight = 'none';
                img.classList.remove('cursor-zoom-in');
                img.classList.add('cursor-grab');
                if (viewport) viewport.style.touchAction = 'none';
            }
        }

        if (frame) {
            frame.style.width = `${Math.round(z * 100)}%`;
            frame.style.height = `${Math.round(58 * z)}vh`;
        }
    };

    const enableDragPan = (viewportId, paneKey) => {
        const viewport = document.getElementById(viewportId);
        if (!viewport) return;

        let isDragging = false;
        let hasMoved = false;
        let startX = 0;
        let startY = 0;
        let startScrollLeft = 0;
        let startScrollTop = 0;

        viewport.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 || zoomState[paneKey] <= 1) return;
            isDragging = true;
            hasMoved = false;
            startX = e.clientX;
            startY = e.clientY;
            startScrollLeft = viewport.scrollLeft;
            startScrollTop = viewport.scrollTop;
            viewport.classList.add('cursor-grabbing');
            const img = paneKey === 'incoming' ? dupModalIncomingImage : dupModalImage;
            img?.classList.replace('cursor-grab', 'cursor-grabbing');
        });

        window.addEventListener('pointermove', (e) => {
            if (!isDragging) return;
            const dx = e.clientX - startX;
            const dy = e.clientY - startY;
            if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
                hasMoved = true;
            }
            viewport.scrollLeft = startScrollLeft - dx;
            viewport.scrollTop = startScrollTop - dy;
        });

        const stopDrag = () => {
            if (!isDragging) return;
            isDragging = false;
            if (hasMoved) {
                suppressNextZoomClick = true;
                setTimeout(() => { suppressNextZoomClick = false; }, 50);
            }
            viewport.classList.remove('cursor-grabbing');
            const img = paneKey === 'incoming' ? dupModalIncomingImage : dupModalImage;
            img?.classList.replace('cursor-grabbing', 'cursor-grab');
        };

        window.addEventListener('pointerup', stopDrag);
        window.addEventListener('pointercancel', stopDrag);
    };

    enableDragPan('dupModalIncomingViewport', 'incoming');
    enableDragPan('dupModalExistingViewport', 'existing');

    const closeDupModal = () => {
        if (!dupModal) return;
        dupModal.classList.add('hidden');
        zoomState.incoming = 1;
        zoomState.existing = 1;
        applyPaneZoom('incoming');
        applyPaneZoom('existing');
        if (dupModalImage) dupModalImage.src = '';
        if (dupModalFrame) dupModalFrame.src = '';
        if (dupModalIncomingImage) dupModalIncomingImage.src = '';
        if (dupModalIncomingFrame) dupModalIncomingFrame.src = '';
    };

    document.addEventListener('click', (event) => {
        const zoomBtn = event.target.closest?.('[data-zoom-pane]');
        if (zoomBtn) {
            const pane = zoomBtn.getAttribute('data-zoom-pane');
            const dir = zoomBtn.getAttribute('data-zoom-dir');
            if (pane && zoomState[pane] !== undefined) {
                if (dir === 'in') zoomState[pane] = Math.min(3, +(zoomState[pane] + 0.25).toFixed(2));
                else if (dir === 'out') zoomState[pane] = Math.max(0.75, +(zoomState[pane] - 0.25).toFixed(2));
                else zoomState[pane] = 1;
                applyPaneZoom(pane);
            }
            return;
        }

        if (event.target === dupModalIncomingImage) {
            if (suppressNextZoomClick) return;
            zoomState.incoming = zoomState.incoming === 1 ? 1.75 : 1;
            applyPaneZoom('incoming');
            return;
        }

        if (event.target === dupModalImage) {
            if (suppressNextZoomClick) return;
            zoomState.existing = zoomState.existing === 1 ? 1.75 : 1;
            applyPaneZoom('existing');
            return;
        }

        const trigger = event.target.closest?.('[data-view-duplicate-file]');
        if (!trigger || !dupModal) return;

        const fileUrl = trigger.getAttribute('data-file-url') || '';
        const fileName = trigger.getAttribute('data-file-name') || 'Duplicate File';
        const isImg = trigger.getAttribute('data-is-image') === '1';
        const fullCode = trigger.getAttribute('data-full-code') || 'Existing Record';
        const showUrl = trigger.getAttribute('data-show-url') || '';

        if (!fileUrl) return;

        dupModalTitle.textContent = `Side-by-Side Duplicate Check — ${fullCode}`;
        dupModalSubtitle.textContent = 'Compare the incoming file (left) with the existing saved record (right).';
        dupModalExistingBadge.textContent = `Existing Saved — ${fullCode}`;
        dupModalExistingName.textContent = fileName;
        dupModalNewTabLink.href = fileUrl;

        if (showUrl) {
            dupModalRecordLink.href = showUrl;
            dupModalRecordLink.classList.remove('hidden');
        } else {
            dupModalRecordLink.classList.add('hidden');
        }

        // Populate Left Pane (Incoming / Uploaded File from Split-Screen)
        const hasIncomingImg = imagePreview && !imagePreview.classList.contains('hidden') && imagePreview.getAttribute('src');
        const hasIncomingPdf = fileFrame && !fileFrame.classList.contains('hidden') && fileFrame.getAttribute('src');

        dupModalIncomingName.textContent = fileInput?.files?.[0]?.name || previewFileLabel?.textContent?.replace(/^(Imported|Loaded):\s*/i, '') || 'No file attached';

        if (hasIncomingImg) {
            dupModalIncomingEmpty.classList.add('hidden');
            dupModalIncomingFrame.classList.add('hidden');
            dupModalIncomingFrame.src = '';
            dupModalIncomingImage.src = imagePreview.getAttribute('src');
            dupModalIncomingImage.classList.remove('hidden');
        } else if (hasIncomingPdf) {
            dupModalIncomingEmpty.classList.add('hidden');
            dupModalIncomingImage.classList.add('hidden');
            dupModalIncomingImage.src = '';
            dupModalIncomingFrame.src = fileFrame.getAttribute('src');
            dupModalIncomingFrame.classList.remove('hidden');
        } else {
            dupModalIncomingImage.classList.add('hidden');
            dupModalIncomingFrame.classList.add('hidden');
            dupModalIncomingEmpty.classList.remove('hidden');
        }

        // Populate Right Pane (Existing Saved Duplicate)
        if (isImg) {
            dupModalFrame.classList.add('hidden');
            dupModalFrame.src = '';
            dupModalImage.src = fileUrl;
            dupModalImage.classList.remove('hidden');
        } else {
            dupModalImage.classList.add('hidden');
            dupModalImage.src = '';
            dupModalFrame.src = fileUrl;
            dupModalFrame.classList.remove('hidden');
        }

        zoomState.incoming = 1;
        zoomState.existing = 1;
        applyPaneZoom('incoming');
        applyPaneZoom('existing');
        dupModal.classList.remove('hidden');
    });

    dupModalCloseBtn?.addEventListener('click', closeDupModal);
    dupModal?.addEventListener('click', (event) => {
        if (event.target === dupModal) closeDupModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dupModal && !dupModal.classList.contains('hidden')) {
            closeDupModal();
        }
    });

    // Hold (Erratum) & Save Anyway action buttons
    document.querySelectorAll('[data-duplicate-submit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!form || !duplicateActionInput) return;
            const action = btn.getAttribute('data-duplicate-submit');
            duplicateActionInput.value = action;
            if (action === 'hold' && statusEl) {
                statusEl.value = 'Held for Erratum';
            }
            if (form.requestSubmit) {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });

    // Accessible validation error sync (shows error text only after interaction/submit)
    const syncFieldAria = (el) => {
        if (!el.matches?.('input, select, textarea') || !el.dataset.error) return;
        const errEl = document.getElementById(el.dataset.error);
        if (!errEl) return;
        const isInvalid = el.matches(':user-invalid') || el.classList.contains('user-invalid-fallback');
        el.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
        errEl.classList.toggle('hidden', !isInvalid);
    };

    if (form) {
        form.querySelectorAll('input, select, textarea').forEach((el) => {
            if (el.dataset.error) el.setAttribute('aria-invalid', 'false');
        });
        form.addEventListener('blur', (e) => syncFieldAria(e.target), true);
        form.addEventListener('input', (e) => {
            if (e.target.hasAttribute('aria-invalid')) syncFieldAria(e.target);
        });
        form.addEventListener('invalid', (e) => {
            if (!CSS.supports('selector(:user-invalid)')) {
                e.target.classList.add('user-invalid-fallback');
            }
            syncFieldAria(e.target);
        }, true);
    }

    // If a file was staged from the Dashboard dropzone, auto-encode if it matches a sample and run duplicate check
    const stagedHash = clientHashInput?.value || '';
    const stagedName = @json($existingName ?? '');
    if (stagedHash || stagedName) {
        setStepState(stepImportBadge, 'done', `1. Image Imported (${stagedName || 'Staged File'}) ✓`);
        if (!ignoreId && !docNumEl?.value.trim()) {
            const matchedSample = Object.values(sampleCatalog).find((item) => item.sha256 === stagedHash)
                || (stagedName ? inferFromFilename(stagedName) : null);
            if (matchedSample && matchedSample.document_number) {
                applyAutoEncoding(matchedSample, 'Auto-Encoded & Categorized (Staged Import)');
            }
        }
    }

    if (docNumEl?.value.trim() || stagedHash) {
        checkDuplicatesLive();
    }
})();
</script>
@endpush
