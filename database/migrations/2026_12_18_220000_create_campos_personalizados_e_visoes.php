<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campos_projeto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->string('tipo', 12);
            $table->json('opcoes')->nullable();
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['empresa_id', 'nome']);
        });

        Schema::create('projeto_campo_valores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('campo_id')->constrained('campos_projeto')->cascadeOnDelete();
            $table->string('valor', 500);
            $table->timestamps();

            $table->unique(['projeto_id', 'campo_id']);
        });

        Schema::create('visoes_projeto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nome', 60);
            $table->json('filtros');
            $table->boolean('compartilhada')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visoes_projeto');
        Schema::dropIfExists('projeto_campo_valores');
        Schema::dropIfExists('campos_projeto');
    }
};
