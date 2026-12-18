<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\ProjetoComentario;
use App\Models\User;
use App\Notifications\MencaoNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Conversa do projeto (ou de uma tarefa), com mencao a colegas da mesma empresa. */
class ComentarioController extends Controller
{
    public function index(Request $request, Projeto $projeto): View
    {
        $tarefaId = $request->query('tarefa');
        $tarefaId = is_string($tarefaId) && ctype_digit($tarefaId) ? (int) $tarefaId : null;

        $comentarios = ProjetoComentario::with(['usuario', 'tarefa'])->where('projeto_id', $projeto->id)
            ->when($tarefaId, fn ($q) => $q->where('tarefa_id', $tarefaId))->orderByDesc('id')->limit(100)->get();

        return view('projetos.conversa', [
            'projeto' => $projeto,
            'comentarios' => $comentarios,
            'tarefas' => $projeto->tarefas()->get(),
            'tarefaFiltro' => $tarefaId,
            'usuarios' => User::where('empresa_id', $request->user()->empresa_id)->where('ativo', true)->orderBy('name')->get(),
            'nomes' => User::where('empresa_id', $request->user()->empresa_id)->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request, Projeto $projeto): RedirectResponse
    {
        $empresa = $request->user()->empresa_id;
        $dados = $request->validate([
            'texto' => ['required', 'string', 'min:2', 'max:3000'],
            'tarefa_id' => ['nullable', 'integer', Rule::exists('projeto_tarefas', 'id')->where('projeto_id', $projeto->id)],
            'mencionados' => ['nullable', 'array', 'max:20'],
            'mencionados.*' => ['integer', Rule::exists('users', 'id')->where('empresa_id', $empresa)->where('ativo', true)],
        ]);
        $mencionados = collect($dados['mencionados'] ?? [])->map(fn ($i) => (int) $i)->unique()->reject(fn ($i) => $i === $request->user()->id)->values();

        $comentario = new ProjetoComentario(['texto' => trim($dados['texto']), 'tarefa_id' => $dados['tarefa_id'] ?? null, 'mencionados' => $mencionados->all() ?: null]);
        $comentario->empresa_id = $projeto->empresa_id;
        $comentario->projeto_id = $projeto->id;
        $comentario->user_id = $request->user()->id;
        $comentario->save();

        Auditoria::registrar('comentario_criado', $projeto, ['mencionados' => $mencionados->count()]);

        if (config('seguranca.email_ativo')) {
            foreach (User::whereIn('id', $mencionados)->get() as $alvo) {
                if (! $alvo->podeAcessar()) {
                    continue;
                }
                try {
                    $alvo->notify(new MencaoNotification($projeto, $request->user()->name));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return redirect()->route('projetos.conversa', $projeto)->with('status', 'Comentário publicado.');
    }

    public function destroy(Request $request, Projeto $projeto, ProjetoComentario $comentario): RedirectResponse
    {
        abort_unless($comentario->projeto_id === $projeto->id, 404);
        $usuario = $request->user();
        abort_unless($comentario->user_id === $usuario->id || $usuario->can('configuracoes.alterar'), 403);

        $comentario->delete();
        Auditoria::registrar('comentario_removido', $projeto);

        return redirect()->route('projetos.conversa', $projeto)->with('status', 'Comentário removido.');
    }
}
