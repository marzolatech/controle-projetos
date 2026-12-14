<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Item;
use App\Models\Projeto;
use App\Models\ProjetoPortao;
use App\Models\User;
use App\Services\Sequencias;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjetoController extends Controller
{
    public function index(Request $request): View
    {
        return view('projetos.index', [
            'projetos' => Projeto::with('responsavel')->orderBy('codigo')->get(),
            'usuarios' => $this->usuarios($request),
        ]);
    }

    public function create(Request $request): View
    {
        return view('projetos.form', ['projeto' => new Projeto, 'usuarios' => $this->usuarios($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);

        $projeto = new Projeto(collect($dados)->only(['nome', 'descricao', 'inicio_previsto', 'fim_previsto'])->all());
        $projeto->empresa_id = $request->user()->empresa_id;
        $projeto->codigo = Sequencias::proximo($request->user()->empresa_id, 'projeto');
        $projeto->responsavel_id = $dados['responsavel_id'] ?? $request->user()->id;
        $projeto->criado_por = $request->user()->id;
        $projeto->fase_atual = 0;
        $projeto->save();

        Auditoria::registrar('projeto_criado', $projeto, ['codigo' => $projeto->codigo, 'nome' => $projeto->nome]);

        return redirect()->route('projetos.show', $projeto)->with('status', 'Projeto criado.');
    }

    public function show(Projeto $projeto): View
    {
        return view('projetos.show', [
            'projeto' => $projeto->load('responsavel', 'itens.revisoes', 'portoes.decididoPor'),
            'disponiveis' => Item::whereNotIn('id', $projeto->itens()->pluck('itens.id'))->orderBy('codigo')->get(),
            'modo' => $projeto->empresa->modoDoSegmento('projeto_desenvolvimento'),
        ]);
    }

    public function edit(Request $request, Projeto $projeto): View
    {
        return view('projetos.form', ['projeto' => $projeto, 'usuarios' => $this->usuarios($request)]);
    }

    public function update(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $this->validar($request);

        $projeto->fill(collect($dados)->only(['nome', 'descricao', 'inicio_previsto', 'fim_previsto'])->all());
        $projeto->responsavel_id = $dados['responsavel_id'] ?? $projeto->responsavel_id;
        $projeto->save();

        Auditoria::registrar('projeto_editado', $projeto, ['codigo' => $projeto->codigo]);

        return redirect()->route('projetos.show', $projeto)->with('status', 'Projeto atualizado.');
    }

    public function portao(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $request->validate([
            'decisao' => ['required', Rule::in(['aprovar', 'devolver'])],
            'parecer' => ['nullable', 'string', 'max:2000'],
        ]);

        $modo = $projeto->empresa->modoDoSegmento('projeto_desenvolvimento');
        $parecer = trim((string) ($dados['parecer'] ?? ''));
        $avanca = $dados['decisao'] === 'aprovar';
        $para = $projeto->fase_atual + ($avanca ? 1 : -1);

        if ($para < 0 || $para > Projeto::FASE_MAXIMA) {
            return back()->withErrors(['portao' => $avanca ? 'O projeto já está na última fase.' : 'O projeto já está na primeira fase.']);
        }

        // Devolver sempre exige o motivo; aprovar exige parecer quando o segmento e obrigatorio.
        if (($avanca && $modo === 'obrigatorio' || ! $avanca) && mb_strlen($parecer) < 10) {
            return back()->withErrors(['parecer' => 'Registre o parecer do portão (mínimo de 10 caracteres).'])->withInput();
        }

        $portao = new ProjetoPortao([]);
        $portao->empresa_id = $projeto->empresa_id;
        $portao->projeto_id = $projeto->id;
        $portao->de_fase = $projeto->fase_atual;
        $portao->para_fase = $para;
        $portao->decisao = $avanca ? 'aprovado' : 'devolvido';
        $portao->parecer = $parecer ?: null;
        $portao->decidido_por = $request->user()->id;
        $portao->save();

        $projeto->forceFill(['fase_atual' => $para])->save();

        Auditoria::registrar('portao_decidido', $projeto, [
            'codigo' => $projeto->codigo,
            'de' => $portao->de_fase,
            'para' => $para,
            'decisao' => $portao->decisao,
            'parecer' => $portao->parecer,
        ]);

        $aviso = $avanca && $modo === 'aviso' && $parecer === '' ? ' Sem parecer registrado (segmento em modo aviso).' : '';

        return back()->with('status', ($avanca ? 'Portão aprovado: fase "' : 'Projeto devolvido para a fase "').$projeto->nomeDaFase().'".'.$aviso);
    }

    public function vincularItem(Request $request, Projeto $projeto): RedirectResponse
    {
        $item = Item::findOrFail((int) $request->validate(['item_id' => ['required', 'integer']])['item_id']);
        $projeto->itens()->syncWithoutDetaching([$item->id]);
        Auditoria::registrar('projeto_item_vinculado', $projeto, ['codigo' => $projeto->codigo, 'item' => $item->codigo]);

        return back()->with('status', 'Item vinculado ao projeto.');
    }

    public function desvincularItem(Projeto $projeto, Item $item): RedirectResponse
    {
        $projeto->itens()->detach($item->id);
        Auditoria::registrar('projeto_item_desvinculado', $projeto, ['codigo' => $projeto->codigo, 'item' => $item->codigo]);

        return back()->with('status', 'Item removido do projeto.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('empresa_id', $request->user()->empresa_id)->where('ativo', true)],
            'inicio_previsto' => ['nullable', 'date'],
            'fim_previsto' => ['nullable', 'date', 'after_or_equal:inicio_previsto'],
        ]);
    }

    private function usuarios(Request $request)
    {
        return User::where('empresa_id', $request->user()->empresa_id)->where('ativo', true)->orderBy('name')->get();
    }
}
