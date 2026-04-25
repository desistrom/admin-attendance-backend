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
        Schema::table('users', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('id');
            $table->string('username')->nullable()->unique()->after('code');
            $table->string('status')->default('active')->after('password');
            $table->string('user_type')->default('student')->after('status');
            $table->boolean('is_superadmin')->default(false)->after('user_type');
            $table->text('firebase_token')->nullable()->after('is_superadmin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['code', 'username', 'status', 'user_type', 'is_superadmin', 'firebase_token']);
        });
    }
};
