<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Convite;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConviteController extends Controller
{
    public function store(Request $request, Empresa $empresa): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        $email = strtolower($dados['email']);

        if (! $empresa->ativa) {
            return back()->withErrors(['email' => 'A empresa está desativada.'])->withInput();
        }

        if (User::where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'Já existe um usuário com este e-mail.'])->withInput();
        }

        if ($empresa->convites()->pendentes()->where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'Já existe um convite pendente para este e-mail.'])->withInput();
        }

        if ($empresa->vagasDisponiveis() < 1) {
            return back()->withErrors(['email' => 'Limite de '.Empresa::LIMITE_USUARIOS.' usuários (contando convites pendentes) atingido.'])->withInput();
        }

        [$convite, $token] = Convite::emitir($empresa, $dados['nome'], $email, $request->user()->id);
        Auditoria::registrar('convite_criado', $convite, ['email' => $email, 'expira_em' => $convite->expira_em->toDateTimeString()]);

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
