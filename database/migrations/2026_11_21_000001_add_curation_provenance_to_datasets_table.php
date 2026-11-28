<?php

use App\Support\CurationTextNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Provenance, deduplication and verification time for Data Kurasi (T4.1).
 *
 * Note: the `datasets` table is the admin curation catalog. It is NOT the
 * `datasets` filesystem disk, which holds CSV files for BERT training.
 *
 * Additive and reversible. The backfill is chunked and idempotent: rows that
 * already have a hash are skipped, and a pre-existing duplicate aborts the
 * migration with a report instead of deleting data (Lampiran E-6).
 */
return new class extends Migration
{
    private const CHUNK = 500;

    public function up(): void
    {
        Schema::table('datasets', function (Blueprint $table): void {
            $table->string('origin', 16)->default('manual')->after('source')->index();
            $table->foreignId('feedback_id')->nullable()->after('origin')->constrained('feedback')->nullOnDelete();
            $table->foreignId('submission_id')->nullable()->after('feedback_id')->constrained('submissions')->nullOnDelete();
            $table->char('content_hash', 64)->nullable()->after('submission_id');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });

        $this->backfillHashes();

        Schema::table('datasets', function (Blueprint $table): void {
            $table->unique('content_hash', 'datasets_content_hash_unique');
        });
    }

    public function down(): void
    {
        Schema::table('datasets', function (Blueprint $table): void {
            $table->dropUnique('datasets_content_hash_unique');
            $table->dropConstrainedForeignId('feedback_id');
            $table->dropConstrainedForeignId('submission_id');
            $table->dropIndex(['origin']);
            $table->dropColumn(['origin', 'content_hash', 'verified_at']);
        });
    }

    /**
     * Fill content_hash for existing rows, one chunk at a time.
     *
     * Duplicates are reported and the migration stops: silently deleting or
     * merging curation rows would destroy data the owner has not reviewed.
     */
    private function backfillHashes(): void
    {
        /** @var array<string, list<int>> $idsByHash */
        $idsByHash = [];

        DB::table('datasets')
            ->select('id', 'text')
            ->orderBy('id')
            ->chunk(self::CHUNK, function ($rows) use (&$idsByHash): void {
                foreach ($rows as $row) {
                    $hash = CurationTextNormalizer::hash((string) $row->text);
                    $idsByHash[$hash][] = (int) $row->id;

                    DB::table('datasets')->where('id', $row->id)->update(['content_hash' => $hash]);
                }
            });

        $conflicts = array_filter($idsByHash, fn (array $ids): bool => count($ids) > 1);

        if ($conflicts !== []) {
            $report = collect($conflicts)
                ->map(fn (array $ids, string $hash): string => $hash.' => ids '.implode(', ', $ids))
                ->implode('; ');

            throw new RuntimeException(
                'Backfill content_hash dihentikan: ditemukan duplikat lama pada tabel datasets. '
                .'Tidak ada baris yang dihapus. Laporkan ke pemilik sebelum melanjutkan. Detail: '.$report,
            );
        }
    }
};
