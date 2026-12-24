<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('client_grades', 'client_id')) {
            Schema::table('client_grades', function (Blueprint $table): void {
                $table->foreignUlid('client_id')->nullable()->index();
            });
        }

        if (! Schema::hasColumn('client_positions', 'client_id') || ! Schema::hasColumn('client_positions', 'c_role_id')) {
            Schema::table('client_positions', function (Blueprint $table): void {
                if (! Schema::hasColumn('client_positions', 'client_id')) {
                    $table->foreignUlid('client_id')->nullable()->index();
                }
                if (! Schema::hasColumn('client_positions', 'c_role_id')) {
                    $table->unsignedBigInteger('c_role_id')->nullable()->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('client_grades', 'client_id')) {
            Schema::table('client_grades', function (Blueprint $table): void {
                $table->dropColumn('client_id');
            });
        }

        Schema::table('client_positions', function (Blueprint $table): void {
            if (Schema::hasColumn('client_positions', 'client_id')) {
                $table->dropColumn('client_id');
            }
            if (Schema::hasColumn('client_positions', 'c_role_id')) {
                $table->dropColumn('c_role_id');
            }
        });
    }
};
