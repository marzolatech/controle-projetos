<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\ProjetoHora;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Apontamento de horas por projeto/tarefa, com totais por pessoa e por tarefa no mes. */
class HoraController extends Controller
{
    public function index(Request $request, Projeto $projeto): View
    {
        $mes = self::mesDe($request->query('mes'));
        $registros = ProjetoHora::with(['usuario', 'tarefa'])->where('projeto_id', $projeto->id)
            ->whereBetween('data', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])
            ->orderByDesc('data')->orderByDesc('id')->get();

        return view('projetos.horas', [
            'projeto' => $projeto,
            'mes' => $mes,
            'registros' => $registros,
            'porPessoa' => $registros->groupBy(fn ($r) => $r->usuario->name)->map->sum('minutos')->sortDesc(),
            'porTarefa' => $registros->groupBy(fn ($r) => $r->tarefa?->titulo ?? 'Sem tarefa')->map->sum('minutos')->sortDesc(),
            'tarefas' => $projeto->tarefas()->get(),
        ]);
    }

    public function store(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $request->validate([
            'data' => ['required', 'date', 'before_or_equal:today'],
            'duracao' => ['required', 'string', 'regex:/^\d{1,2}(:[0-5]\d|[.,]\d{1,2})?$/'],
            'tarefa_id' => ['nullable', 'integer', Rule::exists('projeto_tarefas', 'id')->where('projeto_id', $projeto->id)],
            'descricao' => ['nullable', 'string', 'max:255'],
        ], [
            'duracao.regex' => 'Informe a duração como 1:30 ou 1,5 (horas).',
            'data.before_or_equal' => 'Não é possível apontar horas em data futura.',
        ]);

        $minutos = self::minutos($dados['duracao']);
        if ($minutos < 1 || $minutos > 1440) {
            return back()->withErrors(['duracao' => 'A duração deve ficar entre 1 minuto e 24 horas.'])->withInput();
        }

        $hora = new ProjetoHora(['data' => $dados['data'], 'minutos' => $minutos, 'tarefa_id' => $dados['tarefa_id'] ?? null, 'descricao' => $dados['descricao'] ?? null]);
        $hora->empresa_id = $projeto->empresa_id;
        $hora->projeto_id = $projeto->id;
        $hora->user_id = $request->user()->id;
        $hora->save();

        Auditoria::registrar('horas_apontadas', $projeto, ['minutos' => $minutos, 'data' => $dados['data']]);

        return redirect()->route('projetos.horas', ['projeto' => $projeto, 'mes' => Carbon::parse($dados['data'])->format('Y-m')])->with('status', 'Horas apontadas.');
    }

    public function destroy(Request $request, Projeto $projeto, ProjetoHora $hora): RedirectResponse
    {
        abort_unless($hora->projeto_id === $projeto->id, 404);
        $usuario = $request->user();
        abort_unless($hora->user_id === $usuario->id || $usuario->can('configuracoes.alterar'), 403);

        $hora->delete();
        Auditoria::registrar('horas_removidas', $projeto, ['minutos' => $hora->minutos, 'data' => $hora->data->format('Y-m-d')]);

        return redirect()->route('projetos.horas', ['projeto' => $projeto, 'mes' => $hora->data->format('Y-m')])->with('status', 'Apontamento removido.');
    }

    /** "1:30" ou "1,5" -> minutos. */
    public static function minutos(string $duracao): int
    {
        if (str_contains($duracao, ':')) {
            [$h, $m] = explode(':', $duracao);

            return (int) $h * 60 + (int) $m;
        }

        return (int) round((float) str_replace(',', '.', $duracao) * 60);
    }

    public static function mesDe(mixed $valor): Carbon
    {
        return is_string($valor) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $valor) ? Carbon::createFromFormat('Y-m-d', $valor.'-01')->startOfDay() : now()->startOfMonth();
    }
}
