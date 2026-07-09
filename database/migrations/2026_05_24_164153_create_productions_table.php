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
    Schema::create('productions', function (Blueprint $table) {
        $table->id();

        $table->date('date')->index();

        $table->string('shift')->index();

        $table->string('pit')->index();

        $table->string('fleet')->nullable();

        $table->string('unit')->nullable()->index();

        $table->string('category')->index();
        // OB / COAL

        $table->integer('hour');

        $table->decimal('actual', 15, 2)->default(0);

        $table->decimal('target', 15, 2)->default(0);

        $table->decimal('achievement', 8, 2)->default(0);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productions');
    }
};