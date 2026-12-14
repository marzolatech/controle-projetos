<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Cargo;
use App\Models\Convite;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ConviteService
{
    /**
     * Cria o convite aplicando as regras comuns (administrador do sistema e da empresa).
     *
     * @return array{0: Convite, 1: string} convite e token em claro (mostrar uma unica vez)
     *
     * @throws ValidationException
     */
    public static function criar(Empresa $empresa, string $nome, string $email, int $cargoId, ?User $por): array
    {
        $email = strtolower($email);

        if (! $empresa->ativa) {
            self::falhar('A empresa está desativada.');
        }

        if (! Cargo::daEmpresa($empresa->id)->whereKey($cargoId)->exists()) {
            self::falhar('Escolha um cargo desta empresa.', 'cargo_id');
        }

        if (User::where('email', $email)->exists()) {
            self::falhar('Já existe um usuário com este e-mail.');
        }

        if ($empresa->convites()->pendentes()->where('email', $email)->exists()) {
            self::falhar('Já existe um convite pendente para este e-mail.');
        }

        if ($empresa->vagasDisponiveis() < 1) {
            self::falhar('Limite de '.Empresa::LIMITE_USUARIOS.' usuários (contando convites pendentes) atingido.');
        }

        [$convite, $token] = Convite::emitir($empresa, $nome, $email, $por?->id, $cargoId);
        Auditoria::registrar('convite_criado', $convite, [
            'email' => $email,
            'cargo' => $convite->cargo?->nome,
            'expira_em' => $convite->expira_em->toDateTimeString(),
        ], $empresa->id, $por?->id);

        return [$convite, $token];
    }

    private static function falhar(string $mensagem, string $campo = 'email'): never
    {
        throw ValidationException::withMessages([$campo => $mensagem]);
    }
}
