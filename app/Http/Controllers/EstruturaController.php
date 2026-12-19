<?php

namespace App\Http\Controllers;

use App\Models\EstruturaLinha;
use App\Models\Item;
use App\Models\ItemRevisao;
use App\Services\EstruturaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EstruturaController extends Controller
{
    public function store(Request $request, Item $item, string $revisao): RedirectResponse
    {
        $dados = $request->validate([
            'item_filho' => ['required', 'integer'],
            'quantidade' => ['nullable', 'string', 'max:30'],
            'balao' => ['nullable', 'string', 'max:20'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);
        $filho = Item::findOrFail($dados['item_filho']);

        EstruturaService::adicionar($this->revisao($item, $revisao), $filho, $dados['quantidade'] ?? null, $dados['balao'] ?? null, $dados['observacao'] ?? null, $request->user());

        return back()->with('status', "{$filho->codigo} adicionado à estrutura.");
    }

    public function update(Request $request, Item $item, string $revisao, EstruturaLinha $linha): RedirectResponse
    {
        $this->conferir($item, $revisao, $linha);
        $dados = $request->validate([
            'quantidade' => ['nullable', 'string', 'max:30'],
            'balao' => ['nullable', 'string', 'max:20'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);
        EstruturaService::atualizar($linha, $dados['quantidade'] ?? null, $dados['balao'] ?? null, $dados['observacao'] ?? null, $request->user());

        return back()->with('status', 'Linha atualizada.');
    }

    public function destroy(Request $request, Item $item, string $revisao, EstruturaLinha $linha): RedirectResponse
    {
        $this->conferir($item, $revisao, $linha);
        EstruturaService::remover($linha, $request->user());

        return back()->with('status', 'Componente removido da estrutura.');
    }

    private function revisao(Item $item, string $letra): ItemRevisao
    {
        return $item->revisoes()->where('revisao', $letra)->firstOrFail();
    }

    private function conferir(Item $item, string $letra, EstruturaLinha $linha): void
    {
        abort_unless($linha->revisao_id === $this->revisao($item, $letra)->id, 404);
    }
}
