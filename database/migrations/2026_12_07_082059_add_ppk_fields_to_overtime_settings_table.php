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
        Schema::table('overtime_settings', function (Blueprint $table) {
            $table->string('ppk_name')->default('Pak Dedi')->after('signer_nip');
            $table->string('ppk_title')->default('Pejabat Pembuat Komitmen (PPK)')->after('ppk_name');
            $table->string('ppk_nip')->nullable()->default('196908021989121002')->after('ppk_title');
            $table->string('spk_number')->default('SPK-20/WPB.08/PPK/2025')->after('ppk_nip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('overtime_settings', function (Blueprint $table) {
            $table->dropColumn([
                'ppk_name',
                'ppk_title',
                'ppk_nip',
                'spk_number',
            ]);
        });
    }
};
