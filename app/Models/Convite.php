<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Convite extends Model
{
    public const VALIDADE_HORAS = 24;

    protected $fillable = ['nome', 'email'];

    protected function casts(): array
    {
        return ['expira_em' => 'datetime', 'usado_em' => 'datetime'];
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public static function hashDoToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Cria o convite e devolve [convite, token]. O token em claro nao e salvo.
     *
     * @return array{0: Convite, 1: string}
     */
    public static function emitir(Empresa $empresa, string $nome, string $email, ?int $criadoPor, ?int $cargoId = null): array
    {
        $token = Str::random(48);

        $convite = new self(['nome' => $nome, 'email' => strtolower($email)]);
        $convite->empresa_id = $empresa->id;
        $convite->token_hash = self::hashDoToken($token);
        $convite->expira_em = now()->addHours(self::VALIDADE_HORAS);
        $convite->criado_por = $criadoPor;
        $convite->cargo_id = $cargoId;
        $convite->save();

        return [$convite, $token];
    }

    public static function buscarPorToken(string $token): ?self
    {
        return self::where('token_hash', self::hashDoToken($token))->first();
    }

    public function scopePendentes(Builder $consulta): Builder
    {
        return $consulta->whereNull('usado_em')->where('expira_em', '>', now());
    }

    public function estaValido(): bool
    {
        return $this->usado_em === null && $this->expira_em->isFuture();
    }
}
