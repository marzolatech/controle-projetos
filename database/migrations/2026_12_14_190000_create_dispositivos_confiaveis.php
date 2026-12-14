<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositivos_confiaveis', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('user_id')->constrained()->cascadeOnDelete();
            $tabela->char('token_hash', 64)->unique(); // so o hash fica no banco
            $tabela->string('nome', 120);
            $tabela->timestamp('ultimo_uso_em')->nullable();
            $tabela->timestamp('expira_em');
            $tabela->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositivos_confiaveis');
    }
};
