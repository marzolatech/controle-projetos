<?php

namespace App\Services;

use App\Models\Sequencia;
use Illuminate\Support\Facades\DB;

class Sequencias
{
    /** Proximo codigo da empresa, ex.: IT-000123. Nunca repete nem reaproveita. */
    public static function proximo(int $empresaId, string $tipo): string
    {
        return DB::transaction(function () use ($empresaId, $tipo) {
            $sequencia = Sequencia::where('empresa_id', $empresaId)->where('tipo', $tipo)->lockForUpdate()->first();

            if (! $sequencia) {
                $sequencia = new Sequencia;
                $sequencia->empresa_id = $empresaId;
                $sequencia->tipo = $tipo;
                $sequencia->prefixo = config("engenharia.prefixos.{$tipo}", strtoupper(substr($tipo, 0, 3)));
                $sequencia->ultimo = 0;
                $sequencia->save();
            }

            $sequencia->ultimo++;
            $sequencia->save();

            return sprintf('%s-%06d', $sequencia->prefixo, $sequencia->ultimo);
        });
    }
}
