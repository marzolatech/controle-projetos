<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\ProjetoTarefa;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TarefaController extends Controller
{
    public function index(Request $request, Projeto $projeto): View
    {
        $fase = $request->query('fase');
        $fase = ($fase !== null && ctype_digit((string) $fase) && (int) $fase <= Projeto::FASE_MAXIMA) ? (int) $fase : null;

        $tarefas = $projeto->tarefas()->with('responsavel')
            ->when($fase !== null, fn ($q) => $q->where('fase', $fase))->get()->groupBy('status');

        return view('projetos.tarefas', [
            'projeto' => $projeto,
            'tarefas' => $tarefas,
            'faseFiltro' => $fase,
            'usuarios' => $this->usuarios($request),
        ]);
    }

    public function store(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $this->validar($request, $projeto);

        $tarefa = new ProjetoTarefa($dados);
        $tarefa->empresa_id = $projeto->empresa_id;
        $tarefa->projeto_id = $projeto->id;
        $tarefa->criado_por = $request->user()->id;
        $tarefa->ordem = (int) $projeto->tarefas()->where('status', $tarefa->status)->max('ordem') + 1;
        $tarefa->save();

        Auditoria::registrar('tarefa_criada', $projeto, ['tarefa' => $tarefa->titulo, 'fase' => $tarefa->fase]);

        return redirect()->route('projetos.tarefas', $projeto)->with('status', 'Tarefa criada.');
    }

    public function update(Request $request, Projeto $projeto, ProjetoTarefa $tarefa): RedirectResponse
    {
        $this->pertence($projeto, $tarefa);
        $tarefa->fill($this->validar($request, $projeto))->save();

        Auditoria::registrar('tarefa_editada', $projeto, ['tarefa' => $tarefa->titulo]);

        return redirect()->route('projetos.tarefas', $projeto)->with('status', 'Tarefa atualizada.');
    }

    /** Arrastar o cartao: muda a coluna e a ordem. `ids` e a ordem final da coluna de destino. */
    public function mover(Request $request, Projeto $projeto, ProjetoTarefa $tarefa): JsonResponse
    {
        $this->pertence($projeto, $tarefa);
        $dados = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('engenharia.tarefa_status')))],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $this->exigirFaseLiberada($projeto, $tarefa->fase);

        $ids = collect($dados['ids'])->map(fn ($i) => (int) $i)->unique()->values();
        $validos = $projeto->tarefas()->whereIn('id', $ids)->pluck('id');
        abort_unless($ids->diff($validos)->isEmpty() && $ids->contains($tarefa->id), 422);

        $anterior = $tarefa->status;
        $tarefa->forceFill(['status' => $dados['status']])->save();
        foreach ($ids as $posicao => $id) {
            ProjetoTarefa::where('projeto_id', $projeto->id)->where('id', $id)->update(['ordem' => $posicao + 1]);
        }

        if ($anterior !== $dados['status']) {
            Auditoria::registrar('tarefa_movida', $projeto, ['tarefa' => $tarefa->titulo, 'de' => $anterior, 'para' => $dados['status']]);
        }

        return response()->json(['status' => $tarefa->status]);
    }

    public function destroy(Projeto $projeto, ProjetoTarefa $tarefa): RedirectResponse
    {
        $this->pertence($projeto, $tarefa);
        $this->exigirFaseLiberada($projeto, $tarefa->fase);
        $titulo = $tarefa->titulo;
        $tarefa->delete();
        Auditoria::registrar('tarefa_removida', $projeto, ['tarefa' => $titulo]);

        return redirect()->route('projetos.tarefas', $projeto)->with('status', 'Tarefa removida.');
    }

    private function pertence(Projeto $projeto, ProjetoTarefa $tarefa): void
    {
        abort_unless($tarefa->projeto_id === $projeto->id, 404);
    }

    /** Fases futuras estao bloqueadas: nada muda nelas ate o projeto chegar la. */
    private function exigirFaseLiberada(Projeto $projeto, int $fase): void
    {
        abort_if($fase > $projeto->fase_atual, 422, 'Esta fase ainda está bloqueada.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, Projeto $projeto): array
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'fase' => ['required', 'integer', 'min:0', 'max:'.Projeto::FASE_MAXIMA, 'lte:'.$projeto->fase_atual],
            'status' => ['required', Rule::in(array_keys(config('engenharia.tarefa_status')))],
            'responsavel_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('empresa_id', $request->user()->empresa_id)->where('ativo', true)],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
        ], [
            'fase.lte' => 'Esta fase ainda está bloqueada: o projeto não chegou nela.',
            'fim.after_or_equal' => 'O fim não pode ser antes do início.',
        ]);

        return $dados;
    }

    private function usuarios(Request $request)
    {
        return User::where('empresa_id', $request->user()->empresa_id)->where('ativo', true)->orderBy('name')->get();
    }
}
