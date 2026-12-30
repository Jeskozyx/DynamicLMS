<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // shortcut: role column serves local dev until Spatie RBAC is added in Gelombang 3
            $table->string('role', 32)->default('student')->after('email')->index();
            $table->string('student_code', 32)->nullable()->unique()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['student_code']);
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'student_code']);
        });
    }
};
