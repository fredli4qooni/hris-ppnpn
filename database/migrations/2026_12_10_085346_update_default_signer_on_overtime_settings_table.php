<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('overtime_settings')
            ->where(function ($query): void {
                $query->whereIn('ppk_name', ['Pak Dedi', 'Mohamad Agus Priyanto', 'MOHAMAD AGUS PRIYANTO'])
                    ->orWhereNull('ppk_name')
                    ->orWhere('ppk_name', '');
            })
            ->update([
                'ppk_name' => 'Dedi Supriadi',
                'ppk_title' => 'Kepala Subbag TU dan RT',
                'ppk_nip' => '198310262006021004',
            ]);

        DB::table('overtime_settings')
            ->where(function ($query): void {
                $query->whereIn('signer_name', ['Pak Dedi', 'Mohamad Agus Priyanto', 'MOHAMAD AGUS PRIYANTO'])
                    ->orWhereNull('signer_name')
                    ->orWhere('signer_name', '');
            })
            ->update([
                'signer_name' => 'Dedi Supriadi',
                'signer_title' => 'Kepala Subbag TU dan RT',
                'signer_nip' => '198310262006021004',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
