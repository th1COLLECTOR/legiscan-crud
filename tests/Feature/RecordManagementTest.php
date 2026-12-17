<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Record;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecordManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function admin(): User
    {
        return User::query()->where('email', 'admin@sulop.gov.ph')->firstOrFail();
    }

    protected function secretariat(): User
    {
        return User::query()->where('email', 'secretariat@sulop.gov.ph')->firstOrFail();
    }

    protected function council(): User
    {
        return User::query()->where('email', 'council@sulop.gov.ph')->firstOrFail();
    }

    public function test_guests_are_redirected_to_login_and_seeded_accounts_can_sign_in_and_out(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('records.rbac'))->assertRedirect(route('login'));
        session()->forget('url.intended');

        foreach (['admin@sulop.gov.ph', 'secretariat@sulop.gov.ph', 'council@sulop.gov.ph'] as $email) {
            $this->post(route('login'), [
                'email' => $email,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticated();

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_user_model_role_helpers_and_deactivated_account_blocking(): void
    {
        $admin = $this->admin();
        $secretariat = $this->secretariat();
        $council = $this->council();

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isSecretariat());
        $this->assertFalse($admin->isCouncil());

        $this->assertTrue($secretariat->isSecretariat());
        $this->assertTrue($council->isCouncil());

        $council->update(['is_active' => false]);

        $this->post(route('login'), [
            'email' => $council->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active session invalidated immediately if deactivated mid-session
        $this->actingAs($council)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_dashboard_and_all_admin_routes_render_cleanly_after_seeding(): void
    {
        Storage::fake('public');

        $record = Record::query()->firstOrFail();

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sangguniang Bayan')
            ->assertSee('Municipality of Sulop, Davao del Sur')
            ->assertSee($this->admin()->name)
            ->assertSee('Sign Out')
            ->assertDontSee('Switch Demo Role');

        $routes = [
            route('records.index'),
            route('records.create'),
            route('records.show', $record),
            route('records.edit', $record),
            route('records.duplicates'),
            route('records.reports'),
            route('records.audit'),
            route('records.rbac'),
            route('records.settings'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($this->admin())
                ->get($url)->assertOk();
        }

        $this->actingAs($this->admin())
            ->get(route('records.archive'))
            ->assertRedirect('/records');

        // Unified Documents & Archive SC Code filtering
        $this->actingAs($this->admin())
            ->get(route('records.index', ['sc_code' => '0000012']))
            ->assertOk()
            ->assertSee('Legislative Documents &amp; Archive', false)
            ->assertSee('Printable Archive Summary');

        $this->actingAs($this->admin())
            ->get(route('records.backup.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_full_crud_computes_sha256_hash_and_logs_audit_events(): void
    {
        Storage::fake('public');

        $pdf = UploadedFile::fake()->createWithContent('Ord_099_2026.pdf', '%PDF-1.4 sample content for sulop ordinance 099');
        $expectedHash = hash('sha256', '%PDF-1.4 sample content for sulop ordinance 099');

        $this->actingAs($this->admin())
            ->post(route('records.store'), [
                'document_type' => 'Ordinance',
                'document_number' => '099',
                'series_year' => '2026',
                'title' => 'An Ordinance Establishing Barangay Solar Streetlights in Sulop',
                'author' => 'Hon. Maria Santos',
                'sc_code' => '0000015',
                'status' => '1st Reading',
                'remarks' => 'Initial encoding',
                'document_file' => $pdf,
            ])->assertRedirect(route('records.index'));

        $record = Record::query()->where('document_number', '099')->firstOrFail();

        $this->assertSame($expectedHash, $record->file_hash);
        $this->assertNotNull($record->file_path);
        Storage::disk('public')->assertExists($record->file_path);

        $this->actingAs($this->admin())
            ->put(route('records.update', $record), [
                'document_type' => 'Ordinance',
                'document_number' => '099',
                'series_year' => '2026',
                'title' => 'An Ordinance Establishing Barangay Solar Streetlights in Sulop (Amended)',
                'author' => 'Hon. Maria Santos',
                'sc_code' => '0000015',
                'status' => 'Approved',
                'remarks' => 'Enacted on 3rd Reading',
            ])->assertRedirect(route('records.index'));

        $record->refresh();
        $this->assertSame('Approved', $record->status);

        $oldPath = $record->file_path;
        $this->actingAs($this->admin())
            ->delete(route('records.destroy', $record))
            ->assertRedirect(route('records.index'));

        $this->assertDatabaseMissing('records', ['id' => $record->id]);
        Storage::disk('public')->assertMissing($oldPath);
        $this->assertSame(8, AuditLog::query()->count());
    }

    public function test_duplicate_detection_blocks_and_supports_hold_erratum_and_save_anyway(): void
    {
        Storage::fake('public');

        $existingContent = '%PDF-1.4 duplicate test binary';
        $existingFile = UploadedFile::fake()->createWithContent('Res_050_2026.pdf', $existingContent);

        $this->actingAs($this->secretariat())
            ->post(route('records.store'), [
                'document_type' => 'Resolution',
                'document_number' => '050',
                'series_year' => '2026',
                'title' => 'Original Resolution 050',
                'sc_code' => '0000012',
                'status' => 'Approved',
                'document_file' => $existingFile,
            ])->assertRedirect(route('records.index'));

        // Exact number + type + year duplicate triggers duplicate_alert without saving
        $this->actingAs($this->secretariat())
            ->post(route('records.store'), [
                'document_type' => 'Resolution',
                'document_number' => '050',
                'series_year' => '2026',
                'title' => 'Conflicting Resolution 050',
                'sc_code' => '0000012',
                'status' => '1st Reading',
            ])
            ->assertRedirect(route('records.create'))
            ->assertSessionHas('duplicate_alert');

        $this->assertSame(1, Record::query()->where('document_number', '050')->count());

        // Hold (Erratum) action saves with Held for Erratum status and stays on Split-Screen Verify
        $duplicateBinary = UploadedFile::fake()->createWithContent('Res_050_copy.pdf', $existingContent);
        $this->actingAs($this->secretariat())
            ->post(route('records.store'), [
                'document_type' => 'Resolution',
                'document_number' => '051',
                'series_year' => '2026',
                'title' => 'Duplicate File Hash Resolution',
                'sc_code' => '0000012',
                'status' => '1st Reading',
                'document_file' => $duplicateBinary,
                'duplicate_action' => 'hold',
            ])->assertRedirect(route('records.create'));

        $held = Record::query()->where('document_number', '051')->firstOrFail();
        $this->assertSame('Held for Erratum', $held->status);
        $this->assertNotNull($held->file_path);

        // Staged file from duplicate redirect is also preserved when clicking Hold (Erratum) without re-selecting file
        $stagedBinary = UploadedFile::fake()->createWithContent('Res_050_staged.pdf', '%PDF-1.4 staged erratum binary');
        $redirectRes = $this->actingAs($this->secretariat())
            ->post(route('records.store'), [
                'document_type' => 'Resolution',
                'document_number' => '050',
                'series_year' => '2026',
                'title' => 'Staged Duplicate Resolution',
                'sc_code' => '0000012',
                'status' => '1st Reading',
                'document_file' => $stagedBinary,
            ])
            ->assertRedirect(route('records.create'))
            ->assertSessionHas('staged_upload');

        $stagedData = session('staged_upload');
        $this->actingAs($this->secretariat())
            ->post(route('records.store'), [
                'document_type' => 'Resolution',
                'document_number' => '052',
                'series_year' => '2026',
                'title' => 'Staged Duplicate Resolution Held',
                'sc_code' => '0000012',
                'status' => '1st Reading',
                'staged_file_path' => $stagedData['file_path'],
                'duplicate_action' => 'hold',
            ])->assertRedirect(route('records.create'));

        $heldStaged = Record::query()->where('document_number', '052')->firstOrFail();
        $this->assertSame('Held for Erratum', $heldStaged->status);
        $this->assertNotNull($heldStaged->file_path);
        Storage::disk('public')->assertExists($heldStaged->file_path);

        // Only the conflicting/held duplicate (051) should be flagged in activeAlerts, not the original (050)
        $flaggedNumbers = Record::activeAlerts()->pluck('record.document_number')->all();
        $this->assertContains('051', $flaggedNumbers);
        $this->assertNotContains('050', $flaggedNumbers);

        // Viewing & editing the held duplicate shows clear duplicate context and 2-file comparison (not the create scanner)
        $this->actingAs($this->secretariat())
            ->get(route('records.show', ['record' => $held, 'from' => 'duplicates']))
            ->assertOk()
            ->assertSee('Flagged Duplicate / Erratum Inspection')
            ->assertSee('Back to Duplicate Review');

        $this->actingAs($this->secretariat())
            ->get(route('records.edit', ['record' => $held, 'from' => 'duplicates']))
            ->assertOk()
            ->assertSee('Resolve Duplicate / Erratum')
            ->assertSee('Side-by-Side Duplicate File Comparison')
            ->assertDontSee('AUTO-ENCODE SCANNER');

        // Save Anyway action bypasses duplicate block with chosen status
        $this->actingAs($this->secretariat())
            ->post(route('records.store'), [
                'document_type' => 'Resolution',
                'document_number' => '050',
                'series_year' => '2026',
                'title' => 'Force Saved Resolution 050',
                'sc_code' => '0000012',
                'status' => '2nd Reading',
                'duplicate_action' => 'force',
            ])->assertRedirect(route('records.index'));

        $this->assertSame(2, Record::query()->where('document_number', '050')->count());

        // Live AJAX duplicate check endpoint
        $this->actingAs($this->secretariat())
            ->postJson(route('records.check-duplicate'), [
                'file_hash' => hash('sha256', $existingContent),
                'document_type' => 'Resolution',
                'document_number' => '050',
                'series_year' => '2026',
            ])
            ->assertOk()
            ->assertJson(['has_duplicate' => true]);
    }

    public function test_dashboard_stage_upload_and_search_filtering_work_correctly(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->createWithContent('scan.pdf', '%PDF-1.4 staged scan');
        $this->actingAs($this->secretariat())
            ->post(route('records.stage-upload'), [
                'document_file' => $file,
            ])
            ->assertRedirect(route('records.create'))
            ->assertSessionHas('staged_upload');

        // Filtering by search + type properly constrains both (no ungrouped orWhere leak)
        $this->actingAs($this->secretariat())
            ->get(route('dashboard', ['search' => 'Health', 'type' => 'Ordinance']))
            ->assertOk()
            ->assertDontSee('Res. No. 041');

        $this->actingAs($this->secretariat())
            ->get(route('dashboard', ['search' => 'Health', 'type' => 'Resolution']))
            ->assertOk()
            ->assertSee('Res. No. 041');
    }

    public function test_secretariat_and_council_rbac_route_middleware_enforces_403_restrictions(): void
    {
        $record = Record::query()->firstOrFail();

        // Secretariat allowed routes
        foreach ([
            route('dashboard'),
            route('records.index'),
            route('records.show', $record),
            route('records.create'),
            route('records.edit', $record),
            route('records.duplicates'),
            route('records.reports'),
        ] as $allowedUrl) {
            $this->actingAs($this->secretariat())->get($allowedUrl)->assertOk();
        }

        $this->actingAs($this->secretariat())->get(route('records.archive'))->assertRedirect('/records');

        // Secretariat blocked from admin-only modules and default delete_records
        $this->actingAs($this->secretariat())->get(route('records.audit'))->assertForbidden();
        $this->actingAs($this->secretariat())->get(route('records.rbac'))->assertForbidden();
        $this->actingAs($this->secretariat())->get(route('records.settings'))->assertForbidden();
        $this->actingAs($this->secretariat())->get(route('records.backup.export'))->assertForbidden();
        $this->actingAs($this->secretariat())->delete(route('records.destroy', $record))->assertForbidden();

        // Council Member allowed read-only routes (and restricted sidebar items + Held for Erratum hidden)
        $heldRecord = Record::query()->where('status', 'Held for Erratum')->firstOrFail();

        $this->actingAs($this->council())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Split-Screen Verify')
            ->assertDontSee('Duplicate Review')
            ->assertDontSee('Audit Trail')
            ->assertDontSee('Users &amp; Roles (RBAC)')
            ->assertDontSee('Settings &amp; Backup')
            ->assertDontSee('Held for Erratum')
            ->assertDontSee($heldRecord->title);

        $this->actingAs($this->council())
            ->get(route('records.index'))
            ->assertOk()
            ->assertDontSee('Held for Erratum')
            ->assertDontSee($heldRecord->title);

        $this->actingAs($this->council())->get(route('records.archive'))->assertRedirect('/records');

        $this->actingAs($this->council())
            ->get(route('records.reports'))
            ->assertOk()
            ->assertDontSee('Held for Erratum')
            ->assertDontSee($heldRecord->title);

        $this->actingAs($this->council())->get(route('records.show', $record))->assertOk();
        $this->actingAs($this->council())->get(route('records.show', $heldRecord))->assertForbidden();

        // Council Member strictly blocked (403) on write, duplicate, audit, rbac, settings routes
        $this->actingAs($this->council())->get(route('records.create'))->assertForbidden();
        $this->actingAs($this->council())->get(route('records.edit', $record))->assertForbidden();
        $this->actingAs($this->council())->get(route('records.duplicates'))->assertForbidden();
        $this->actingAs($this->council())->get(route('records.audit'))->assertForbidden();
        $this->actingAs($this->council())->get(route('records.rbac'))->assertForbidden();
        $this->actingAs($this->council())->get(route('records.settings'))->assertForbidden();
        $this->actingAs($this->council())->get(route('records.backup.export'))->assertForbidden();
        $this->actingAs($this->council())->post(route('records.store'), [
            'document_type' => 'Ordinance',
            'document_number' => '200',
            'series_year' => '2026',
            'title' => 'Unauthorized Ordinance',
            'status' => '1st Reading',
        ])->assertForbidden();
        $this->actingAs($this->council())->delete(route('records.destroy', $record))->assertForbidden();

        $this->assertDatabaseMissing('records', ['document_number' => '200']);
    }

    public function test_administrator_can_manage_users_and_rbac_permissions(): void
    {
        $record = Record::query()->firstOrFail();

        // Non-admin blocked from user management and RBAC mutations
        $this->actingAs($this->secretariat())
            ->post(route('rbac.users.store'), [
                'name' => 'Unauthorized User',
                'email' => 'unauth@sulop.gov.ph',
                'password' => 'secret123',
                'role' => 'council',
            ])
            ->assertForbidden();

        // Admin creates a new secretariat user
        $this->actingAs($this->admin())
            ->post(route('rbac.users.store'), [
                'name' => 'Assistant Secretary',
                'email' => 'assistant@sulop.gov.ph',
                'password' => 'secret123',
                'role' => 'secretariat',
                'is_active' => '1',
            ])
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('success');

        $created = User::query()->where('email', 'assistant@sulop.gov.ph')->firstOrFail();
        $this->assertTrue($created->isSecretariat());
        $this->assertTrue($created->is_active);

        // Admin reassigns role to council and deactivates the user
        $this->actingAs($this->admin())
            ->put(route('rbac.users.update', $created), [
                'name' => 'Assistant Councilor',
                'email' => 'assistant@sulop.gov.ph',
                'role' => 'council',
            ])
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('success');

        $created->refresh();
        $this->assertTrue($created->isCouncil());

        $this->actingAs($this->admin())
            ->patch(route('rbac.users.toggle-active', $created))
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('success');

        $created->refresh();
        $this->assertFalse($created->is_active);

        // Admin cannot deactivate or delete themselves
        $this->actingAs($this->admin())
            ->patch(route('rbac.users.toggle-active', $this->admin()))
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('error');

        $this->actingAs($this->admin())
            ->delete(route('rbac.users.destroy', $this->admin()))
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('error');

        // Admin can permanently delete another user account
        $this->actingAs($this->admin())
            ->delete(route('rbac.users.destroy', $created))
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
        $this->assertTrue($this->admin()->fresh()->is_active);

        // Admin enables delete_records for secretariat, then resets to defaults
        $this->actingAs($this->admin())
            ->post(route('records.rbac.update'), [
                'permissions' => [
                    'dashboard' => ['secretariat' => '1', 'council' => '1'],
                    'archive_view' => ['secretariat' => '1', 'council' => '1'],
                    'reports_print' => ['secretariat' => '1', 'council' => '1'],
                    'encode_upload' => ['secretariat' => '1'],
                    'split_verify' => ['secretariat' => '1'],
                    'erratum_duplicates' => ['secretariat' => '1'],
                    'delete_records' => ['secretariat' => '1'],
                ],
            ])
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('success');

        $this->actingAs($this->secretariat())
            ->delete(route('records.destroy', $record))
            ->assertRedirect(route('records.index'));
        $this->assertDatabaseMissing('records', ['id' => $record->id]);

        $this->actingAs($this->admin())
            ->post(route('records.rbac.reset'))
            ->assertRedirect(route('records.rbac'))
            ->assertSessionHas('success');
    }
}
