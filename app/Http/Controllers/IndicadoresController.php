<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\ProjetoAprovador;
use App\Models\ProjetoHora;
use App\Models\ProjetoTarefa;
use App\Services\AprovacaoEtapas;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Painel de indicadores dos projetos da empresa. */
class IndicadoresController extends Controller
{
    public function index(Request $request): View
    {
        $projetos = Projeto::with('responsavel')->get();
        $fases = collect(config('engenharia.fases'))->map(fn ($nome, $n) => ['rotulo' => Projeto::rotuloDaFase((int) $n), 'valor' => $projetos->where('fase_atual', $n)->count()])->values();

        $tarefas = ProjetoTarefa::with('projeto')->get();
        $status = collect(config('engenharia.tarefa_status'))->map(fn ($rotulo, $chave) => ['chave' => $chave, 'rotulo' => $rotulo, 'valor' => $tarefas->where('status', $chave)->count()])->values();
        $atrasadas = $tarefas->filter->atrasada()->sortBy('fim')->values();

        $pendentes = collect();
        foreach (Projeto::whereIn('id', ProjetoAprovador::distinct()->pluck('projeto_id'))->get() as $p) {
            if ($p->fase_atual >= Projeto::FASE_MAXIMA) {
                continue;
            }
            foreach (AprovacaoEtapas::pendentes($p) as $a) {
                $prazo = AprovacaoEtapas::prazoDe($p, $a);
                $pendentes->push(['projeto' => $p, 'pessoa' => $a->usuario->name, 'minha' => $a->user_id === $request->user()->id, 'atrasada' => $prazo?->isPast() ?? false]);
            }
        }

        $horas = ProjetoHora::with('projeto')->where('data', '>=', now()->subDays(30)->startOfDay())->get()
            ->groupBy('projeto_id')->map(fn ($g) => ['rotulo' => $g->first()->projeto->codigo, 'valor' => round($g->sum('minutos') / 60, 1)])->sortByDesc('valor')->take(8)->values();

        return view('projetos.indicadores', [
            'totalProjetos' => $projetos->count(),
            'fases' => $fases,
            'status' => $status,
            'atrasadas' => $atrasadas,
            'pendentes' => $pendentes,
            'horas' => $horas,
            'semResponsavel' => $projetos->whereNull('responsavel_id')->count(),
        ]);
    }
}
