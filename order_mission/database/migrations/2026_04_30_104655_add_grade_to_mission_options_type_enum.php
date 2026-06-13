<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE mission_options MODIFY COLUMN type ENUM('affectation', 'destination', 'transport_method', 'mission_object', 'grade') NOT NULL");
        } else {
            // For SQLite or other drivers, drop and recreate is simpler
            // Since there is data, we use a safer approach by altering the column type to string
            Schema::table('mission_options', function ($table) {
                $table->string('type')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE mission_options MODIFY COLUMN type ENUM('affectation', 'destination', 'transport_method', 'mission_object') NOT NULL");
        } else {
            Schema::table('mission_options', function ($table) {
                // Cannot easily revert to enum on SQLite
            });
        }
    }
};
