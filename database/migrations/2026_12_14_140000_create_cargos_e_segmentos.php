<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->string('descricao')->nullable();
            $table->boolean('administrador')->default(false);
            $table->boolean('sistema')->default(false);
            $table->text('permissoes')->nullable(); // lista JSON de codigos "area.acao"
            $table->timestamps();

            $table->unique(['empresa_id', 'nome']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('cargo_id')->nullable()->after('empresa_id')->constrained('cargos')->restrictOnDelete();
            $table->text('permissoes_ajustes')->nullable(); // JSON {"area.acao": true|false}
        });

        Schema::table('convites', function (Blueprint $table) {
            $table->foreignId('cargo_id')->nullable()->after('empresa_id')->constrained('cargos')->restrictOnDelete();
        });

        Schema::create('empresa_segmentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('segmento', 60);
            $table->string('modo', 20);
            $table->foreignId('alterado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('justificativa')->nullable();
            $table->timestamps();

            $table->unique(['empresa_id', 'segmento']);
        });

        $this->preencherEmpresasExistentes();
    }

    /** Empresas ja cadastradas ganham os cargos prontos; o usuario mais antigo vira administrador. */
    private function preencherEmpresasExistentes(): void
    {
        $agora = now();

        foreach (DB::table('empresas')->pluck('id') as $empresaId) {
            $ids = [];
            foreach (config('permissoes.cargos') as $nome => $dados) {
                $ids[$nome] = DB::table('cargos')->insertGetId([
                    'empresa_id' => $empresaId,
                    'nome' => $nome,
                    'descricao' => $dados['descricao'] ?? null,
                    'administrador' => $dados['administrador'] ?? false,
                    'sistema' => true,
                    'permissoes' => $dados['permissoes'] === '*' ? json_encode([]) : json_encode($dados['permissoes']),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
            }

            $usuarios = DB::table('users')->where('empresa_id', $empresaId)->orderBy('id')->pluck('id');
            foreach ($usuarios as $indice => $usuarioId) {
                DB::table('users')->where('id', $usuarioId)->update([
                    'cargo_id' => $indice === 0 ? $ids['Administrador da empresa'] : $ids['Leitor'],
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa_segmentos');

        Schema::table('convites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cargo_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cargo_id');
            $table->dropColumn('permissoes_ajustes');
        });

        Schema::dropIfExists('cargos');
    }
};
