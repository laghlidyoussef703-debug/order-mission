<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'password')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('password')->nullable()->after('fonction');
            });
        }

        if (! Schema::hasColumn('employees', 'must_change_password')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->boolean('must_change_password')->default(true)->after('password');
            });
        }

        if (! Schema::hasColumn('employees', 'last_login_at')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->timestamp('last_login_at')->nullable()->after('must_change_password');
            });
        }

        DB::table('employees')
            ->whereNotNull('cin')
            ->whereNull('password')
            ->orderBy('id')
            ->each(function ($employee) {
                DB::table('employees')
                    ->where('id', $employee->id)
                    ->update([
                        'password' => Hash::make($employee->cin),
                        'must_change_password' => true,
                    ]);
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'password')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('password');
            });
        }

        if (Schema::hasColumn('employees', 'must_change_password')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('must_change_password');
            });
        }

        if (Schema::hasColumn('employees', 'last_login_at')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('last_login_at');
            });
        }
    }
};
