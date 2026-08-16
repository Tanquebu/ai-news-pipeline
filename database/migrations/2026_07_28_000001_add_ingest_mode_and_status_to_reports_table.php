<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('ingest_mode')->default('manual')->after('source_ai');
            $table->string('status')->default('pre_approved')->after('ingest_mode');
        });

        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_ingest_mode_check CHECK (ingest_mode IN ('manual','automated'))");
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_status_check CHECK (status IN ('pre_approved','pending_review','approved'))");
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['ingest_mode', 'status']);
        });
    }
};
