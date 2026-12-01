<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('client_point_submissions', function (Blueprint $table) {
            // jsonb: PostgreSQL DISTINCT/equality on verifier list queries; json has no = operator.
            $table->jsonb('x_skp2ak_conversions')->nullable()->after('x_skp2ak_point');
        });

        \App\Support\Skp2akConversions::backfillAll();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('client_point_submissions', function (Blueprint $table) {
            $table->dropColumn('x_skp2ak_conversions');
        });
    }
};