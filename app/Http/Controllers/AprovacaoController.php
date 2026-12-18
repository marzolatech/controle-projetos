<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\ProjetoAprovador;
use App\Models\User;
use App\Services\AprovacaoEtapas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AprovacaoController extends Controller
{
    public function index(Request $request, Projeto $projeto): View
    {
        $votos = AprovacaoEtapas::votos($projeto);
        $pendentes = AprovacaoEtapas::pendentes($projeto);

        return view('projetos.aprovacao', [
            'projeto' => $projeto,
            'aprovadores' => AprovacaoEtapas::aprovadores($projeto),
            'votos' => $votos,
            'pendentes' => $pendentes,
            'etapaAtual' => $pendentes->min('etapa'),
            'candidatos' => $this->candidatos($request, $projeto),
        ]);
    }

    public function store(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('empresa_id', $request->user()->empresa_id)->where('ativo', true)],
            'etapa' => ['required', 'integer', 'min:1', 'max:10'],
            'prazo_dias' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        $usuario = User::findOrFail($dados['user_id']);
        if (! $usuario->temPermissao('projetos.aprovar_fase')) {
            throw ValidationException::withMessages(['user_id' => 'Esta pessoa não tem a permissão "Aprovar fases".']);
        }
        if (ProjetoAprovador::where('projeto_id', $projeto->id)->where('user_id', $usuario->id)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Esta pessoa já está no fluxo.']);
        }

        $aprovador = new ProjetoAprovador(['etapa' => $dados['etapa'], 'prazo_dias' => $dados['prazo_dias'] ?? null]);
        $aprovador->empresa_id = $projeto->empresa_id;
        $aprovador->projeto_id = $projeto->id;
        $aprovador->user_id = $usuario->id;
        $aprovador->save();

        Auditoria::registrar('aprovador_adicionado', $projeto, ['codigo' => $projeto->codigo, 'aprovador' => $usuario->name, 'etapa' => $aprovador->etapa]);

        return redirect()->route('projetos.aprovacao', $projeto)->with('status', 'Aprovador adicionado ao fluxo.');
    }

    public function destroy(Projeto $projeto, ProjetoAprovador $aprovador): RedirectResponse
    {
        abort_unless($aprovador->projeto_id === $projeto->id, 404);
        $nome = $aprovador->usuario->name;
        $aprovador->delete();
        Auditoria::registrar('aprovador_removido', $projeto, ['codigo' => $projeto->codigo, 'aprovador' => $nome]);

        return redirect()->route('projetos.aprovacao', $projeto)->with('status', 'Aprovador removido do fluxo.');
    }

    /** @return Collection<int, User> */
    private function candidatos(Request $request, Projeto $projeto)
    {
        $jaNoFluxo = ProjetoAprovador::where('projeto_id', $projeto->id)->pluck('user_id');

        return User::where('empresa_id', $request->user()->empresa_id)->where('ativo', true)
            ->whereNotIn('id', $jaNoFluxo)->orderBy('name')->get()
            ->filter(fn ($u) => $u->temPermissao('projetos.aprovar_fase'))->values();
    }
}
