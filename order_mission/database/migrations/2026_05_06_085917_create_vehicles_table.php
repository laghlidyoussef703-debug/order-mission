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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->string('marque');
            $table->string('type')->nullable();
            $table->string('pf')->nullable();
            $table->date('date_circulation')->nullable();
            $table->string('etat')->nullable();
            $table->string('matricule')->unique();
            $table->decimal('prix_acquis', 12, 2)->nullable();
            $table->string('affectation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
