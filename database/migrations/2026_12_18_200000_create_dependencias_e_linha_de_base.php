<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projeto_tarefa_dependencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('tarefa_id')->constrained('projeto_tarefas')->cascadeOnDelete();
            $table->foreignId('predecessora_id')->constrained('projeto_tarefas')->cascadeOnDelete();
            $table->integer('atraso_dias')->default(0);
            $table->timestamps();

            $table->unique(['tarefa_id', 'predecessora_id']);
        });

        Schema::table('projeto_tarefas', function (Blueprint $table) {
            $table->date('base_inicio')->nullable();
            $table->date('base_fim')->nullable();
        });

        Schema::table('projetos', function (Blueprint $table) {
            $table->timestamp('linha_de_base_em')->nullable();
            $table->foreignId('linha_de_base_por')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('linha_de_base_por');
            $table->dropColumn('linha_de_base_em');
        });
        Schema::table('projeto_tarefas', function (Blueprint $table) {
            $table->dropColumn(['base_inicio', 'base_fim']);
        });
        Schema::dropIfExists('projeto_tarefa_dependencias');
    }
};
