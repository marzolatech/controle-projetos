<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Isolamento entre empresas por padrao: com usuario logado, so enxerga a propria empresa;
 * administrador do sistema (sem empresa) nao enxerga dados de projeto. Fora de requisicao
 * autenticada (console, verificacoes) nao filtra.
 */
class EscopoEmpresa implements Scope
{
    public function apply(Builder $consulta, Model $modelo): void
    {
        $usuario = auth()->user();

        if ($usuario === null) {
            return;
        }

        if ($usuario->empresa_id === null) {
            $consulta->whereRaw('1 = 0');

            return;
        }

        $consulta->where($modelo->qualifyColumn('empresa_id'), $usuario->empresa_id);
    }
}
