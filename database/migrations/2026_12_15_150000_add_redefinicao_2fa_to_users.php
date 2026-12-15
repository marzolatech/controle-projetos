<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // O administrador pediu para redefinir tambem o autenticador: so acontece quando
            // a pessoa usa o link do e-mail e define a nova senha.
            $table->boolean('redefinir_2fa_pendente')->default(false)->after('ativo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('redefinir_2fa_pendente');
        });
    }
};
