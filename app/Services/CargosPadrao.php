<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Empresa;
use App\Support\Permissoes;

class CargosPadrao
{
    /** Cria os cargos prontos de uma empresa nova (idempotente). */
    public static function criarPara(Empresa $empresa): void
    {
        foreach (config('permissoes.cargos') as $nome => $dados) {
            if (Cargo::daEmpresa($empresa->id)->where('nome', $nome)->exists()) {
                continue;
            }

            $cargo = new Cargo;
            $cargo->empresa_id = $empresa->id;
            $cargo->nome = $nome;
            $cargo->descricao = $dados['descricao'] ?? null;
            $cargo->administrador = $dados['administrador'] ?? false;
            $cargo->sistema = true;
            $cargo->permissoes = $dados['permissoes'] === '*' ? [] : Permissoes::filtrar($dados['permissoes']);
            $cargo->save();
        }
    }
}
