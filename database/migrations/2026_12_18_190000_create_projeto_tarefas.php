<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projeto_tarefas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->unsignedTinyInteger('fase');
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->string('status', 20)->default('a_fazer');
            $table->foreignId('responsavel_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('inicio')->nullable();
            $table->date('fim')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['projeto_id', 'status', 'ordem']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projeto_tarefas');
    }
};
