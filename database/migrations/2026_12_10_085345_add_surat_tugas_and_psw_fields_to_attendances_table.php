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
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('duty_letter_number', 120)->nullable()->after('notes');
            $table->string('duty_letter_path', 255)->nullable()->after('duty_letter_number');
            $table->foreignId('duty_letter_uploaded_by')
                ->nullable()
                ->after('duty_letter_path')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('psw_category', 20)->default('NONE')->after('tl_category');
            $table->decimal('psw_deduction_percentage', 5, 2)->default(0.00)->after('deduction_percentage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duty_letter_uploaded_by');
            $table->dropColumn([
                'duty_letter_number',
                'duty_letter_path',
                'psw_category',
                'psw_deduction_percentage',
            ]);
        });
    }
};
