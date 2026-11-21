<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Dataset;
use App\Models\Feedback;
use App\Models\Submission;
use App\Models\User;
use App\Support\CurationTextNormalizer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** T4.1: the curation table carries provenance, a content hash and verification time. */
class DatasetSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_curation_columns_are_additive_and_reversible(): void
    {
        foreach (['origin', 'feedback_id', 'submission_id', 'content_hash', 'verified_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('datasets', $column), "datasets.{$column} must exist");
        }

        $migration = require database_path('migrations/2026_11_21_000001_add_curation_provenance_to_datasets_table.php');
        $migration->down();

        foreach (['origin', 'feedback_id', 'submission_id', 'content_hash', 'verified_at'] as $column) {
            $this->assertFalse(Schema::hasColumn('datasets', $column), "datasets.{$column} must be dropped");
        }
        // Existing data columns survive the rollback untouched.
        foreach (['text', 'label', 'source', 'verified_by'] as $column) {
            $this->assertTrue(Schema::hasColumn('datasets', $column), "datasets.{$column} must survive");
        }

        $migration->up();

        $this->assertTrue(Schema::hasColumn('datasets', 'content_hash'));
    }

    public function test_origin_defaults_to_manual_and_accepts_only_known_values(): void
    {
        $dataset = Dataset::factory()->create();
        $this->assertSame('manual', $dataset->fresh()->origin);

        foreach (['manual', 'import', 'feedback'] as $origin) {
            $dataset->forceFill(['origin' => $origin])->save();
            $this->assertSame($origin, $dataset->fresh()->origin);
        }
    }

    public function test_content_hash_is_stable_across_equivalent_text(): void
    {
        $canonical = Dataset::factory()->create(['text' => 'Klaim yang sama untuk diuji.']);

        $variants = [
            'Klaim yang sama untuk diuji.',
            '  Klaim yang sama untuk diuji.  ',
            'KLAIM YANG SAMA UNTUK DIUJI.',
            "Klaim   yang\tsama\nuntuk diuji.",
            "Klaim yang sama untuk diuji.\u{200B}",
        ];

        foreach ($variants as $variant) {
            $this->assertSame($canonical->content_hash, CurationTextNormalizer::hash($variant), 'variant: '.json_encode($variant));
        }
    }

    public function test_content_hash_normalizes_unicode_compatibility_characters(): void
    {
        // Full-width letters and the ﬁ ligature are compatibility equivalents.
        $this->assertSame(
            CurationTextNormalizer::hash('Klaim resmi'),
            CurationTextNormalizer::hash('Ｋｌａｉｍ resmi'),
        );
        $this->assertSame(
            CurationTextNormalizer::hash('financial'),
            CurationTextNormalizer::hash('ﬁnancial'),
        );
    }

    public function test_hash_is_written_on_save_and_updated_when_text_changes(): void
    {
        $dataset = Dataset::factory()->create(['text' => 'Teks awal kurasi.']);
        $this->assertSame(CurationTextNormalizer::hash('Teks awal kurasi.'), $dataset->content_hash);

        $dataset->update(['text' => 'Teks yang sudah diubah.']);
        $this->assertSame(CurationTextNormalizer::hash('Teks yang sudah diubah.'), $dataset->fresh()->content_hash);
    }

    public function test_duplicate_content_is_rejected_by_the_unique_index(): void
    {
        Dataset::factory()->create(['text' => 'Baris kurasi yang unik.']);

        $this->expectException(QueryException::class);
        Dataset::factory()->create(['text' => '  BARIS   kurasi yang unik. ']);
    }

    public function test_trainable_scope_matches_the_documented_contract(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $trainableValid = Dataset::factory()->create(['label' => 'valid', 'verified_by' => $admin->id]);
        $trainableHoax = Dataset::factory()->create(['label' => 'hoax', 'verified_by' => $admin->id]);
        $unverified = Dataset::factory()->create(['label' => 'valid', 'verified_by' => null]);
        $ambiguous = Dataset::factory()->create(['label' => 'meragukan', 'verified_by' => $admin->id]);

        $ids = Dataset::query()->trainable()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$trainableValid->id, $trainableHoax->id], $ids);
        $this->assertNotContains($unverified->id, $ids);
        $this->assertNotContains($ambiguous->id, $ids, 'meragukan is never exported for training');
    }

    public function test_needs_verification_scope_lists_only_unverified_rows(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $pending = Dataset::factory()->create(['verified_by' => null]);
        $done = Dataset::factory()->create(['verified_by' => $admin->id]);

        $ids = Dataset::query()->needsVerification()->pluck('id')->all();

        $this->assertSame([$pending->id], $ids);
        $this->assertNotContains($done->id, $ids);
    }

    public function test_verification_timestamp_is_filled_when_a_verifier_is_assigned(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dataset = Dataset::factory()->create(['verified_by' => null]);
        $this->assertNull($dataset->verified_at);

        $dataset->update(['verified_by' => $admin->id]);
        $this->assertNotNull($dataset->fresh()->verified_at);

        $dataset->update(['verified_by' => null]);
        $this->assertNull($dataset->fresh()->verified_at, 'clearing the verifier clears the timestamp');
    }

    public function test_feedback_and_submission_links_null_on_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $submission = Submission::factory()->create();
        $feedback = Feedback::factory()->create(['submission_id' => $submission->id]);

        $dataset = Dataset::factory()->create([
            'origin' => 'feedback',
            'verified_by' => $admin->id,
            'feedback_id' => $feedback->id,
            'submission_id' => $submission->id,
        ]);

        $feedback->delete();
        $this->assertNull($dataset->fresh()->feedback_id, 'deleting feedback must not delete curation data');

        $submission->delete();
        $this->assertNull($dataset->fresh()->submission_id);
        $this->assertDatabaseHas('datasets', ['id' => $dataset->id]);
    }

    public function test_admin_verifier_invariant_survives_the_new_columns(): void
    {
        $regular = User::factory()->create(['is_admin' => false]);

        $this->expectException(ValidationException::class);
        Dataset::factory()->create(['verified_by' => $regular->id]);
    }

    public function test_backfill_stops_and_reports_when_legacy_rows_duplicate(): void
    {
        // Reproduce the pre-migration shape: no provenance columns, no hash.
        Schema::table('datasets', function ($table): void {
            $table->dropUnique('datasets_content_hash_unique');
            $table->dropConstrainedForeignId('feedback_id');
            $table->dropConstrainedForeignId('submission_id');
            $table->dropIndex(['origin']);
            $table->dropColumn(['origin', 'content_hash', 'verified_at']);
        });

        DB::table('datasets')->insert([
            ['text' => 'Klaim duplikat lama.', 'label' => 'valid', 'source' => 'A', 'created_at' => now(), 'updated_at' => now()],
            ['text' => '  KLAIM   duplikat lama. ', 'label' => 'hoax', 'source' => 'B', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $migration = require database_path('migrations/2026_11_21_000001_add_curation_provenance_to_datasets_table.php');

        try {
            $migration->up();
            $this->fail('A duplicate backfill must abort instead of merging rows.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('duplikat lama', $exception->getMessage());
            $this->assertStringContainsString('Tidak ada baris yang dihapus', $exception->getMessage());
        }

        $this->assertSame(2, DB::table('datasets')->count(), 'no curation row may be deleted automatically');
    }

    public function test_audit_log_allowlist_keeps_provenance_but_never_the_text_or_hash(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dataset = Dataset::factory()->create(['verified_by' => null]);
        $this->actingAs($admin);
        app('request')->server->set('REQUEST_URI', '/admin/datasets');

        AdminLog::query()->delete();
        $dataset->update(['origin' => 'import', 'verified_by' => $admin->id]);

        $log = AdminLog::query()->latest('id')->firstOrFail();
        $changes = $log->metadata['changes'];

        $this->assertSame('import', $changes['origin']);
        $this->assertSame($admin->id, $changes['verified_by']);
        $this->assertArrayNotHasKey('text', $changes);
        $this->assertStringNotContainsString($dataset->content_hash, json_encode($log->metadata, JSON_THROW_ON_ERROR));
    }
}
