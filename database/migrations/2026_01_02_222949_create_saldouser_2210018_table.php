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
        if (\Schema::hasTable('saldouser_2210018')) {
            return;
        }

        Schema::create('saldouser_2210018', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('iduser_2210018')->unique();
            $table->decimal('jumlahsaldo_2210018', 15, 2)->default(0);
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
        Schema::dropIfExists('saldouser_2210018');
    }
};
