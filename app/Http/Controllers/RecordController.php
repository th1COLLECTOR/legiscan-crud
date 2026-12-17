<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Record;
use App\Models\RolePermission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordController extends Controller
{
    /**
     * Initialize the session role if not set.
     */
    protected function initializeSessionRole(Request $request): void
    {
        if (! $request->session()->has('active_role')) {
            $request->session()->put('active_role', $request->user()?->role ?? 'encoder');
        }
    }

    /**
     * Main dashboard matching the Sangguniang Bayan offline console layout.
     */
    public function dashboard(Request $request): View
    {
        $this->initializeSessionRole($request);

        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('type', ''));
        $year = trim((string) $request->query('year', ''));
        $status = trim((string) $request->query('status', ''));

        $records = $this->visibleRecordsQuery()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('document_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('sc_code', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', function ($query) use ($type): void {
                $query->where('document_type', $type);
            })
            ->when($year !== '', function ($query) use ($year): void {
                $query->where('series_year', $year);
            })
            ->when($status !== '', function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest()
            ->get();

        $currentYear = '2026';

        $ordinancesCount = $this->visibleRecordsQuery()->where('document_type', 'Ordinance')->count();
        $ordinancesThisYear = $this->visibleRecordsQuery()->where('document_type', 'Ordinance')->where('series_year', $currentYear)->count();

        $resolutionsCount = $this->visibleRecordsQuery()->where('document_type', 'Resolution')->count();
        $resolutionsThisYear = $this->visibleRecordsQuery()->where('document_type', 'Resolution')->where('series_year', $currentYear)->count();

        $reportsCount = $this->visibleRecordsQuery()->where('document_type', 'Committee Report')->count();
        $reportsThisYear = $this->visibleRecordsQuery()->where('document_type', 'Committee Report')->where('series_year', $currentYear)->count();

        $totalRecords = $ordinancesCount + $resolutionsCount + $reportsCount;

        $rawStatusCounts = $this->visibleRecordsQuery()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $visibleStatuses = $this->visibleStatuses();

        $statusCounts = collect($visibleStatuses)
            ->mapWithKeys(fn (string $label): array => [$label => (int) ($rawStatusCounts[$label] ?? 0)])
            ->all();

        $alerts = auth()->user()?->isCouncil() ? collect() : Record::activeAlerts();

        $lastUpload = $this->visibleRecordsQuery()
            ->whereNotNull('file_path')
            ->latest('updated_at')
            ->first() ?? $this->visibleRecordsQuery()->latest()->first();

        $lastUploadChecks = [
            'hash_unique' => true,
            'number_unique' => true,
            'sc_valid' => true,
        ];

        if ($lastUpload !== null) {
            $dup = Record::findDuplicates(
                $lastUpload->file_hash,
                $lastUpload->document_type,
                $lastUpload->document_number,
                $lastUpload->series_year,
                $lastUpload->id
            );

            $lastUploadChecks = [
                'hash_unique' => $dup['hash_match'] === null,
                'number_unique' => $dup['number_match'] === null,
                'sc_valid' => ! ($lastUpload->remarks && stripos($lastUpload->remarks, 'SC Code mismatch') !== false),
            ];
        }

        $availableYears = $this->visibleRecordsQuery()
            ->select('series_year')
            ->distinct()
            ->orderByDesc('series_year')
            ->pluck('series_year');

        if (! $availableYears->contains('2026')) {
            $availableYears = $availableYears->prepend('2026');
        }

        return view('records.dashboard', [
            'records' => $records,
            'search' => $search,
            'type' => $type,
            'year' => $year,
            'status' => $status,
            'ordinancesCount' => $ordinancesCount,
            'ordinancesThisYear' => $ordinancesThisYear,
            'resolutionsCount' => $resolutionsCount,
            'resolutionsThisYear' => $resolutionsThisYear,
            'reportsCount' => $reportsCount,
            'reportsThisYear' => $reportsThisYear,
            'totalRecords' => $totalRecords,
            'statusCounts' => $statusCounts,
            'alerts' => $alerts,
            'lastUpload' => $lastUpload,
            'lastUploadChecks' => $lastUploadChecks,
            'availableYears' => $availableYears,
            'documentTypes' => Record::DOCUMENT_TYPES,
            'statuses' => $visibleStatuses,
        ]);
    }

    /**
     * READ: Display all legislative records with search and multi-filters.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (! $this->allows('archive_view')) {
            return $this->denyCapability('Archive and document viewing is restricted for your active role.');
        }
        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('type', ''));
        $year = trim((string) $request->query('year', ''));
        $scCode = trim((string) $request->query('sc_code', ''));
        $status = trim((string) $request->query('status', ''));

        $records = $this->visibleRecordsQuery()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('document_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('sc_code', 'like', "%{$search}%")
                        ->orWhere('file_hash', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', function ($query) use ($type): void {
                $query->where('document_type', $type);
            })
            ->when($year !== '', function ($query) use ($year): void {
                $query->where('series_year', $year);
            })
            ->when($scCode !== '', function ($query) use ($scCode): void {
                $query->where('sc_code', $scCode);
            })
            ->when($status !== '', function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest()
            ->get();

        $availableYears = $this->visibleRecordsQuery()
            ->select('series_year')
            ->distinct()
            ->orderByDesc('series_year')
            ->pluck('series_year');

        return view('records.index', [
            'records' => $records,
            'search' => $search,
            'type' => $type,
            'year' => $year,
            'scCode' => $scCode,
            'status' => $status,
            'availableYears' => $availableYears,
            'documentTypes' => Record::DOCUMENT_TYPES,
            'statuses' => $this->visibleStatuses(),
            'scCodes' => Record::scCodeOptions(),
        ]);
    }

    /**
     * CREATE: Show split-screen encoding & verification form with simulated AI/OCR presets.
     */
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->allows('encode_upload')) {
            return $this->denyCapability('Encoding and uploading scanned documents is restricted for your active role.');
        }
        $stagedUpload = session('staged_upload');
        if ($request->boolean('clear_staged')) {
            $stagedUpload = null;
            session()->forget('staged_upload');
        }

        return view('records.create', [
            'scCodes' => Record::scCodeOptions(),
            'documentTypes' => Record::DOCUMENT_TYPES,
            'statuses' => Record::STATUSES,
            'stagedUpload' => $stagedUpload,
        ]);
    }

    /**
     * Stage a document uploaded from the dashboard dropzone and run initial SHA-256 check.
     */
    public function stageUpload(Request $request): RedirectResponse
    {
        $this->initializeSessionRole($request);

        if (! $this->allows('encode_upload')) {
            return redirect()->back()->with('error', 'Encoding and uploading documents is restricted for your active role.');
        }

        $request->validate([
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:51200'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('document_file');
        $staged = $this->storeStagedFile($file);

        $hashMatch = Record::query()->where('file_hash', $staged['file_hash'])->first();
        if ($hashMatch !== null) {
            AuditLog::logEvent(
                'Duplicate Detected',
                "Dashboard upload {$staged['file_name']} matched SHA-256 of {$hashMatch->fullCode()}.",
                $hashMatch
            );
        }

        session()->flash('staged_upload', $staged);

        return redirect()->route('records.create');
    }

    /**
     * Real-time PHP duplicate detection endpoint (SHA-256 hash + Document No. & Series).
     */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $ignoreId = $request->filled('ignore_id') ? (int) $request->input('ignore_id') : null;
        $fileHash = trim((string) $request->input('file_hash', ''));
        $type = trim((string) $request->input('document_type', ''));
        $number = trim((string) $request->input('document_number', ''));
        $year = trim((string) $request->input('series_year', ''));

        $duplicates = Record::findDuplicates(
            $fileHash !== '' ? $fileHash : null,
            $type !== '' ? $type : null,
            $number !== '' ? $number : null,
            $year !== '' ? $year : null,
            $ignoreId
        );

        return response()->json([
            'has_duplicate' => $duplicates['has_duplicate'],
            'hash_match' => $this->formatDuplicateMatch($duplicates['hash_match']),
            'number_match' => $this->formatDuplicateMatch($duplicates['number_match']),
        ]);
    }

    /**
     * STORE: Validate, compute SHA-256 hash, detect duplicates, and save record to SQLite.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->initializeSessionRole($request);

        if (! $this->allows('encode_upload')) {
            return redirect()->route('records.index')->with('error', 'Encoding and saving new records is restricted for your active role.');
        }

        $validated = $this->validateRecord($request);
        unset($validated['document_file']);
        $duplicateAction = (string) $request->input('duplicate_action', '');

        [$stagedPath, $fileHash, $originalName] = $this->resolveUploadedOrStagedFile($request);

        $duplicates = Record::findDuplicates(
            $fileHash,
            $validated['document_type'],
            $validated['document_number'],
            $validated['series_year']
        );

        if ($duplicates['has_duplicate'] && ! in_array($duplicateAction, ['hold', 'force'], true)) {
            if ($stagedPath !== null) {
                session()->flash('staged_upload', [
                    'file_path' => $stagedPath,
                    'file_url' => asset('storage/'.$stagedPath),
                    'file_hash' => $fileHash,
                    'file_name' => $originalName ?? basename($stagedPath),
                    'is_image' => $this->isImagePath($stagedPath),
                ]);
            }

            AuditLog::logEvent(
                'Duplicate Detected',
                "Pre-save duplicate check blocked {$validated['document_type']} No. {$validated['document_number']} (S. {$validated['series_year']}) for Secretary review.",
                $duplicates['hash_match'] ?? $duplicates['number_match']
            );

            return redirect()
                ->route('records.create')
                ->withInput()
                ->with('duplicate_alert', $this->buildDuplicateAlertPayload($duplicates));
        }

        if ($duplicateAction === 'hold') {
            $validated['status'] = 'Held for Erratum';
            if (empty($validated['remarks'])) {
                $validated['remarks'] = 'Held for Erratum due to duplicate file hash or document number conflict.';
            }
        }

        if ($stagedPath !== null) {
            $validated['file_path'] = $this->promoteStagedFile($stagedPath);
            $validated['file_hash'] = $fileHash;
        }

        $record = Record::create($validated);

        AuditLog::logEvent(
            $record->status === 'Held for Erratum' ? 'Flagged Erratum' : 'Created Record',
            "Encoded {$record->fullCode()} ({$record->status})".($record->file_hash ? ' with SHA-256 digest.' : '.'),
            $record
        );

        if ($duplicateAction === 'hold') {
            return redirect()
                ->route('records.create')
                ->with('success', "{$record->fullCode()} held for erratum review.");
        }

        return redirect()
            ->route('records.index')
            ->with('success', "{$record->fullCode()} saved successfully.");
    }

    /**
     * READ ONE: Show detailed document viewer + audit history.
     */
    public function show(Record $record): View|RedirectResponse
    {
        if (! $this->allows('archive_view')) {
            return $this->denyCapability('Document viewing is restricted for your active role.');
        }

        if (auth()->user()?->isCouncil() && $record->status === 'Held for Erratum') {
            return $this->denyCapability('Records held for duplicate/erratum review are restricted until cleared by the Secretariat or Administrator.');
        }

        $auditLogs = AuditLog::query()
            ->where('record_id', $record->id)
            ->latest()
            ->get();

        $duplicates = auth()->user()?->isCouncil()
            ? ['hash_match' => null, 'number_match' => null, 'has_duplicate' => false]
            : Record::findDuplicates(
                $record->file_hash,
                $record->document_type,
                $record->document_number,
                $record->series_year,
                $record->id
            );

        return view('records.show', [
            'record' => $record,
            'auditLogs' => $auditLogs,
            'duplicates' => $duplicates,
            'scCodes' => Record::scCodeOptions(),
        ]);
    }

    /**
     * EDIT: Show split-screen editing & verification form.
     */
    public function edit(Record $record): View|RedirectResponse
    {
        if (! $this->allows('split_verify') && ! $this->allows('erratum_duplicates')) {
            return $this->denyCapability('Split-screen verification and editing is restricted for your active role.');
        }

        $duplicates = Record::findDuplicates(
            $record->file_hash,
            $record->document_type,
            $record->document_number,
            $record->series_year,
            $record->id
        );

        return view('records.edit', [
            'record' => $record,
            'scCodes' => Record::scCodeOptions(),
            'documentTypes' => Record::DOCUMENT_TYPES,
            'statuses' => Record::STATUSES,
            'stagedUpload' => session('staged_upload'),
            'duplicateConflict' => $duplicates['has_duplicate'] ? $this->buildDuplicateAlertPayload($duplicates) : null,
        ]);
    }

    /**
     * UPDATE: Update existing record, compute SHA-256 on new uploads, and check duplicates.
     */
    public function update(Request $request, Record $record): RedirectResponse
    {
        if (! $this->allows('split_verify') && ! $this->allows('erratum_duplicates')) {
            return redirect()->route('records.index')->with('error', 'Updating or resolving records is restricted for your active role.');
        }

        $validated = $this->validateRecord($request);
        unset($validated['document_file']);
        $duplicateAction = (string) $request->input('duplicate_action', '');

        [$stagedPath, $fileHash, $originalName] = $this->resolveUploadedOrStagedFile($request);
        $effectiveHash = $fileHash ?? $record->file_hash;

        $duplicates = Record::findDuplicates(
            $effectiveHash,
            $validated['document_type'],
            $validated['document_number'],
            $validated['series_year'],
            $record->id
        );

        if ($duplicates['has_duplicate'] && ! in_array($duplicateAction, ['hold', 'force'], true)) {
            if ($stagedPath !== null) {
                session()->flash('staged_upload', [
                    'file_path' => $stagedPath,
                    'file_url' => asset('storage/'.$stagedPath),
                    'file_hash' => $fileHash,
                    'file_name' => $originalName ?? basename($stagedPath),
                    'is_image' => $this->isImagePath($stagedPath),
                ]);
            }

            return redirect()
                ->route('records.edit', $record)
                ->withInput()
                ->with('duplicate_alert', $this->buildDuplicateAlertPayload($duplicates));
        }

        if ($duplicateAction === 'hold') {
            $validated['status'] = 'Held for Erratum';
            if (empty($validated['remarks'])) {
                $validated['remarks'] = 'Held for Erratum due to duplicate file hash or document number conflict.';
            }
        }

        if ($stagedPath !== null) {
            if ($record->file_path && Storage::disk('public')->exists($record->file_path)) {
                Storage::disk('public')->delete($record->file_path);
            }
            $validated['file_path'] = $this->promoteStagedFile($stagedPath);
            $validated['file_hash'] = $fileHash;
        }

        $record->update($validated);

        AuditLog::logEvent(
            $record->status === 'Held for Erratum' ? 'Flagged Erratum' : 'Updated Record',
            "Updated {$record->fullCode()} (Status: {$record->status}).",
            $record
        );

        if ($duplicateAction === 'hold') {
            $routeParams = ['record' => $record];
            if ($request->filled('from')) {
                $routeParams['from'] = (string) $request->input('from');
            }

            return redirect()
                ->route('records.edit', $routeParams)
                ->with('success', "{$record->fullCode()} held for erratum review.");
        }

        return redirect()
            ->route('records.index')
            ->with('success', "{$record->fullCode()} updated successfully.");
    }

    /**
     * Quick-flag an existing record as Held for Erratum.
     */
    public function hold(Record $record): RedirectResponse
    {
        if (! $this->allows('erratum_duplicates')) {
            return redirect()->back()->with('error', 'Flagging records for erratum is restricted for your active role.');
        }

        $remarks = trim((string) $record->remarks);
        $erratumNote = 'Flagged as Held for Erratum during verification.';
        if ($remarks === '') {
            $remarks = $erratumNote;
        } elseif (! str_contains($remarks, 'Erratum')) {
            $remarks .= ' | '.$erratumNote;
        }

        $record->update([
            'status' => 'Held for Erratum',
            'remarks' => $remarks,
        ]);

        AuditLog::logEvent(
            'Flagged Erratum',
            "Marked {$record->fullCode()} as Held for Erratum from verification panel.",
            $record
        );

        return redirect()->back()->with('success', "{$record->fullCode()} placed on Hold (Erratum).");
    }

    /**
     * DELETE: Remove record and its attached file from public storage.
     */
    public function destroy(Record $record): RedirectResponse
    {
        if (! $this->allows('delete_records')) {
            abort(403, 'Deleting legislative records is restricted for your role.');
        }

        $label = $record->fullCode();
        $recordId = $record->id;

        if ($record->file_path && Storage::disk('public')->exists($record->file_path)) {
            Storage::disk('public')->delete($record->file_path);
        }

        $record->delete();

        AuditLog::create([
            'record_id' => $recordId,
            'action' => 'Deleted Record',
            'actor_role' => AuditLog::currentRoleLabel(),
            'document_label' => $label,
            'details' => "Permanently removed {$label} from SQLite archive.",
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        return redirect()
            ->route('records.index')
            ->with('success', "{$label} deleted successfully.");
    }

    /**
     * Duplicate Review center showing SHA-256 hash matches, exact number conflicts, and Held items.
     */
    public function duplicates(): View
    {
        $records = Record::query()->latest()->get();
        $alerts = Record::activeAlerts();

        $duplicateHashes = $records
            ->whereNotNull('file_hash')
            ->filter(fn (Record $r): bool => $r->file_hash !== '')
            ->groupBy('file_hash')
            ->filter(fn ($group): bool => $group->count() > 1);

        $duplicateNumbers = $records
            ->groupBy(fn (Record $r): string => "{$r->document_type} No. {$r->document_number}, S. {$r->series_year}")
            ->filter(fn ($group): bool => $group->count() > 1);

        $heldRecords = $records->where('status', 'Held for Erratum');

        return view('records.duplicates', [
            'alerts' => $alerts,
            'duplicateHashes' => $duplicateHashes,
            'duplicateNumbers' => $duplicateNumbers,
            'heldRecords' => $heldRecords,
        ]);
    }

    /**
     * Monthly Reports view with @media print Sangguniang Bayan summary report.
     */
    public function reports(Request $request): View
    {
        $year = trim((string) $request->query('year', ''));
        $type = trim((string) $request->query('type', ''));

        $records = $this->visibleRecordsQuery()
            ->when($year !== '', fn ($query) => $query->where('series_year', $year))
            ->when($type !== '', fn ($query) => $query->where('document_type', $type))
            ->orderBy('document_type')
            ->orderBy('document_number')
            ->get();

        $byType = $records->countBy('document_type');
        $byStatus = $records->countBy('status');
        $byCommittee = $records
            ->whereNotNull('sc_code')
            ->filter(fn (Record $r): bool => $r->sc_code !== '')
            ->countBy('sc_code');

        $availableYears = $this->visibleRecordsQuery()
            ->select('series_year')
            ->distinct()
            ->orderByDesc('series_year')
            ->pluck('series_year');

        return view('records.reports', [
            'records' => $records,
            'year' => $year,
            'type' => $type,
            'byType' => $byType,
            'byStatus' => $byStatus,
            'byCommittee' => $byCommittee,
            'availableYears' => $availableYears,
            'documentTypes' => Record::DOCUMENT_TYPES,
            'statuses' => $this->visibleStatuses(),
            'scCodes' => Record::scCodeOptions(),
        ]);
    }

    /**
     * Audit Trail view showing SQLite + session action history.
     */
    public function auditTrail(Request $request): View
    {
        $actionFilter = trim((string) $request->query('action', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $logs = AuditLog::query()
            ->when($actionFilter !== '', fn ($query) => $query->where('action', $actionFilter))
            ->when($roleFilter !== '', fn ($query) => $query->where('actor_role', $roleFilter))
            ->latest()
            ->get();

        $actions = AuditLog::query()->select('action')->distinct()->pluck('action');
        $actors = AuditLog::query()->select('actor_role')->distinct()->pluck('actor_role');

        return view('records.audit', [
            'logs' => $logs,
            'actions' => $actions,
            'actors' => $actors,
            'actionFilter' => $actionFilter,
            'roleFilter' => $roleFilter,
        ]);
    }

    /**
     * Offline Settings & SQLite Backup diagnostics page.
     */
    public function settings(): View
    {
        $sqlitePath = database_path('database.sqlite');
        $sqliteSize = file_exists($sqlitePath) ? filesize($sqlitePath) : 0;

        $files = Storage::disk('public')->allFiles('documents');
        $storageBytes = 0;
        foreach ($files as $file) {
            $storageBytes += Storage::disk('public')->size($file);
        }

        return view('records.settings', [
            'sqlitePath' => $sqlitePath,
            'sqliteSizeKb' => number_format(max(1, $sqliteSize / 1024), 1),
            'recordCount' => Record::query()->count(),
            'auditCount' => AuditLog::query()->count(),
            'attachmentCount' => count($files),
            'storageSizeKb' => number_format($storageBytes / 1024, 1),
            'storageLinked' => is_dir(public_path('storage')),
        ]);
    }

    /**
     * Download an offline JSON backup snapshot of SQLite records and audit logs.
     */
    public function exportBackup(): StreamedResponse
    {
        if (! $this->allows('backup_diagnostics')) {
            abort(403, 'SQLite backup export is restricted to System Administrator.');
        }
        AuditLog::logEvent(
            'Backup Exported',
            'Downloaded offline JSON backup snapshot of SQLite legislative records.'
        );

        $payload = [
            'system' => 'Sangguniang Bayan — Municipality of Sulop, Davao del Sur',
            'exported_at' => now()->toIso8601String(),
            'records' => Record::query()->orderBy('id')->get()->toArray(),
            'audit_logs' => AuditLog::query()->orderBy('id')->get()->toArray(),
        ];

        $filename = 'sulop_sb_records_backup_'.now()->format('Ymd_His').'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Validate incoming record attributes.
     *
     * @return array<string, mixed>
     */
    private function validateRecord(Request $request): array
    {
        return $request->validate([
            'document_type' => ['required', Rule::in(Record::DOCUMENT_TYPES)],
            'document_number' => ['required', 'string', 'max:50'],
            'series_year' => ['required', 'digits:4'],
            'title' => ['required', 'string'],
            'author' => ['nullable', 'string', 'max:255'],
            'sc_code' => ['nullable', 'string', 'max:7'],
            'status' => ['required', Rule::in(Record::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:51200'],
        ]);
    }

    /**
     * Check whether the authenticated user's role permits a specific RBAC capability.
     */
    private function allows(string $capability): bool
    {
        $role = auth()->user()?->role;

        return is_string($role) && RolePermission::allows($role, $capability);
    }

    /**
     * Abort with HTTP 403 for unauthorized role capability access.
     */
    private function denyCapability(string $message): never
    {
        abort(403, $message);
    }

    /**
     * Check whether the authenticated user's role permits write mutations.
     */
    private function canWrite(): bool
    {
        $role = auth()->user()?->role;

        return is_string($role) && RolePermission::canWrite($role);
    }

    /**
     * Scope record queries for Council Members so Held for Erratum / duplication review items remain hidden.
     *
     * @return Builder<Record>
     */
    private function visibleRecordsQuery(): Builder
    {
        $query = Record::query();

        if (auth()->user()?->isCouncil()) {
            $query->where('status', '!=', 'Held for Erratum');
        }

        return $query;
    }

    /**
     * Legislative status options visible to the active user role.
     *
     * @return array<int, string>
     */
    private function visibleStatuses(): array
    {
        if (auth()->user()?->isCouncil()) {
            return array_values(array_filter(
                Record::STATUSES,
                static fn (string $status): bool => $status !== 'Held for Erratum'
            ));
        }

        return Record::STATUSES;
    }

    /**
     * Resolve uploaded file or previously staged file into staged storage + SHA-256 hash.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function resolveUploadedOrStagedFile(Request $request): array
    {
        if ($request->hasFile('document_file')) {
            /** @var UploadedFile $file */
            $file = $request->file('document_file');
            $staged = $this->storeStagedFile($file);

            return [$staged['file_path'], $staged['file_hash'], $staged['file_name']];
        }

        $stagedPath = (string) $request->input('staged_file_path', '');
        if ($stagedPath !== '' && str_starts_with($stagedPath, 'documents/staged/') && Storage::disk('public')->exists($stagedPath)) {
            $fullPath = Storage::disk('public')->path($stagedPath);

            return [$stagedPath, hash_file('sha256', $fullPath) ?: null, basename($stagedPath)];
        }

        return [null, null, null];
    }

    /**
     * Save an uploaded file into staged public storage and compute its SHA-256 digest.
     *
     * @return array{file_path: string, file_url: string, file_hash: string, file_name: string, is_image: bool}
     */
    private function storeStagedFile(UploadedFile $file): array
    {
        Storage::disk('public')->makeDirectory('documents/staged');

        $safeBase = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $filename = ($safeBase !== '' ? $safeBase : 'document').'_'.Str::random(6).'.'.$ext;

        $path = $file->storeAs('documents/staged', $filename, 'public');
        $fullPath = Storage::disk('public')->path($path);
        $hash = hash_file('sha256', $fullPath) ?: hash('sha256', (string) file_get_contents($fullPath));

        return [
            'file_path' => $path,
            'file_url' => asset('storage/'.$path),
            'file_hash' => $hash,
            'file_name' => $file->getClientOriginalName(),
            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png'], true),
        ];
    }

    /**
     * Move a staged upload into permanent storage/app/public/documents.
     */
    private function promoteStagedFile(string $stagedPath): string
    {
        if (! str_starts_with($stagedPath, 'documents/staged/')) {
            return $stagedPath;
        }

        Storage::disk('public')->makeDirectory('documents');
        $targetPath = 'documents/'.basename($stagedPath);

        if (Storage::disk('public')->exists($targetPath)) {
            $targetPath = 'documents/'.Str::random(4).'_'.basename($stagedPath);
        }

        Storage::disk('public')->move($stagedPath, $targetPath);

        return $targetPath;
    }

    /**
     * Build structured duplicate alert payload for Blade warning banners.
     *
     * @param  array{hash_match: ?Record, number_match: ?Record, has_duplicate: bool}  $duplicates
     * @return array<string, mixed>
     */
    private function buildDuplicateAlertPayload(array $duplicates): array
    {
        return [
            'hash_match' => $this->formatDuplicateMatch($duplicates['hash_match']),
            'number_match' => $this->formatDuplicateMatch($duplicates['number_match']),
        ];
    }

    /**
     * Format a duplicate record match with file preview URLs for UI inspection.
     *
     * @return array<string, mixed>|null
     */
    private function formatDuplicateMatch(?Record $match): ?array
    {
        if ($match === null) {
            return null;
        }

        return [
            'id' => $match->id,
            'full_code' => $match->fullCode(),
            'title' => $match->title,
            'status' => $match->status,
            'file_hash' => $match->file_hash,
            'file_url' => $match->fileUrl(),
            'file_name' => $match->fileName(),
            'is_image' => $match->isImage(),
            'show_url' => route('records.show', $match),
            'edit_url' => route('records.edit', $match),
        ];
    }

    /**
     * Check whether a relative file path points to an image.
     */
    private function isImagePath(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }
}
