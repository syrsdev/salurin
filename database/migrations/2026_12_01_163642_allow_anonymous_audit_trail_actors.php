<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('audit_trail', function (Blueprint $table) {
            $table->dropForeign(['id_pengguna']);
            $table->foreignId('id_pengguna')->nullable()->change();
            $table->foreign('id_pengguna')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('audit_trail')->whereNull('id_pengguna')->exists()) {
            throw new RuntimeException(
                'Audit trail rows from public reports must be retained; this migration cannot be rolled back while they exist.'
            );
        }

        Schema::table('audit_trail', function (Blueprint $table) {
            $table->dropForeign(['id_pengguna']);
            $table->foreignId('id_pengguna')->nullable(false)->change();
            $table->foreign('id_pengguna')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }
};
