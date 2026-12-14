<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabela) {
            $tabela->string('funcao', 120)->nullable();
            $tabela->string('setor', 120)->nullable();
            $tabela->string('telefone', 30)->nullable();
            $tabela->date('data_nascimento')->nullable();
            $tabela->string('foto_path')->nullable();
        });

        Schema::table('empresas', function (Blueprint $tabela) {
            $tabela->string('logo_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $tabela) {
            $tabela->dropColumn(['funcao', 'setor', 'telefone', 'data_nascimento', 'foto_path']);
        });

        Schema::table('empresas', function (Blueprint $tabela) {
            $tabela->dropColumn('logo_path');
        });
    }
};
