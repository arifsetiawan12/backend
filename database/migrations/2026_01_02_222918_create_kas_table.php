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
        // Table already exists, skip creation
        if (\Schema::hasTable('kas_2210018')) {
            return;
        }

        Schema::create('kas_2210018', function (Blueprint $table) {
            $table->string('notrans_2210018')->primary();
            $table->date('tanggal_2210018');
            $table->decimal('jumlahuang_2210018', 15, 2);
            $table->string('keterangan_2210018', 255);
            $table->enum('jenis_2210018', ['masuk', 'keluar']);
            $table->unsignedBigInteger('iduser_2210018');
            $table->timestamps();

            $table->foreign('iduser_2210018')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kas_2210018');
    }
};
