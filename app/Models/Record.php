<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Record extends Model
{
    /**
     * @var array<int, string>
     */
    public const DOCUMENT_TYPES = [
        'Ordinance',
        'Resolution',
        'Committee Report',
    ];

    /**
     * @var array<int, string>
     */
    public const STATUSES = [
        '1st Reading',
        '2nd Reading',
        '3rd Reading',
        'Approved',
        'Vetoed',
        'Held for Erratum',
    ];

    protected $guarded = [];

    /**
     * Standing Committee SC Code directory (0000005–0000022).
     *
     * @return array<string, string>
     */
    public static function scCodeOptions(): array
    {
        return [
            '0000005' => 'Rules, Privileges & Ethics',
            '0000006' => 'Ways & Means / Taxation',
            '0000007' => 'Finance, Budget & Appropriations',
            '0000008' => 'Good Government & Accountability',
            '0000009' => 'Peace, Order & Public Safety',
            '0000010' => 'Education, Culture & Sports',
            '0000011' => 'Youth & SK Affairs',
            '0000012' => 'Health & Sanitation',
            '0000013' => 'Women, Family & Gender Equality',
            '0000014' => 'Agriculture & Fisheries',
            '0000015' => 'Infrastructure & Public Works',
            '0000016' => 'Environment & Solid Waste',
            '0000017' => 'Trade, Commerce & Industry',
            '0000018' => 'Planning, Zoning & AIP',
            '0000019' => 'Tourism, Arts & Heritage',
            '0000020' => 'Transportation & Traffic',
            '0000021' => 'Barangay Affairs & Rural Dev.',
            '0000022' => 'Human Rights & Legal Matters',
        ];
    }

    /**
     * Short legislative reference such as "Ord. No. 014".
     */
    public function shortCode(): string
    {
        $prefix = match ($this->document_type) {
            'Ordinance' => 'Ord. No.',
            'Resolution' => 'Res. No.',
            'Committee Report' => 'Comm. Rep. No.',
            default => 'Doc. No.',
        };

        return "{$prefix} {$this->document_number}";
    }

    /**
     * Full label including series year, e.g., "Ord. No. 014, S. 2026".
     */
    public function fullCode(): string
    {
        return "{$this->shortCode()}, S. {$this->series_year}";
    }

    /**
     * Formatted SC code with short committee label, e.g., "0000012 (Health & Sanitation)".
     */
    public function scCodeLabel(): ?string
    {
        if (! $this->sc_code) {
            return null;
        }

        $committee = static::scCodeOptions()[$this->sc_code] ?? null;

        return $committee ? "{$this->sc_code} ({$committee})" : $this->sc_code;
    }

    /**
     * Publicly accessible URL for the stored attachment.
     */
    public function fileUrl(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (file_exists(public_path($this->file_path))) {
            return asset($this->file_path);
        }

        return asset('storage/'.$this->file_path);
    }

    /**
     * Base file name of the stored attachment.
     */
    public function fileName(): ?string
    {
        return $this->file_path ? basename($this->file_path) : null;
    }

    /**
     * Human-readable size of the attached file.
     */
    public function fileSizeLabel(): string
    {
        if (! $this->file_path) {
            return '—';
        }

        $bytes = null;
        if (Storage::disk('public')->exists($this->file_path)) {
            $bytes = Storage::disk('public')->size($this->file_path);
        } elseif (file_exists(public_path($this->file_path))) {
            $bytes = filesize(public_path($this->file_path));
        }

        if ($bytes === null || $bytes === false) {
            return 'Attached file';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * Whether the attachment is an image file.
     */
    public function isImage(): bool
    {
        if (! $this->file_path) {
            return false;
        }

        $ext = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    /**
     * Check SQLite for matching SHA-256 file hash or duplicate document number + type + year.
     *
     * @return array{hash_match: ?Record, number_match: ?Record, has_duplicate: bool}
     */
    public static function findDuplicates(
        ?string $fileHash,
        ?string $documentType,
        ?string $documentNumber,
        ?string $seriesYear,
        ?int $ignoreId = null
    ): array {
        $hashMatch = null;
        if ($fileHash !== null && $fileHash !== '') {
            $hashQuery = static::query()->where('file_hash', $fileHash);
            if ($ignoreId !== null) {
                $hashQuery->where('id', '!=', $ignoreId);
            }
            $hashMatch = $hashQuery->first();
        }

        $numberMatch = null;
        if ($documentType && $documentNumber && $seriesYear) {
            $numberQuery = static::query()
                ->where('document_type', $documentType)
                ->where('document_number', $documentNumber)
                ->where('series_year', $seriesYear);

            if ($ignoreId !== null) {
                $numberQuery->where('id', '!=', $ignoreId);
            }
            $numberMatch = $numberQuery->first();
        }

        return [
            'hash_match' => $hashMatch,
            'number_match' => $numberMatch,
            'has_duplicate' => $hashMatch !== null || $numberMatch !== null,
        ];
    }

    /**
     * Build active duplicate, SHA-256 match, SC code mismatch, and Held for Erratum alerts.
     *
     * @return Collection<int, array{
     *     record: Record,
     *     badge: string,
     *     tone: string,
     *     title: string,
     *     description: string
     * }>
     */
    public static function activeAlerts(): Collection
    {
        $records = static::query()->orderBy('created_at')->orderBy('id')->get();

        $pickOriginalId = static function (Collection $group): ?int {
            $nonHeld = $group->first(fn (self $r): bool => $r->status !== 'Held for Erratum');

            return $nonHeld?->id;
        };

        $hashOriginals = $records
            ->filter(fn (self $r): bool => (string) $r->file_hash !== '')
            ->groupBy('file_hash')
            ->filter(fn (Collection $group): bool => $group->count() > 1)
            ->map($pickOriginalId);

        $numberOriginals = $records
            ->groupBy(fn (self $r): string => "{$r->document_type}|{$r->document_number}|{$r->series_year}")
            ->filter(fn (Collection $group): bool => $group->count() > 1)
            ->map($pickOriginalId);

        $originalsById = $records->keyBy('id');
        $alerts = collect();

        foreach ($records->sortByDesc('id') as $record) {
            $numberKey = "{$record->document_type}|{$record->document_number}|{$record->series_year}";
            $hashOrigId = ($record->file_hash && $hashOriginals->has($record->file_hash))
                ? $hashOriginals->get($record->file_hash)
                : null;
            $numOrigId = $numberOriginals->has($numberKey)
                ? $numberOriginals->get($numberKey)
                : null;

            $isDuplicateHash = $record->file_hash
                && $hashOriginals->has($record->file_hash)
                && $record->id !== $hashOrigId;
            $isDuplicateNumber = $numberOriginals->has($numberKey)
                && $record->id !== $numOrigId;
            $isHeld = $record->status === 'Held for Erratum';
            $isScMismatch = $record->remarks && stripos($record->remarks, 'SC Code') !== false;

            if (! $isDuplicateNumber && ! $isDuplicateHash && ! $isHeld) {
                continue;
            }

            if ($isDuplicateHash) {
                $orig = $hashOrigId ? $originalsById->get($hashOrigId) : null;
                $alerts->push([
                    'record' => $record,
                    'badge' => 'SHA-256 Match',
                    'tone' => 'amber',
                    'title' => $record->fileName() ?? $record->fullCode(),
                    'description' => $orig
                        ? "SHA-256 file hash matches existing {$orig->fullCode()} ({$orig->status})."
                        : 'SHA-256 match found with another archived legislative document.',
                ]);
            } elseif ($isDuplicateNumber) {
                $orig = $numOrigId ? $originalsById->get($numOrigId) : null;
                $alerts->push([
                    'record' => $record,
                    'badge' => 'Exact Number',
                    'tone' => 'rose',
                    'title' => "{$record->document_type} No. {$record->document_number}, S. {$record->series_year}",
                    'description' => $orig
                        ? "Conflicts with existing {$orig->fullCode()} ({$orig->status})."
                        : 'A document with the same number and series year already exists.',
                ]);
            } elseif ($isScMismatch) {
                $alerts->push([
                    'record' => $record,
                    'badge' => 'SC Code Alert',
                    'tone' => 'orange',
                    'title' => "{$record->document_type} No. {$record->document_number}, S. {$record->series_year}",
                    'description' => $record->remarks,
                ]);
            } else {
                $alerts->push([
                    'record' => $record,
                    'badge' => 'Held for Erratum',
                    'tone' => 'rose',
                    'title' => "{$record->document_type} No. {$record->document_number}, S. {$record->series_year}",
                    'description' => $record->remarks ?: 'Flagged as Held for Erratum pending Secretary review.',
                ]);
            }
        }

        return $alerts;
    }
}
