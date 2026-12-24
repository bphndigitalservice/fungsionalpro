<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('master_jf', 'province_id')) {
            Schema::table('master_jf', function (Blueprint $table): void {
                $table->unsignedBigInteger('province_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_jf', 'province_id')) {
            Schema::table('master_jf', function (Blueprint $table): void {
                $table->dropColumn('province_id');
            });
        }
    }
};
