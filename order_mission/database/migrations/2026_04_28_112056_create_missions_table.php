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
        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->string('mission_number')->unique();
            $table->string('verification_token')->unique();
            $table->string('full_name');
            $table->string('grade');
            $table->string('affectation');
            $table->string('destination');
            $table->string('transport_method');
            $table->text('mission_object');
            $table->date('document_date');
            $table->string('status')->default('valid');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('missions');
    }
};
