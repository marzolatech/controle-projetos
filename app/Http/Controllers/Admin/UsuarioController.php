<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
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
