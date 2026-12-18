<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\ProjetoTarefa;
use App\Models\ProjetoTarefaDependencia;
use App\Services\Gantt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GanttController extends Controller
{
    private const ESCALAS = ['dia' => 28, 'semana' => 10, 'mes' => 4];

    public function index(Request $request, Projeto $projeto): View
    {
        $escala = array_key_exists((string) $request->query('escala'), self::ESCALAS) ? $request->query('escala') : 'semana';
        $abertos = collect(explode(',', (string) $request->query('abrir')))
            ->filter(fn ($i) => ctype_digit($i))->map(fn ($i) => (int) $i)->take(50)->values()->all();

        $tarefas = $projeto->tarefas()->get();

        return view('projetos.gantt', [
            'projeto' => $projeto,
            'gantt' => Gantt::montar($projeto, $abertos),
            'escala' => $escala,
            'pxDia' => self::ESCALAS[$escala],
            'abertos' => $abertos,
            'tarefas' => $tarefas,
            'dependencias' => ProjetoTarefaDependencia::with(['tarefa', 'predecessora'])->whereIn('tarefa_id', $tarefas->pluck('id'))->get(),
        ]);
    }

    public function criarDependencia(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $request->validate([
            'tarefa_id' => ['required', 'integer'],
            'predecessora_id' => ['required', 'integer', 'different:tarefa_id'],
            'atraso_dias' => ['nullable', 'integer', 'min:-365', 'max:365'],
        ], ['predecessora_id.different' => 'Uma tarefa não pode depender dela mesma.']);

        $ids = $projeto->tarefas()->whereIn('id', [$dados['tarefa_id'], $dados['predecessora_id']])->pluck('id');
        if ($ids->count() !== 2) {
            throw ValidationException::withMessages(['tarefa_id' => 'As duas tarefas precisam ser deste projeto.']);
        }
        if (ProjetoTarefaDependencia::where('tarefa_id', $dados['tarefa_id'])->where('predecessora_id', $dados['predecessora_id'])->exists()) {
            throw ValidationException::withMessages(['tarefa_id' => 'Esta dependência já existe.']);
        }
        if ($this->alcanca((int) $dados['predecessora_id'], (int) $dados['tarefa_id'])) {
            throw ValidationException::withMessages(['tarefa_id' => 'A dependência criaria um ciclo entre as tarefas.']);
        }

        $dependencia = new ProjetoTarefaDependencia(['atraso_dias' => $dados['atraso_dias'] ?? 0]);
        $dependencia->empresa_id = $projeto->empresa_id;
        $dependencia->tarefa_id = $dados['tarefa_id'];
        $dependencia->predecessora_id = $dados['predecessora_id'];
        $dependencia->save();

        Auditoria::registrar('tarefa_dependencia_criada', $projeto, ['tarefa' => $dados['tarefa_id'], 'predecessora' => $dados['predecessora_id']]);

        return redirect()->route('projetos.gantt', $projeto)->with('status', 'Dependência criada.');
    }

    public function removerDependencia(Projeto $projeto, ProjetoTarefaDependencia $dependencia): RedirectResponse
    {
        abort_unless($projeto->tarefas()->where('id', $dependencia->tarefa_id)->exists(), 404);
        $dependencia->delete();
        Auditoria::registrar('tarefa_dependencia_removida', $projeto, ['tarefa' => $dependencia->tarefa_id, 'predecessora' => $dependencia->predecessora_id]);

        return redirect()->route('projetos.gantt', $projeto)->with('status', 'Dependência removida.');
    }

    /** Guarda as datas atuais como plano original, para comparar com o real. */
    public function linhaDeBase(Request $request, Projeto $projeto): RedirectResponse
    {
        $salvas = ProjetoTarefa::where('projeto_id', $projeto->id)->whereNotNull('inicio')->whereNotNull('fim')
            ->update(['base_inicio' => DB::raw('inicio'), 'base_fim' => DB::raw('fim')]);
        if ($salvas === 0) {
            return back()->withErrors(['linha_de_base' => 'Nenhuma tarefa com início e fim para guardar.']);
        }

        $projeto->forceFill(['linha_de_base_em' => now(), 'linha_de_base_por' => $request->user()->id])->save();
        Auditoria::registrar('linha_de_base_salva', $projeto, ['codigo' => $projeto->codigo, 'tarefas' => $salvas]);

        return redirect()->route('projetos.gantt', $projeto)->with('status', "Linha de base salva ({$salvas} tarefas).");
    }

    /** Existe caminho de "de" ate "para" seguindo as predecessoras? (detecta ciclo) */
    private function alcanca(int $de, int $para): bool
    {
        $vistos = [];
        $fila = [$de];
        while ($fila) {
            $atual = array_shift($fila);
            if ($atual === $para) {
                return true;
            }
            if (isset($vistos[$atual])) {
                continue;
            }
            $vistos[$atual] = true;
            array_push($fila, ...ProjetoTarefaDependencia::where('tarefa_id', $atual)->pluck('predecessora_id')->all());
        }

        return false;
    }
}
