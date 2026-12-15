<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\DispositivoConfiavel;
use App\Services\Imagens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Cada usuario edita apenas o proprio perfil. Os dados sao opcionais (LGPD: minimizacao). */
class PerfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('perfil.edit', [
            'usuario' => $request->user(),
            'dispositivos' => DispositivoConfiavel::where('user_id', $request->user()->id)->where('expira_em', '>', now())->orderByDesc('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'funcao' => ['nullable', 'string', 'max:120'],
            'setor' => ['nullable', 'string', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 ()+.-]*$/'],
            'data_nascimento' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'foto' => ['nullable', 'file', 'max:2048'],
            'remover_foto' => ['nullable', 'boolean'],
        ], ['telefone.regex' => 'Use apenas números, espaços, parênteses, + , ponto e hífen.']);

        $usuario = $request->user();
        $alterados = [];

        foreach (['name', 'funcao', 'setor', 'telefone', 'data_nascimento'] as $campo) {
            $valor = isset($dados[$campo]) && trim((string) $dados[$campo]) !== '' ? trim((string) $dados[$campo]) : null;
            if ((string) $usuario->{$campo} !== (string) $valor && ! ($campo === 'data_nascimento' && $usuario->data_nascimento?->format('Y-m-d') === $valor)) {
                $alterados[] = $campo;
            }
            $usuario->{$campo} = $valor;
        }

        if ($request->hasFile('foto')) {
            try {
                $anterior = $usuario->foto_path;
                $usuario->foto_path = Imagens::salvar($request->file('foto'), 'fotos', 'u'.$usuario->id.'-'.bin2hex(random_bytes(6)), 256);
                Imagens::apagar($anterior);
                $alterados[] = 'foto';
            } catch (RuntimeException) {
                return back()->withErrors(['foto' => 'Envie uma imagem JPG, PNG ou WEBP válida.'])->withInput();
            }
        } elseif ($request->boolean('remover_foto') && $usuario->foto_path) {
            Imagens::apagar($usuario->foto_path);
            $usuario->foto_path = null;
            $alterados[] = 'foto';
        }

        $usuario->save();

        // So os nomes dos campos vao para a trilha, nunca os valores (dados pessoais).
        if ($alterados) {
            Auditoria::registrar('perfil_atualizado', $usuario, ['campos' => $alterados]);
        }

        return redirect()->route('perfil.edit')->with('status', 'Perfil atualizado.');
    }

    public function foto(Request $request)
    {
        return Imagens::resposta($request->user()->foto_path);
    }

    public function revogarDispositivo(Request $request, int $dispositivo): RedirectResponse
    {
        // Escopo pelo usuario: ninguem revoga dispositivo de outra pessoa.
        $registro = DispositivoConfiavel::where('user_id', $request->user()->id)->findOrFail($dispositivo);
        Auditoria::registrar('dispositivo_confiavel_revogado', $request->user(), ['dispositivo' => $registro->nome]);
        $registro->delete();

        return back()->with('status', 'Dispositivo removido. O código de 2FA volta a ser pedido nele.');
    }

    public function revogarTodosDispositivos(Request $request): RedirectResponse
    {
        $total = DispositivoConfiavel::revogarTodos($request->user());
        if ($total > 0) {
            Auditoria::registrar('dispositivos_confiaveis_revogados', $request->user(), ['motivo' => 'pelo_usuario', 'total' => $total]);
        }

        return back()->with('status', 'Todos os dispositivos foram removidos.');
    }
}
