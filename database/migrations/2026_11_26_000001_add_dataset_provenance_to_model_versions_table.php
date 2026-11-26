<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Training-data provenance for model versions (T4.5).
 *
 * Additive and reversible. Existing rows keep `dataset_source = upload` because
 * that is what they were; `dataset_checksum` and `label_counts` stay null for
 * them rather than being guessed from a file that may no longer exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('model_versions', function (Blueprint $table): void {
            $table->string('dataset_source', 16)->default('upload')->after('dataset_path')->index();
            $table->char('dataset_checksum', 64)->nullable()->after('dataset_source');
            $table->json('label_counts')->nullable()->after('dataset_checksum');
        });
    }

    public function down(): void
    {
        Schema::table('model_versions', function (Blueprint $table): void {
            $table->dropIndex(['dataset_source']);
            $table->dropColumn(['dataset_source', 'dataset_checksum', 'label_counts']);
        });
    }
};
