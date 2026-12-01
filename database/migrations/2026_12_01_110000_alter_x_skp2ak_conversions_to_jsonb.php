<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Existing installs created x_skp2ak_conversions as json; PostgreSQL cannot
     * DISTINCT rows that include json columns (verifier AK list). jsonb can.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasColumn('client_point_submissions', 'x_skp2ak_conversions')) {
            return;
        }

        DB::statement('ALTER TABLE client_point_submissions ALTER COLUMN x_skp2ak_conversions TYPE jsonb USING x_skp2ak_conversions::jsonb');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasColumn('client_point_submissions', 'x_skp2ak_conversions')) {
            return;
        }

        DB::statement('ALTER TABLE client_point_submissions ALTER COLUMN x_skp2ak_conversions TYPE json USING x_skp2ak_conversions::json');
    }
};
