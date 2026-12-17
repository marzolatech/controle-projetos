<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projeto_itens', function (Blueprint $table) {
            $table->boolean('entregavel')->default(false)->after('item_id');
        });

        Schema::create('projeto_vinculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->foreignId('subprojeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->unsignedTinyInteger('para_fase_pai');
            $table->unsignedTinyInteger('fase_exigida');
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['projeto_id', 'subprojeto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projeto_vinculos');
        Schema::table('projeto_itens', function (Blueprint $table) {
            $table->dropColumn('entregavel');
        });
    }
};
