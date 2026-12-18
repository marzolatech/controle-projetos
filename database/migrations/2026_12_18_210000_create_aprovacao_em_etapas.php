<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fluxo do projeto: mesma "etapa" = aprovam em paralelo (todos); etapas em ordem crescente = sequencial.
        Schema::create('projeto_aprovadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->unsignedTinyInteger('etapa');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('prazo_dias')->nullable();
            $table->timestamps();

            $table->unique(['projeto_id', 'user_id']);
        });

        Schema::create('projeto_votos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->unsignedTinyInteger('fase');
            $table->unsignedInteger('rodada');
            $table->unsignedTinyInteger('etapa');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('decisao', 12);
            $table->text('parecer')->nullable();
            $table->timestamp('criado_em')->useCurrent();

            $table->unique(['projeto_id', 'fase', 'rodada', 'user_id']);
        });

        Schema::table('projetos', function (Blueprint $table) {
            $table->unsignedInteger('rodada_aprovacao')->default(1);
            $table->timestamp('aprovacao_iniciada_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn(['rodada_aprovacao', 'aprovacao_iniciada_em']);
        });
        Schema::dropIfExists('projeto_votos');
        Schema::dropIfExists('projeto_aprovadores');
    }
};
