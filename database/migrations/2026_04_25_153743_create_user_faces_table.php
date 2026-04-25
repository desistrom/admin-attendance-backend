<?php

// Tujuan     : Membuat tabel user_faces untuk menyimpan foto wajah referensi per user
// Caller     : php artisan migrate
// Dependensi : tabel users
// Side Effects: DDL — buat/drop tabel user_faces

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_faces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('photo_path');
            $table->boolean('is_primary')->default(false);
            $table->string('uploaded_by')->default('user'); // 'user' | 'admin'
            $table->timestamps();

            // Satu user bisa punya banyak foto, tapi hanya satu primary
            $table->index(['user_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_faces');
    }
};
