<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_jf', function (Blueprint $table): void {
            $table->index('c_role_id', 'master_jf_c_role_id_index');
            $table->index('status', 'master_jf_status_index');
            $table->index('status_kepegawaian', 'master_jf_status_kepegawaian_index');
            $table->index('reg_grade_id', 'master_jf_reg_grade_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('master_jf', function (Blueprint $table): void {
            $table->dropIndex('master_jf_c_role_id_index');
            $table->dropIndex('master_jf_status_index');
            $table->dropIndex('master_jf_status_kepegawaian_index');
            $table->dropIndex('master_jf_reg_grade_id_index');
        });
    }
};
