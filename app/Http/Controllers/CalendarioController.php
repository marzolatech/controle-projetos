<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\ProjetoTarefa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Calendario mensal das tarefas: de todos os projetos ou de um so. */
class CalendarioController extends Controller
{
    public function index(Request $request): View
    {
        return $this->montar($request, null);
    }

    public function projeto(Request $request, Projeto $projeto): View
    {
        return $this->montar($request, $projeto);
    }

    private function montar(Request $request, ?Projeto $projeto): View
    {
        $mes = HoraController::mesDe($request->query('mes'));
        $minhas = $request->boolean('minhas');
        $primeiro = $mes->copy()->startOfWeek(Carbon::MONDAY);
        $ultimo = $mes->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $tarefas = ProjetoTarefa::with('projeto')
            ->when($projeto, fn ($q) => $q->where('projeto_id', $projeto->id))
            ->when($minhas, fn ($q) => $q->where('responsavel_id', $request->user()->id))
            ->where(fn ($q) => $q->whereBetween('fim', [$primeiro, $ultimo])->orWhereBetween('inicio', [$primeiro, $ultimo])
                ->orWhere(fn ($w) => $w->where('inicio', '<', $primeiro)->where('fim', '>', $ultimo)))
            ->orderBy('inicio')->orderBy('id')->get();

        $semanas = [];
        for ($dia = $primeiro->copy(); $dia->lte($ultimo); $dia->addDay()) {
            $do_dia = $tarefas->filter(function ($t) use ($dia) {
                $ini = $t->inicio ?? $t->fim;
                $fim = $t->fim ?? $t->inicio;

                return $ini && $fim && $dia->between($ini->copy()->startOfDay(), $fim->copy()->endOfDay());
            })->values();
            $semanas[intdiv((int) $primeiro->diffInDays($dia), 7)][] = ['data' => $dia->copy(), 'tarefas' => $do_dia, 'fora' => ! $dia->isSameMonth($mes)];
        }

        return view('projetos.calendario', [
            'projeto' => $projeto,
            'mes' => $mes,
            'minhas' => $minhas,
            'semanas' => $semanas,
        ]);
    }
}
