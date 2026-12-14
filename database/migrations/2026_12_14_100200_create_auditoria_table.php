<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('empresa_id')->nullable()->index();
            $table->string('acao', 80)->index();
            $table->string('alvo_tipo', 80)->nullable();
            $table->unsignedBigInteger('alvo_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('dados')->nullable(); // JSON em texto: o MySQL reordena colunas JSON e quebraria o hash
            // Cada registro inclui o hash do anterior: alteracao ou remocao e detectavel.
            $table->string('hash_anterior', 64)->nullable();
            $table->string('hash', 64);
            $table->timestamp('criado_em');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
