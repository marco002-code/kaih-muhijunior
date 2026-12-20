<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_number', 64)->nullable()->unique()->after('email');
            $table->string('sso_username', 100)->nullable()->index()->after('identity_number');
            $table->string('role', 32)->default('siswa')->after('password');
            $table->json('roles')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('roles');
            $table->json('metadata')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'identity_number',
                'sso_username',
                'role',
                'roles',
                'is_active',
                'metadata',
            ]);
        });
    }
};
