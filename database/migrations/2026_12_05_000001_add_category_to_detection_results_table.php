<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detection_results', function (Blueprint $table): void {
            // Automatic estimate, never a fact; null means "not categorized".
            $table->string('category', 32)->nullable()->index()->after('model_version');
            $table->decimal('category_score', 5, 4)->nullable()->after('category');
            $table->string('category_version', 16)->nullable()->after('category_score');
        });
    }

    public function down(): void
    {
        Schema::table('detection_results', function (Blueprint $table): void {
            $table->dropIndex(['category']);
            $table->dropColumn(['category', 'category_score', 'category_version']);
        });
    }
};
