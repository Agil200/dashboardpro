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
        Schema::create('payloads', function (Blueprint $table) {

            $table->id();

            $table->date('tanggal');

            $table->string('shift');

            $table->string('fleet');

            $table->integer('jam');

            $table->decimal('payload_gl', 10, 2)->default(0);

            $table->decimal('payload_ccr', 10, 2)->default(0);

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payloads');
    }
};
