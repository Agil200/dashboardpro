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
        Schema::create('dashboard_snapshots', function (Blueprint $table) {

            $table->id();

            $table->date('tanggal');

            $table->string('shift');

            $table->decimal('ob_actual', 15, 2)->default(0);

            $table->decimal('ob_target', 15, 2)->default(0);

            $table->decimal('coal_actual', 15, 2)->default(0);

            $table->decimal('coal_target', 15, 2)->default(0);

            $table->decimal('achievement_ob', 10, 2)->default(0);

            $table->decimal('achievement_coal', 10, 2)->default(0);

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboard_snapshots');
    }
};
