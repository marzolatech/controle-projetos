<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\User;
use App\Services\AcessoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function reenviarAcesso(Request $request, User $usuario): RedirectResponse
    {
        abort_if($usuario->is_admin || $usuario->empresa_id === null, 403);

        AcessoService::reenviar($usuario, $request->user(), $request->boolean('redefinir_2fa'));

        return back()->with('status', 'Enviamos o link para '.$usuario->email.'.');
    }

    public function alternarAtivo(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->is_admin || $usuario->id === $request->user()->id) {
            return back()->withErrors(['usuario' => 'Esta conta não pode ser desativada por aqui.']);
        }

        $usuario->forceFill(['ativo' => ! $usuario->ativo])->save();
        Auditoria::registrar($usuario->ativo ? 'usuario_ativado' : 'usuario_desativado', $usuario);

        return back()->with('status', $usuario->ativo ? 'Usuário ativado.' : 'Usuário desativado.');
    }
}
