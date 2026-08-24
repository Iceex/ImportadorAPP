<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('pais')->nullable();
            $table->foreignId('import_id')->nullable()->constrained('imports')->nullOnDelete();
            $table->unsignedInteger('source_row')->nullable();
            $table->timestamps();

            $table->index('nombre');
            $table->index('apellido');
            $table->index('pais');
            $table->index(['import_id', 'source_row']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
