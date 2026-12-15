<?php

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\EmpresaSegmento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SegmentoController extends Controller
{
    public function index(Request $request): View
    {
        $empresa = $request->user()->empresa;
        $registros = EmpresaSegmento::where('empresa_id', $empresa->id)->get()->keyBy('segmento');

        return view('empresa.segmentos.index', [
            'segmentos' => config('segmentos.segmentos'),
            'modos' => config('segmentos.modos'),
            'atuais' => collect(config('segmentos.segmentos'))->map(fn ($dados, $id) => $empresa->modoDoSegmento($id)),
            'registros' => $registros,
            'historico' => Auditoria::where('empresa_id', $empresa->id)->where('acao', 'segmento_alterado')->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    public function update(Request $request, string $segmento): RedirectResponse
    {
        abort_unless(array_key_exists($segmento, config('segmentos.segmentos')), 404);

        $dados = $request->validate([
            'modo' => ['required', Rule::in(array_keys(config('segmentos.modos')))],
            'justificativa' => ['required', 'string', 'min:10', 'max:1000'],
            'senha_atual' => ['required', 'current_password'],
        ], [
            'justificativa.min' => 'Descreva o motivo da mudança (mínimo de 10 caracteres).',
            'senha_atual.required' => 'Informe sua senha para salvar.',
            'senha_atual.current_password' => 'Senha incorreta.',
        ]);

        $empresa = $request->user()->empresa;
        $de = $empresa->modoDoSegmento($segmento);

        if ($de === $dados['modo']) {
            return back()->with('status', 'O segmento já estava neste modo.');
        }

        $registro = EmpresaSegmento::firstOrNew(['empresa_id' => $empresa->id, 'segmento' => $segmento]);
        $registro->empresa_id = $empresa->id;
        $registro->segmento = $segmento;
        $registro->modo = $dados['modo'];
        $registro->alterado_por = $request->user()->id;
        $registro->justificativa = $dados['justificativa'];
        $registro->save();

        Auditoria::registrar('segmento_alterado', $empresa, [
            'segmento' => $segmento,
            'de' => $de,
            'para' => $dados['modo'],
            'justificativa' => $dados['justificativa'],
        ]);

        return back()->with('status', 'Segmento atualizado e registrado na auditoria.');
    }
}
