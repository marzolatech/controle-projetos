<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\RedefinirSenhaNotification;
use App\Support\Permissoes;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected static function booted(): void
    {
        // Trocou a senha, mudou o 2FA ou desativou a conta: nenhum dispositivo continua confiavel.
        static::updated(function (User $usuario) {
            if ($usuario->wasChanged(['password', 'two_factor_secret']) || ($usuario->wasChanged('ativo') && ! $usuario->ativo)) {
                DispositivoConfiavel::revogarTodos($usuario);
            }
        });
    }

    /** Link de redefinicao por e-mail (esqueci a senha). Conta inativa nao recebe nada. */
    public function sendPasswordResetNotification($token): void
    {
        if (! config('seguranca.email_ativo') || ! $this->podeAcessar()) {
            return;
        }

        try {
            $this->notify(new RedefinirSenhaNotification($token));
        } catch (\Throwable $e) {
            report($e); // a tela responde igual, tenha o envio funcionado ou nao
        }
    }

    /** Iniciais para o avatar quando nao ha foto. */
    public function iniciais(): string
    {
        $partes = preg_split('/\s+/u', trim($this->name)) ?: [];
        $letras = mb_substr($partes[0] ?? '?', 0, 1).(count($partes) > 1 ? mb_substr(end($partes), 0, 1) : '');

        return mb_strtoupper($letras);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    public function ehAdministradorDaEmpresa(): bool
    {
        return $this->empresa_id !== null && $this->cargo?->administrador === true;
    }

    /**
     * Permissao efetiva: negar por padrao. Administrador do sistema (sem empresa) nao tem
     * permissoes de dados de projeto. Ajuste por usuario vale sobre o cargo.
     */
    public function temPermissao(string $codigo): bool
    {
        if (! $this->ativo || $this->empresa_id === null || ! Permissoes::existe($codigo) || ! $this->cargo) {
            return false;
        }

        if ($this->cargo->administrador) {
            return true;
        }

        $ajustes = $this->permissoes_ajustes ?? [];
        if (array_key_exists($codigo, $ajustes)) {
            return (bool) $ajustes[$codigo];
        }

        return in_array($codigo, $this->cargo->permissoes ?? [], true);
    }

    /** Anti-escalonamento: so quem tem uma permissao (ou e administrador da empresa) pode concede-la. */
    public function podeConceder(array $codigos): bool
    {
        return $this->ehAdministradorDaEmpresa() || array_diff($codigos, $this->permissoesEfetivas()) === [];
    }

    /** @return list<string> */
    public function permissoesEfetivas(): array
    {
        return array_values(array_filter(Permissoes::codigos(), fn ($c) => $this->temPermissao($c)));
    }

    /** Conta ativa e, se for de empresa, empresa ativa tambem. */
    public function podeAcessar(): bool
    {
        return $this->ativo && ($this->empresa_id === null || $this->empresa?->ativa === true);
    }

    public function temDoisFatoresConfirmado(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** Valores padrao tambem para instancias recem-criadas (o default do banco so vale apos recarregar). */
    protected $attributes = [
        'is_admin' => false,
        'ativo' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'ativo' => 'boolean',
            'redefinir_2fa_pendente' => 'boolean',
            'data_nascimento' => 'date',
            'permissoes_ajustes' => 'array',
        ];
    }
}
