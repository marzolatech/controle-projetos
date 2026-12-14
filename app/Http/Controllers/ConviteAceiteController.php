<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Cargo;
use App\Models\Convite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ConviteAceiteController extends Controller
{
    public function mostrar(string $token): View
    {
        $convite = Convite::buscarPorToken($token);

        if (! $this->utilizavel($convite)) {
            return view('convite.invalido');
        }

        return view('convite.aceitar', ['convite' => $convite, 'token' => $token]);
    }

    public function aceitar(Request $request, string $token): RedirectResponse|View
    {
        $dados = $request->validate([
            'password' => ['required', 'confirmed', Password::min(14)->mixedCase()->numbers()->symbols()],
        ], [], ['password' => 'senha']);

        $usuario = DB::transaction(function () use ($token, $dados) {
            $convite = Convite::where('token_hash', Convite::hashDoToken($token))->lockForUpdate()->first();

            if (! $this->utilizavel($convite) || User::where('email', $convite->email)->exists()) {
                return null;
            }

            $usuario = new User(['name' => $convite->nome, 'email' => $convite->email, 'password' => $dados['password']]);
            $usuario->empresa_id = $convite->empresa_id;
            // Convite antigo sem cargo cai no menor privilegio.
            $usuario->cargo_id = $convite->cargo_id
                ?? Cargo::daEmpresa($convite->empresa_id)->where('nome', 'Leitor')->value('id');
            $usuario->email_verified_at = now();
            $usuario->save();

            $convite->forceFill(['usado_em' => now()])->save();
            Auditoria::registrar('convite_aceito', $usuario, ['email' => $usuario->email], $usuario->empresa_id, $usuario->id);

            return $usuario;
        });

        if (! $usuario) {
            return view('convite.invalido');
        }

        return redirect()->route('login')->with('status', 'Conta criada. Entre com seu e-mail e senha; no primeiro acesso você ativará o 2FA.');
    }

    private function utilizavel(?Convite $convite): bool
    {
        return $convite !== null && $convite->estaValido() && $convite->empresa?->ativa === true;
    }
}
