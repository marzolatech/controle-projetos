<?php

namespace App\Services;

use App\Models\Projeto;
use App\Models\ProjetoTarefa;
use App\Models\ProjetoTarefaDependencia;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Monta as linhas do Gantt (fases, tarefas e subprojetos recolhiveis), o caminho critico
 * e os conflitos de dependencia. Tudo calculado no servidor: a pagina e um SVG sem JavaScript.
 */
class Gantt
{
    private const PROFUNDIDADE_MAXIMA = 3;

    /**
     * @param  list<int>  $abertos  ids de subprojetos expandidos
     * @return array{linhas: list<array<string, mixed>>, dependencias: list<array<string, mixed>>, inicio: ?CarbonInterface, fim: ?CarbonInterface}
     */
    public static function montar(Projeto $projeto, array $abertos): array
    {
        $linhas = [];
        $dependencias = [];
        self::projeto($projeto, $abertos, 0, $linhas, $dependencias, []);

        $datas = collect($linhas)->flatMap(fn ($l) => [$l['inicio'], $l['fim'], $l['base_inicio'], $l['base_fim']])->filter();

        return [
            'linhas' => $linhas,
            'dependencias' => $dependencias,
            'inicio' => $datas->min(),
            'fim' => $datas->max(),
        ];
    }

    /**
     * Tarefas com folga zero em relacao ao fim do projeto (caminho critico, so dependencias fim-inicio).
     *
     * @param  Collection<int, ProjetoTarefa>  $tarefas
     * @param  Collection<int, ProjetoTarefaDependencia>  $deps
     * @return list<int>
     */
    public static function criticas(Collection $tarefas, Collection $deps): array
    {
        $datadas = $tarefas->filter(fn ($t) => $t->inicio && $t->fim)->keyBy('id');
        if ($datadas->isEmpty()) {
            return [];
        }
        $fimProjeto = $datadas->max(fn ($t) => $t->fim->getTimestamp());
        $dia = 86400;

        $sucessoras = [];
        foreach ($deps as $d) {
            if ($datadas->has($d->tarefa_id) && $datadas->has($d->predecessora_id)) {
                $sucessoras[$d->predecessora_id][] = [$d->tarefa_id, $d->atraso_dias];
            }
        }

        $memo = [];
        $terminoTardio = function (int $id) use (&$terminoTardio, &$memo, $sucessoras, $datadas, $fimProjeto, $dia): int {
            if (isset($memo[$id])) {
                return $memo[$id];
            }
            $memo[$id] = $fimProjeto; // protege contra ciclos inesperados
            $limite = $fimProjeto;
            foreach ($sucessoras[$id] ?? [] as [$sid, $atraso]) {
                $s = $datadas[$sid];
                $duracao = intdiv($s->fim->getTimestamp() - $s->inicio->getTimestamp(), $dia) + 1;
                $inicioTardio = $terminoTardio($sid) - ($duracao - 1) * $dia;
                $limite = min($limite, $inicioTardio - ($atraso + 1) * $dia);
            }

            return $memo[$id] = $limite;
        };

        $criticas = [];
        foreach ($datadas as $id => $t) {
            if ($terminoTardio($id) <= $t->fim->getTimestamp()) {
                $criticas[] = $id;
            }
        }

        return $criticas;
    }

    /** Uma dependencia e conflitante quando a sucessora comeca antes de predecessora + atraso. */
    public static function conflita(ProjetoTarefaDependencia $d): bool
    {
        $p = $d->predecessora;
        $s = $d->tarefa;
        if (! $p->fim || ! $s->inicio) {
            return false;
        }

        return $s->inicio->lessThan($p->fim->copy()->addDays($d->atraso_dias + 1));
    }

    /**
     * @param  list<int>  $abertos
     * @param  list<array<string, mixed>>  $linhas
     * @param  list<array<string, mixed>>  $dependencias
     * @param  list<int>  $visitados
     */
    private static function projeto(Projeto $projeto, array $abertos, int $nivel, array &$linhas, array &$dependencias, array $visitados): void
    {
        $tarefas = $projeto->tarefas()->with('responsavel')->orderBy('fase')->orderBy('inicio')->orderBy('id')->get();
        $deps = ProjetoTarefaDependencia::with(['predecessora', 'tarefa'])
            ->whereIn('tarefa_id', $tarefas->pluck('id'))->get();
        $criticas = self::criticas($tarefas, $deps);

        foreach ($tarefas->groupBy('fase') as $fase => $grupo) {
            $datadas = $grupo->filter(fn ($t) => $t->inicio && $t->fim);
            $linhas[] = self::linha([
                'tipo' => 'fase', 'nivel' => $nivel,
                'rotulo' => $fase.' · '.$projeto->nomeDaFase((int) $fase),
                'inicio' => $datadas->min('inicio'), 'fim' => $datadas->max('fim'),
            ]);
            foreach ($grupo as $t) {
                $linhas[] = self::linha([
                    'tipo' => 'tarefa', 'nivel' => $nivel + 1, 'id' => $t->id, 'rotulo' => $t->titulo,
                    'inicio' => $t->inicio, 'fim' => $t->fim, 'base_inicio' => $t->base_inicio, 'base_fim' => $t->base_fim,
                    'status' => $t->status, 'critica' => in_array($t->id, $criticas, true), 'atrasada' => $t->atrasada(),
                    'responsavel' => $t->responsavel?->name,
                ]);
            }
        }

        foreach ($deps as $d) {
            $dependencias[] = ['de' => $d->predecessora_id, 'para' => $d->tarefa_id, 'conflito' => self::conflita($d)];
        }

        if ($nivel >= self::PROFUNDIDADE_MAXIMA) {
            return;
        }
        $visitados[] = $projeto->id;
        foreach ($projeto->vinculos()->with('subprojeto')->get() as $vinculo) {
            $sub = $vinculo->subprojeto;
            if (in_array($sub->id, $visitados, true)) {
                continue;
            }
            $aberto = in_array($sub->id, $abertos, true);
            $resumo = $sub->tarefas()->whereNotNull('inicio')->whereNotNull('fim');
            $linhas[] = self::linha([
                'tipo' => 'subprojeto', 'nivel' => $nivel, 'id' => $sub->id, 'aberto' => $aberto,
                'rotulo' => $sub->codigo.' · '.$sub->nome,
                'inicio' => $resumo->min('inicio') ? Carbon::parse($resumo->min('inicio')) : $sub->inicio_previsto,
                'fim' => $resumo->max('fim') ? Carbon::parse($resumo->max('fim')) : $sub->fim_previsto,
                'url' => route('projetos.gantt', $sub),
            ]);
            if ($aberto) {
                self::projeto($sub, $abertos, $nivel + 1, $linhas, $dependencias, $visitados);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private static function linha(array $dados): array
    {
        return $dados + [
            'id' => null, 'inicio' => null, 'fim' => null, 'base_inicio' => null, 'base_fim' => null,
            'status' => null, 'critica' => false, 'atrasada' => false, 'aberto' => false, 'url' => null, 'responsavel' => null,
        ];
    }
}
