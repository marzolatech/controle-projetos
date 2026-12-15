<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Convite;
use App\Models\Empresa;
use App\Services\AcessoService;
use App\Services\ConviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConviteController extends Controller
{
    public function store(Request $request, Empresa $empresa): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'cargo_id' => ['required', 'integer'],
        ]);

        [$convite, $token] = ConviteService::criar($empresa, $dados['nome'], $dados['email'], (int) $dados['cargo_id'], $request->user());

        if (AcessoService::enviarConvite($convite, $token)) {
            return redirect()->route('admin.empresas.show', $empresa)->with('status', 'Convite enviado para '.$convite->email.'.');
        }

        // O link aparece uma unica vez, na proxima tela; so o hash fica no banco.
        return redirect()->route('admin.empresas.show', $empresa)
            ->with('link_convite', route('convite.mostrar', $token))
            ->with('status', 'Convite criado. Copie o link agora: ele não será mostrado de novo.');
    }

    public function destroy(Convite $convite): RedirectResponse
    {
        $empresa = $convite->empresa;
        Auditoria::registrar('convite_revogado', $convite, ['email' => $convite->email]);
        $convite->delete();

        return redirect()->route('admin.empresas.show', $empresa)->with('status', 'Convite revogado.');
    }
}
