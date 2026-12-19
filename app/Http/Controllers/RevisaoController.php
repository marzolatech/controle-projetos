<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemRevisao;
use App\Services\EstruturaService;
use App\Services\RevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RevisaoController extends Controller
{
    public function show(Item $item, string $revisao): View
    {
        $registro = $this->revisao($item, $revisao);

        $montagem = $item->tipo === 'montagem';

        return view('itens.revisao', [
            'arvore' => $montagem && request('vista') === 'arvore' ? EstruturaService::arvore($registro) : [],
            'consolidada' => $montagem && request('vista') === 'consolidada' ? EstruturaService::consolidada($registro) : ['itens' => [], 'consumiveis' => []],
            'candidatos' => $montagem && $registro->editavel() ? Item::where('id', '!=', $item->id)->orderBy('codigo')->limit(1000)->get() : collect(),
            'item' => $item,
            'revisao' => $registro,
            'checklist' => $registro->checklist(),
            'modos' => collect(array_keys(config('segmentos.segmentos')))->mapWithKeys(fn ($id) => [$id => $item->empresa->modoDoSegmento($id)]),
        ]);
    }

    public function nova(Request $request, Item $item): RedirectResponse
    {
        $dados = $request->validate(['descricao_mudanca' => ['nullable', 'string', 'max:2000']]);
        $nova = RevisaoService::novaRevisao($item, $request->user(), trim((string) ($dados['descricao_mudanca'] ?? '')));

        return redirect()->route('itens.revisoes.show', [$item, $nova->revisao])->with('status', "Revisão {$nova->revisao} criada em rascunho.");
    }

    public function update(Request $request, Item $item, string $revisao): RedirectResponse
    {
        $registro = $this->revisao($item, $revisao);

        $regras = ['descricao_mudanca' => ['nullable', 'string', 'max:2000']];
        foreach (array_keys(config('engenharia.dados_tecnicos')) as $campo) {
            $regras["dados.{$campo}"] = ['nullable', 'string', 'max:1000'];
        }
        $dados = $request->validate($regras);

        RevisaoService::atualizarDados($registro, $request->user(), collect($dados['dados'] ?? [])->only(array_keys(config('engenharia.dados_tecnicos')))->all(), $dados['descricao_mudanca'] ?? null);

        return back()->with('status', 'Rascunho salvo.');
    }

    public function enviar(Request $request, Item $item, string $revisao): RedirectResponse
    {
        RevisaoService::enviarParaRevisao($this->revisao($item, $revisao), $request->user());

        return back()->with('status', 'Revisão enviada para análise.');
    }

    public function devolver(Request $request, Item $item, string $revisao): RedirectResponse
    {
        $dados = $request->validate(['parecer' => ['required', 'string', 'min:10', 'max:2000']], ['parecer.min' => 'Descreva o motivo da devolução (mínimo de 10 caracteres).']);
        RevisaoService::devolver($this->revisao($item, $revisao), $request->user(), $dados['parecer']);

        return back()->with('status', 'Revisão devolvida para rascunho.');
    }

    public function liberar(Request $request, Item $item, string $revisao): RedirectResponse
    {
        $dados = $request->validate(['marcados' => ['nullable', 'array'], 'marcados.*' => ['string']]);
        $avisos = RevisaoService::liberar($this->revisao($item, $revisao), $request->user(), $dados['marcados'] ?? []);

        $redirecionamento = back()->with('status', "Revisão {$revisao} liberada.");

        return $avisos ? $redirecionamento->with('avisos', $avisos) : $redirecionamento;
    }

    public function obsoletar(Request $request, Item $item, string $revisao): RedirectResponse
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'min:10', 'max:2000']], ['motivo.min' => 'Descreva o motivo (mínimo de 10 caracteres).']);
        RevisaoService::obsoletar($this->revisao($item, $revisao), $request->user(), $dados['motivo']);

        return back()->with('status', "Revisão {$revisao} marcada como obsoleta.");
    }

    public function apagar(Request $request, Item $item, string $revisao): RedirectResponse
    {
        RevisaoService::apagarRascunho($this->revisao($item, $revisao), $request->user());

        return redirect()->route('itens.show', $item)->with('status', 'Rascunho apagado.');
    }

    private function revisao(Item $item, string $letra): ItemRevisao
    {
        return $item->revisoes()->where('revisao', strtoupper($letra))->firstOrFail();
    }
}
