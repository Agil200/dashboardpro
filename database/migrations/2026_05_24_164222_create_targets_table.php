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
        Schema::create('targets', function (Blueprint $table) {

            $table->id();

            $table->date('tanggal');

            $table->string('week');

            $table->string('pit');

            $table->string('material');

            $table->decimal('target_daily', 15, 2)->default(0);

            $table->decimal('target_weekly', 15, 2)->default(0);

            $table->decimal('target_monthly', 15, 2)->default(0);

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
