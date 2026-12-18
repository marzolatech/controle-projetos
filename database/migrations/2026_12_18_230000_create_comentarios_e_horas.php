<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projeto_comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('tarefa_id')->nullable()->constrained('projeto_tarefas')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('texto');
            $table->json('mencionados')->nullable();
            $table->timestamps();

            $table->index(['projeto_id', 'id']);
        });

        Schema::create('projeto_horas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('tarefa_id')->nullable()->constrained('projeto_tarefas')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('data');
            $table->unsignedSmallInteger('minutos');
            $table->string('descricao', 255)->nullable();
            $table->timestamps();

            $table->index(['projeto_id', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projeto_horas');
        Schema::dropIfExists('projeto_comentarios');
    }
};
