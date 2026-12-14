<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sequencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->string('prefixo', 10);
            $table->unsignedBigInteger('ultimo')->default(0);
            $table->timestamps();

            $table->unique(['empresa_id', 'tipo']);
        });

        Schema::create('projetos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('codigo', 40);
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->foreignId('responsavel_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('fase_atual')->default(0);
            $table->date('inicio_previsto')->nullable();
            $table->date('fim_previsto')->nullable();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('projeto_portoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->unsignedTinyInteger('de_fase');
            $table->unsignedTinyInteger('para_fase');
            $table->string('decisao', 20); // aprovado | devolvido
            $table->text('parecer')->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('criado_em');
        });

        Schema::create('itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('codigo', 40);
            $table->string('descricao');
            $table->string('tipo', 30);
            $table->string('unidade', 10)->default('un');
            $table->string('controle', 10)->default('nenhum');
            $table->string('fabricante')->nullable();
            $table->string('codigo_fabricante', 80)->nullable();
            $table->text('observacoes')->nullable();
            $table->text('perfis')->nullable(); // JSON: chaves de config/perfis.php
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('projeto_itens', function (Blueprint $table) {
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('itens')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['projeto_id', 'item_id']);
        });

        Schema::create('item_revisoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('itens')->cascadeOnDelete();
            $table->string('revisao', 3);
            $table->string('status', 20)->default('rascunho');
            $table->text('descricao_mudanca')->nullable();
            $table->text('dados_tecnicos')->nullable(); // JSON
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ultimo_editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('enviado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('enviado_em')->nullable();
            $table->foreignId('liberado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('liberado_em')->nullable();
            $table->string('hash_conteudo', 64)->nullable();
            $table->text('controles_vigentes')->nullable(); // JSON: regras em vigor na liberacao
            $table->timestamp('obsoletada_em')->nullable();
            $table->timestamps();

            $table->unique(['item_id', 'revisao']);
            $table->index(['empresa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_revisoes');
        Schema::dropIfExists('projeto_itens');
        Schema::dropIfExists('itens');
        Schema::dropIfExists('projeto_portoes');
        Schema::dropIfExists('projetos');
        Schema::dropIfExists('sequencias');
    }
};
