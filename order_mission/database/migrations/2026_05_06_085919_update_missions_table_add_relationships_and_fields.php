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
        Schema::table('missions', function (Blueprint $table) {
            // Foreign keys to employees, vehicles, and self (nullable to preserve existing data)
            $table->foreignId('employee_id')->nullable()->after('verification_token')->constrained('employees')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('employee_id')->constrained('vehicles')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->after('vehicle_id')->constrained('employees')->nullOnDelete();
            $table->foreignId('parent_mission_id')->nullable()->after('driver_id')->constrained('missions')->nullOnDelete();

            // New mission fields
            $table->time('document_time')->nullable()->after('document_date');
            $table->dateTime('return_datetime')->nullable()->after('document_time');
            $table->string('requisition_number')->nullable()->after('return_datetime');
            $table->text('observations')->nullable()->after('requisition_number');
            $table->text('persons_on_board')->nullable()->after('observations');
            $table->date('return_date')->nullable()->after('persons_on_board');
            $table->string('compte_depart')->nullable()->after('return_date');
            $table->string('compte_arrivee')->nullable()->after('compte_depart');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['driver_id']);
            $table->dropForeign(['parent_mission_id']);

            $table->dropColumn([
                'employee_id',
                'vehicle_id',
                'driver_id',
                'parent_mission_id',
                'document_time',
                'return_datetime',
                'requisition_number',
                'observations',
                'persons_on_board',
                'return_date',
                'compte_depart',
                'compte_arrivee',
            ]);
        });
    }
};
