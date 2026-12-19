<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Item;
use App\Models\Projeto;
use App\Services\EstruturaService;
use App\Services\RevisaoService;
use App\Services\Sequencias;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $consulta = Item::with('revisoes')->orderBy('codigo');

        if ($busca = trim((string) $request->query('q'))) {
            $consulta->where(fn ($q) => $q->where('codigo', 'like', "%{$busca}%")->orWhere('descricao', 'like', "%{$busca}%"));
        }
        if (array_key_exists((string) $request->query('tipo'), config('engenharia.tipos_item'))) {
            $consulta->where('tipo', $request->query('tipo'));
        }

        return view('itens.index', ['itens' => $consulta->limit(500)->get(), 'busca' => $busca]);
    }

    public function create(Request $request): View
    {
        return view('itens.form', ['item' => new Item, 'projetoId' => $request->query('projeto')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $empresaId = $request->user()->empresa_id;

        $dados = $request->validate([
            'codigo' => ['nullable', 'string', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{1,39}$/', Rule::unique('itens', 'codigo')->where('empresa_id', $empresaId)],
            'descricao' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::in(array_keys(config('engenharia.tipos_item')))],
            'unidade' => ['required', Rule::in(array_keys(config('engenharia.unidades')))],
            'controle' => ['required', Rule::in(array_keys(config('engenharia.controles')))],
            'fabricante' => ['nullable', 'string', 'max:255'],
            'codigo_fabricante' => ['nullable', 'string', 'max:80'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'perfis' => ['nullable', 'array'],
            'perfis.*' => [Rule::in(array_keys(config('perfis')))],
            'projeto' => ['nullable', 'integer'],
            'entregavel' => ['nullable', 'boolean'],
        ], ['codigo.regex' => 'Use letras, números, ponto, hífen ou sublinhado (2 a 40 caracteres).']);

        $item = DB::transaction(function () use ($dados, $request, $empresaId) {
            $item = new Item(collect($dados)->only(['descricao', 'unidade', 'controle', 'fabricante', 'codigo_fabricante', 'observacoes'])->all());
            $item->empresa_id = $empresaId;
            $item->tipo = $dados['tipo'];
            $item->perfis = array_values($dados['perfis'] ?? []);
            $item->criado_por = $request->user()->id;
            $item->codigo = ! empty($dados['codigo']) ? strtoupper($dados['codigo']) : $this->codigoAutomatico($empresaId);
            $item->save();

            RevisaoService::criarPrimeira($item, $request->user());
            Auditoria::registrar('item_criado', $item, ['codigo' => $item->codigo, 'tipo' => $item->tipo]);

            if (! empty($dados['projeto']) && ($projeto = Projeto::find($dados['projeto']))) {
                $projeto->itens()->syncWithoutDetaching([$item->id => ['entregavel' => (bool) ($dados['entregavel'] ?? false)]]);
            }

            return $item;
        });

        return redirect()->route('itens.show', $item)->with('status', 'Item criado com a revisão A em rascunho.');
    }

    public function show(Item $item): View
    {
        return view('itens.show', [
            'item' => $item->load('revisoes.liberadoPor', 'projetos'),
            'emAberto' => $item->revisaoEmAberto(),
            'ondeUsado' => EstruturaService::ondeUsado($item),
        ]);
    }

    public function edit(Item $item): View
    {
        return view('itens.form', ['item' => $item, 'projetoId' => null, 'travado' => $this->temRevisaoFechada($item)]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $travado = $this->temRevisaoFechada($item);

        $dados = $request->validate([
            'descricao' => ['required', 'string', 'max:255'],
            'unidade' => ['required', Rule::in(array_keys(config('engenharia.unidades')))],
            'controle' => ['required', Rule::in(array_keys(config('engenharia.controles')))],
            'fabricante' => ['nullable', 'string', 'max:255'],
            'codigo_fabricante' => ['nullable', 'string', 'max:80'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'perfis' => ['nullable', 'array'],
            'perfis.*' => [Rule::in(array_keys(config('perfis')))],
        ]);

        $item->fill(collect($dados)->only(['descricao', 'fabricante', 'codigo_fabricante', 'observacoes'])->all());

        // Unidade, controle e perfis entram no hash da revisao liberada: ficam travados depois da primeira liberacao.
        if (! $travado) {
            $item->unidade = $dados['unidade'];
            $item->controle = $dados['controle'];
            $item->perfis = array_values($dados['perfis'] ?? []);
        }

        $item->save();
        Auditoria::registrar('item_editado', $item, ['codigo' => $item->codigo, 'cadastro_travado' => $travado]);

        return redirect()->route('itens.show', $item)->with('status', 'Item atualizado.');
    }

    private function temRevisaoFechada(Item $item): bool
    {
        return $item->revisoes()->whereIn('status', ['liberada', 'obsoleta'])->exists();
    }

    private function codigoAutomatico(int $empresaId): string
    {
        // Pula codigos que a empresa ja usou como codigo proprio.
        for ($i = 0; $i < 100; $i++) {
            $codigo = Sequencias::proximo($empresaId, 'item');
            if (! Item::where('codigo', $codigo)->exists()) {
                return $codigo;
            }
        }

        throw new \RuntimeException('Não foi possível gerar um código de item.');
    }
}
