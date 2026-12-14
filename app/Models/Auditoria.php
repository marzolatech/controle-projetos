<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Trilha de auditoria somente de insercao, com encadeamento de hashes
 * (ISO 27001 A.8.15). Nunca registre senhas, tokens ou codigos aqui.
 */
class Auditoria extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $table = 'auditoria';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['dados' => 'array', 'criado_em' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A trilha de auditoria nao pode ser alterada.'));
        static::deleting(fn () => throw new LogicException('A trilha de auditoria nao pode ser apagada.'));
    }

    public static function registrar(string $acao, ?Model $alvo = null, array $dados = [], ?int $empresaId = null, ?int $usuarioId = null): self
    {
        $requisicao = app()->bound('request') ? request() : null;
        $usuarioId ??= auth()->id();

        return DB::transaction(function () use ($acao, $alvo, $dados, $empresaId, $usuarioId, $requisicao) {
            $anterior = self::query()->orderByDesc('id')->lockForUpdate()->first();

            $registro = new self([
                'user_id' => $usuarioId,
                'empresa_id' => $empresaId ?? ($alvo instanceof Empresa ? $alvo->id : ($alvo?->empresa_id ?? null)),
                'acao' => $acao,
                'alvo_tipo' => $alvo ? class_basename($alvo) : null,
                'alvo_id' => $alvo?->getKey(),
                'ip' => $requisicao?->ip(),
                'user_agent' => $requisicao ? mb_substr((string) $requisicao->userAgent(), 0, 255) : null,
                'dados' => $dados ?: null,
                'hash_anterior' => $anterior?->hash,
            ]);
            $registro->criado_em = now();
            $registro->hash = $registro->calcularHash();
            $registro->save();

            return $registro;
        });
    }

    public function calcularHash(): string
    {
        return hash('sha256', json_encode([
            $this->hash_anterior,
            $this->user_id,
            $this->empresa_id,
            $this->acao,
            $this->alvo_tipo,
            $this->alvo_id,
            $this->dados,
            $this->criado_em?->format('Y-m-d H:i:s'),
        ]));
    }

    /** @return array{ok: bool, falha_em: int|null} */
    public static function verificarCadeia(): array
    {
        $anterior = null;

        foreach (self::query()->orderBy('id')->cursor() as $registro) {
            if ($registro->hash_anterior !== $anterior || $registro->hash !== $registro->calcularHash()) {
                return ['ok' => false, 'falha_em' => $registro->id];
            }
            $anterior = $registro->hash;
        }

        return ['ok' => true, 'falha_em' => null];
    }
}
