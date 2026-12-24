<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE clients ALTER COLUMN is_verified DROP DEFAULT, ALTER COLUMN is_verified TYPE smallint USING (CASE WHEN is_verified THEN 1 ELSE 0 END), ALTER COLUMN is_verified SET DEFAULT 0');

            return;
        }

        Schema::table('clients', function (Blueprint $table): void {
            $table->smallInteger('is_verified')->default(0)->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE clients ALTER COLUMN is_verified DROP DEFAULT, ALTER COLUMN is_verified TYPE boolean USING (is_verified = 1), ALTER COLUMN is_verified SET DEFAULT false');

            return;
        }

        Schema::table('clients', function (Blueprint $table): void {
            $table->boolean('is_verified')->default(false)->change();
        });
    }
};
