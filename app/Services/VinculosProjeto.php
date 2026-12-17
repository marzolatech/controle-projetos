<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\ProjetoVinculo;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Vinculos entre projetos (subprojetos): criacao sem ciclo e pendencias que seguram o portao do pai. */
class VinculosProjeto
{
    public static function vincular(Projeto $pai, Projeto $sub, int $paraFasePai, int $faseExigida, User $por): ProjetoVinculo
    {
        if ($pai->is($sub)) {
            self::falhar('Um projeto não pode ser subprojeto dele mesmo.');
        }
        if (ProjetoVinculo::where('projeto_id', $pai->id)->where('subprojeto_id', $sub->id)->exists()) {
            self::falhar('Este subprojeto já está vinculado.');
        }
        if (self::alcanca($sub->id, $pai->id)) {
            self::falhar('O vínculo criaria um ciclo: o subprojeto já depende deste projeto, direta ou indiretamente.');
        }

        $vinculo = new ProjetoVinculo(['para_fase_pai' => $paraFasePai, 'fase_exigida' => $faseExigida]);
        $vinculo->empresa_id = $pai->empresa_id;
        $vinculo->projeto_id = $pai->id;
        $vinculo->subprojeto_id = $sub->id;
        $vinculo->criado_por = $por->id;
        $vinculo->save();

        Auditoria::registrar('projeto_vinculado', $pai, [
            'projeto' => $pai->codigo,
            'subprojeto' => $sub->codigo,
            'para_fase_pai' => $paraFasePai,
            'fase_exigida' => $faseExigida,
        ]);

        return $vinculo;
    }

    /** @return list<string> subprojetos que ainda seguram a entrada do pai na fase $paraFase */
    public static function pendencias(Projeto $pai, int $paraFase): array
    {
        $fases = config('engenharia.fases');

        return ProjetoVinculo::with('subprojeto')
            ->where('projeto_id', $pai->id)
            ->where('para_fase_pai', $paraFase)
            ->get()
            ->reject(fn (ProjetoVinculo $v) => $v->atendido())
            ->map(fn (ProjetoVinculo $v) => sprintf(
                '%s (%s) está em "%s"; exigido "%s"',
                $v->subprojeto->codigo,
                $v->subprojeto->nome,
                $fases[$v->subprojeto->fase_atual] ?? '-',
                $fases[$v->fase_exigida] ?? '-',
            ))
            ->values()
            ->all();
    }

    /** True se, seguindo os vinculos a partir de $origem (pai -> subprojeto), chega-se a $destino. */
    private static function alcanca(int $origem, int $destino): bool
    {
        $visitados = [];
        $fila = [$origem];

        while ($fila) {
            $atual = array_shift($fila);
            if ($atual === $destino) {
                return true;
            }
            if (isset($visitados[$atual])) {
                continue;
            }
            $visitados[$atual] = true;
            foreach (ProjetoVinculo::where('projeto_id', $atual)->pluck('subprojeto_id') as $proximo) {
                $fila[] = (int) $proximo;
            }
        }

        return false;
    }

    private static function falhar(string $mensagem): never
    {
        throw ValidationException::withMessages(['vinculo' => $mensagem]);
    }
}
