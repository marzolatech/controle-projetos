<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estrutura_linhas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('revisao_id')->constrained('item_revisoes')->cascadeOnDelete();
            $table->foreignId('item_filho_id')->constrained('itens')->restrictOnDelete();
            // Letra da revisao do filho, fixada na liberacao do pai (ate la acompanha a vigente).
            $table->string('revisao_filha', 2)->nullable();
            $table->decimal('quantidade', 14, 4)->nullable();
            $table->string('balao', 20)->nullable();
            $table->string('observacao', 500)->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['revisao_id', 'item_filho_id']);
            $table->index(['empresa_id', 'item_filho_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estrutura_linhas');
    }
};
