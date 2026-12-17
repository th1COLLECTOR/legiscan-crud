<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Record;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()
            ->whereIn('email', ['admin@example.com', 'encoder@example.com', 'council@example.com'])
            ->delete();

        $this->command->info('Ensuring 3 default accounts are available...');

        User::query()->updateOrCreate(
            ['email' => 'admin@sulop.gov.ph'],
            [
                'name' => 'System Administrator',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'secretariat@sulop.gov.ph'],
            [
                'name' => 'SB Secretary',
                'password' => 'password',
                'role' => User::ROLE_SECRETARIAT,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'council@sulop.gov.ph'],
            [
                'name' => 'Hon. Council Member',
                'password' => 'password',
                'role' => User::ROLE_COUNCIL,
                'is_active' => true,
            ]
        );

        $recordsExist = Record::query()->count() > 0;

        if (! $recordsExist) {

        Storage::disk('public')->makeDirectory('documents');

        $recordsData = [
            [
                'document_type' => 'Ordinance',
                'document_number' => '014',
                'series_year' => '2026',
                'title' => 'An Ordinance Regulating Solid Waste Management and Single-Use Plastics in the Municipality of Sulop, Davao del Sur',
                'author' => 'Hon. Carlos M. Reyes',
                'sc_code' => '0000016',
                'status' => 'Approved',
                'remarks' => 'Enacted during Regular Session; verified against Municipal Environmental Code.',
                'pdf_filename' => 'Ordinance_014_2026.pdf',
                'created_at' => now()->subDays(10),
            ],
            [
                'document_type' => 'Resolution',
                'document_number' => '039',
                'series_year' => '2026',
                'title' => 'A Resolution Approving the Annual Investment Program (AIP) for Fiscal Year 2026 of the Municipality of Sulop',
                'author' => 'Hon. Roberto D. Villanueva',
                'sc_code' => '0000018',
                'status' => 'Approved',
                'remarks' => 'Endorsed by the Municipal Development Council and Committee on Planning.',
                'pdf_filename' => null,
                'created_at' => now()->subDays(8),
            ],
            [
                'document_type' => 'Ordinance',
                'document_number' => '015',
                'series_year' => '2026',
                'title' => 'An Ordinance Establishing the Municipal Disaster Risk Reduction and Management Local Fund Allocation Guidelines',
                'author' => 'Hon. Ricardo T. Mendoza',
                'sc_code' => '0000009',
                'status' => 'Approved',
                'remarks' => 'Signed by the Municipal Mayor; published at Municipal Bulletin Board.',
                'pdf_filename' => null,
                'created_at' => now()->subDays(6),
            ],
            [
                'document_type' => 'Ordinance',
                'document_number' => '015',
                'series_year' => '2026',
                'title' => 'An Ordinance Revising the Municipal Market Stall Rental Fees and Commercial Licensing Schedule',
                'author' => 'Hon. Lourdes P. Aquino',
                'sc_code' => '0000007',
                'status' => 'Held for Erratum',
                'remarks' => 'Duplicate document number Ord. No. 015 (S. 2026) detected — held for erratum renumbering.',
                'pdf_filename' => null,
                'created_at' => now()->subDays(5),
            ],
            [
                'document_type' => 'Resolution',
                'document_number' => '018',
                'series_year' => '2026',
                'title' => 'A Resolution Adopting the Municipal Agricultural Productivity and Irrigation Support Program',
                'author' => 'Hon. Danilo S. Bautista',
                'sc_code' => '0000022',
                'status' => 'Held for Erratum',
                'remarks' => 'SC Code mismatch alert: Committee on Agriculture (0000014) expected vs encoded 0000022.',
                'pdf_filename' => null,
                'created_at' => now()->subDays(4),
            ],
            [
                'document_type' => 'Committee Report',
                'document_number' => '07',
                'series_year' => '2026',
                'title' => 'Committee Report on the Committee on Health and Sanitation Regarding Barangay Health Station Supplies',
                'author' => 'Committee on Health & Sanitation',
                'sc_code' => '0000012',
                'status' => '3rd Reading',
                'remarks' => 'Recommended for plenary approval on 3rd Reading.',
                'pdf_filename' => 'CommitteeReport_007_2026.pdf',
                'created_at' => now()->subDays(3),
            ],
            [
                'document_type' => 'Resolution',
                'document_number' => '041',
                'series_year' => '2026',
                'title' => 'A Resolution Requesting Financial Assistance from the Provincial Government for the Municipal Health Office',
                'author' => 'Hon. Elena R. Gomez',
                'sc_code' => '0000012',
                'status' => 'Approved',
                'remarks' => 'Certified true copy transmitted to the Provincial Governor.',
                'pdf_filename' => 'Resolution_041_2026.pdf',
                'created_at' => now()->subDays(2),
            ],
            [
                'document_type' => 'Resolution',
                'document_number' => '045',
                'series_year' => '2026',
                'title' => 'A Resolution Authorizing the Procurement of Emergency Medical Supplies for Sulop Rural Health Unit',
                'author' => 'Hon. Elena R. Gomez',
                'sc_code' => '0000012',
                'status' => '2nd Reading',
                'remarks' => 'Verified via offline OCR pattern extraction (Health SC Code 0000012).',
                'pdf_filename' => 'Resolution_045_2026.pdf',
                'created_at' => now()->subMinutes(15),
            ],
        ];

        $seededRecords = [];

        foreach ($recordsData as $item) {
            $pdfFilename = $item['pdf_filename'];
            $createdAt = $item['created_at'];
            unset($item['pdf_filename'], $item['created_at']);

            if ($pdfFilename !== null) {
                $relativePath = 'documents/'.$pdfFilename;
                $pdfContent = $this->buildLegislativePdf(
                    $item['document_type'],
                    $item['document_number'],
                    $item['series_year'],
                    $item['title'],
                    $item['author'] ?? 'Sangguniang Bayan',
                    $item['sc_code'] ?? '—',
                    $item['status']
                );
                Storage::disk('public')->put($relativePath, $pdfContent);
                $fullPath = Storage::disk('public')->path($relativePath);
                $item['file_path'] = $relativePath;
                $item['file_hash'] = hash_file('sha256', $fullPath);
            } else {
                $item['file_path'] = null;
                $item['file_hash'] = null;
            }

            $record = new Record($item);
            $record->created_at = $createdAt;
            $record->updated_at = $createdAt;
            $record->save();

            $seededRecords[] = $record;
        }

        $auditEntries = [
            [
                'record_id' => $seededRecords[0]->id,
                'action' => 'Created Record',
                'actor_role' => 'SB Secretary (Encoder)',
                'document_label' => $seededRecords[0]->fullCode(),
                'details' => 'Encoded Ordinance No. 014 (S. 2026) with SHA-256 document verification.',
                'created_at' => now()->subDays(10),
            ],
            [
                'record_id' => $seededRecords[3]->id,
                'action' => 'Duplicate Detected',
                'actor_role' => 'SB Secretary (Encoder)',
                'document_label' => $seededRecords[3]->fullCode(),
                'details' => 'Exact number conflict detected against Ordinance No. 015, S. 2026; flagged as Held for Erratum.',
                'created_at' => now()->subDays(5),
            ],
            [
                'record_id' => $seededRecords[4]->id,
                'action' => 'Flagged Erratum',
                'actor_role' => 'System Administrator',
                'document_label' => $seededRecords[4]->fullCode(),
                'details' => 'Committee SC Code mismatch flagged (0000014 expected vs 0000022 encoded).',
                'created_at' => now()->subDays(4),
            ],
            [
                'record_id' => $seededRecords[6]->id,
                'action' => 'Approved Status',
                'actor_role' => 'SB Secretary (Encoder)',
                'document_label' => $seededRecords[6]->fullCode(),
                'details' => 'Resolution No. 041 marked Approved after Sangguniang Bayan plenary reading.',
                'created_at' => now()->subDays(2),
            ],
            [
                'record_id' => $seededRecords[7]->id,
                'action' => 'Uploaded Document',
                'actor_role' => 'SB Secretary (Encoder)',
                'document_label' => $seededRecords[7]->fullCode(),
                'details' => 'Uploaded Resolution_045_2026.pdf and validated SHA-256 digest & SC Code 0000012.',
                'created_at' => now()->subMinutes(15),
            ],
        ];

        foreach ($auditEntries as $entry) {
            $log = new AuditLog([
                'record_id' => $entry['record_id'],
                'action' => $entry['action'],
                'actor_role' => $entry['actor_role'],
                'document_label' => $entry['document_label'],
                'details' => $entry['details'],
                'ip_address' => '127.0.0.1',
            ]);
            $log->created_at = $entry['created_at'];
            $log->updated_at = $entry['created_at'];
            $log->save();
        }

        }

        $this->verifyAccounts();
    }

    /**
     * Verify the 3 default accounts exist and report status for localhost use.
     */
    private function verifyAccounts(): void
    {
        $emails = [
            'admin@sulop.gov.ph'     => User::ROLE_ADMIN,
            'secretariat@sulop.gov.ph' => User::ROLE_SECRETARIAT,
            'council@sulop.gov.ph'   => User::ROLE_COUNCIL,
        ];

        foreach ($emails as $email => $role) {
            $user = User::query()->where('email', $email)->first();
            if ($user) {
                $this->command->info("  OK: {$user->name} ({$email}) — {$user->roleLabel()}");
            } else {
                $this->command->error("  MISSING: {$email} — account not found");
            }
        }

        $this->command->info('Default accounts verified.');
    }

    /**
     * Build a lightweight valid PDF 1.4 legislative document for offline iframe previews.
     */
    private function buildLegislativePdf(
        string $type,
        string $number,
        string $year,
        string $title,
        string $author,
        string $scCode,
        string $status
    ): string {
        $escape = static fn (string $text): string => str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', '', $text) ?? ''
        );

        $wrappedTitle = explode("\n", wordwrap($title, 68, "\n", true));

        $lines = [
            'BT',
            '/F1 11 Tf',
            '72 740 Td',
            '('.$escape('REPUBLIC OF THE PHILIPPINES').') Tj',
            '0 -16 Td',
            '('.$escape('PROVINCE OF DAVAO DEL SUR - MUNICIPALITY OF SULOP').') Tj',
            '0 -18 Td',
            '/F2 13 Tf',
            '('.$escape('OFFICE OF THE SANGGUNIANG BAYAN').') Tj',
            '0 -28 Td',
            '/F2 12 Tf',
            '('.$escape(strtoupper("{$type} NO. {$number}, SERIES OF {$year}")).') Tj',
            '0 -24 Td',
            '/F1 11 Tf',
        ];

        foreach ($wrappedTitle as $line) {
            $lines[] = '('.$escape($line).') Tj';
            $lines[] = '0 -16 Td';
        }

        $lines[] = '0 -14 Td';
        $lines[] = '('.$escape("Sponsor / Author: {$author}").') Tj';
        $lines[] = '0 -16 Td';
        $lines[] = '('.$escape("Committee SC Code: {$scCode}").') Tj';
        $lines[] = '0 -16 Td';
        $lines[] = '('.$escape("Legislative Status: {$status}").') Tj';
        $lines[] = '0 -28 Td';
        $lines[] = '/F1 9 Tf';
        $lines[] = '('.$escape('Automated Legislative Records Management System - 100% Offline SQLite Archive').') Tj';
        $lines[] = 'ET';

        $stream = implode("\n", $lines);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        foreach ($objects as $id => $unused) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
