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
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_wilayah')
                ->nullable()
                ->constrained('wilayah')
                ->restrictOnDelete();
            $table->string('pertanyaan', 500);
            $table->text('jawaban')->nullable();
            $table->string('sumber', 20)->default('staf');
            $table->string('status', 30)->default('draft');
            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('dijawab_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('ditinjau_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('catatan_admin')->nullable();
            $table->timestamp('diterbitkan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'id_wilayah']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
