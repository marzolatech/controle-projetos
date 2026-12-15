<?php

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Services\Imagens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DadosEmpresaController extends Controller
{
    public function edit(Request $request): View
    {
        return view('empresa.dados.edit', ['empresa' => $request->user()->empresa]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['nullable', 'file', 'max:2048'],
            'remover_logo' => ['nullable', 'boolean'],
            'senha_atual' => ['required', 'current_password'],
        ], ['senha_atual.required' => 'Informe sua senha para salvar.', 'senha_atual.current_password' => 'Senha incorreta.']);

        $empresa = $request->user()->empresa;

        if ($request->hasFile('logo')) {
            try {
                $anterior = $empresa->logo_path;
                $empresa->logo_path = Imagens::salvar($request->file('logo'), 'logos', 'e'.$empresa->id.'-'.bin2hex(random_bytes(6)), 600);
                Imagens::apagar($anterior);
            } catch (RuntimeException) {
                return back()->withErrors(['logo' => 'Envie uma imagem JPG, PNG ou WEBP válida (SVG não é aceito).']);
            }
            $acao = 'logo_alterado';
        } elseif ($request->boolean('remover_logo') && $empresa->logo_path) {
            Imagens::apagar($empresa->logo_path);
            $empresa->logo_path = null;
            $acao = 'logo_removido';
        } else {
            return back();
        }

        $empresa->save();
        Auditoria::registrar($acao, $empresa);

        return redirect()->route('configuracoes.empresa.edit')->with('status', 'Logo atualizado.');
    }

    public function logo(Request $request)
    {
        return Imagens::resposta($request->user()->empresa?->logo_path);
    }
}
