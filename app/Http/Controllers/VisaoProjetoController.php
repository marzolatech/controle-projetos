<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\CampoProjeto;
use App\Models\VisaoProjeto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Visoes salvas da lista de projetos: um nome para um conjunto de filtros (pessoal ou da empresa toda). */
class VisaoProjetoController extends Controller
{
    private const LIMITE_POR_PESSOA = 30;

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:60'],
            'compartilhada' => ['nullable', 'boolean'],
        ]);
        $usuario = $request->user();

        $filtros = ProjetoController::filtrosDe($request->input('filtros', []), CampoProjeto::where('ativo', true)->get());
        if (! array_filter($filtros, fn ($v) => $v !== null && $v !== [])) {
            return back()->withErrors(['visao' => 'Aplique pelo menos um filtro antes de salvar a visão.']);
        }
        if (VisaoProjeto::where('user_id', $usuario->id)->count() >= self::LIMITE_POR_PESSOA) {
            return back()->withErrors(['visao' => 'Limite de '.self::LIMITE_POR_PESSOA.' visões salvas por pessoa.']);
        }

        // Compartilhar com a empresa exige poder editar projetos; senao a visao fica so da pessoa.
        $compartilhar = $request->boolean('compartilhada') && $usuario->can('projetos.editar');

        $visao = new VisaoProjeto(['nome' => trim($dados['nome']), 'filtros' => $filtros, 'compartilhada' => $compartilhar]);
        $visao->empresa_id = $usuario->empresa_id;
        $visao->user_id = $usuario->id;
        $visao->save();

        Auditoria::registrar('visao_projeto_criada', $visao, ['nome' => $visao->nome, 'compartilhada' => $compartilhar]);

        return redirect()->route('projetos.index', ['visao' => $visao->id])->with('status', 'Visão salva.');
    }

    public function destroy(Request $request, VisaoProjeto $visao): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($visao->user_id === $usuario->id || ($visao->compartilhada && $usuario->can('configuracoes.alterar')), 403);

        $nome = $visao->nome;
        $visao->delete();
        Auditoria::registrar('visao_projeto_removida', $visao, ['nome' => $nome]);

        return redirect()->route('projetos.index')->with('status', 'Visão removida.');
    }
}
