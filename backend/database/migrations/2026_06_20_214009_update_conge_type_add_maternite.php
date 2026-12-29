<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE conges
            MODIFY COLUMN type ENUM(
                'annuel',
                'maladie',
                'maternite',
                'exceptionnel'
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE conges
            MODIFY COLUMN type ENUM(
                'annuel',
                'maladie',
                'exceptionnel'
            )
        ");
    }
};