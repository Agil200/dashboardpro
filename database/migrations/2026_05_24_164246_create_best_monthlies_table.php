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
        Schema::create('best_monthlies', function (Blueprint $table) {

            $table->id();

            $table->string('kategori');

            $table->string('nama');

            $table->string('jabatan');

            $table->string('foto')->nullable();

            $table->decimal('nilai', 10, 2)->default(0);

            $table->string('satuan');

            $table->string('pit');

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('best_monthlies');
    }
};