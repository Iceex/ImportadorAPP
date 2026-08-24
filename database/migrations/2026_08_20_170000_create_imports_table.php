<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->string('archivo');
            $table->string('estado')->default('pending');
            $table->unsignedInteger('filas')->default(0);
            $table->unsignedInteger('procesados')->default(0);
            $table->unsignedInteger('fallidos')->default(0);
            $table->unsignedInteger('duplicados')->default(0);
            $table->unsignedBigInteger('cursor_offset')->default(0);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
    }
};
