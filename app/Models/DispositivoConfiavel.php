<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Navegador que passou pelo 2FA e foi marcado como confiavel. O cookie guarda um token
 * aleatorio; o banco guarda so o hash. A confianca expira, e some quando a senha ou o 2FA
 * mudam, quando um codigo de recuperacao e usado, quando a conta e desativada ou na revogacao.
 */
class DispositivoConfiavel extends Model
{
    protected $table = 'dispositivos_confiaveis';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['ultimo_uso_em' => 'datetime', 'expira_em' => 'datetime'];
    }

    public static function habilitado(): bool
    {
        return config('seguranca.dispositivo_confiavel_dias') > 0;
    }

    /** O administrador do sistema nunca usa este recurso: e a conta de maior privilegio. */
    public static function permitidoPara(User $usuario): bool
    {
        return self::habilitado() && ! $usuario->is_admin;
    }

    public static function nomeDoCookie(User $usuario): string
    {
        return 'dc_'.$usuario->id;
    }

    public static function hashDoToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Cria o registro e enfileira o cookie na resposta. */
    public static function confiar(User $usuario, Request $request): self
    {
        $token = bin2hex(random_bytes(32));
        $dias = (int) config('seguranca.dispositivo_confiavel_dias');

        $registro = new self;
        $registro->user_id = $usuario->id;
        $registro->token_hash = self::hashDoToken($token);
        $registro->nome = self::descrever((string) $request->userAgent());
        $registro->ultimo_uso_em = now();
        $registro->expira_em = now()->addDays($dias);
        $registro->save();

        // Mantem so os mais recentes.
        $excedentes = self::where('user_id', $usuario->id)->orderByDesc('id')->pluck('id')->slice((int) config('seguranca.dispositivos_por_usuario'));
        if ($excedentes->isNotEmpty()) {
            self::whereIn('id', $excedentes)->delete();
        }

        Cookie::queue(Cookie::make(
            self::nomeDoCookie($usuario),
            $token,
            $dias * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,   // HttpOnly
            false,
            'lax',
        ));

        return $registro;
    }

    /** Devolve o registro valido deste navegador para este usuario, ou null. */
    public static function valido(User $usuario, Request $request): ?self
    {
        if (! self::permitidoPara($usuario)) {
            return null;
        }

        $token = $request->cookie(self::nomeDoCookie($usuario));
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return self::where('user_id', $usuario->id)
            ->where('token_hash', self::hashDoToken($token))
            ->where('expira_em', '>', now())
            ->first();
    }

    public static function revogarTodos(User $usuario): int
    {
        return self::where('user_id', $usuario->id)->delete();
    }

    public function ehDesteNavegador(Request $request): bool
    {
        $token = $request->cookie('dc_'.$this->user_id);

        return is_string($token) && hash_equals($this->token_hash, self::hashDoToken($token));
    }

    /** "Chrome em Windows": so o necessario para a pessoa reconhecer o aparelho. */
    public static function descrever(string $agente): string
    {
        $navegador = match (true) {
            str_contains($agente, 'Edg/') => 'Edge',
            str_contains($agente, 'OPR/') || str_contains($agente, 'Opera') => 'Opera',
            str_contains($agente, 'Firefox/') => 'Firefox',
            str_contains($agente, 'Chrome/') => 'Chrome',
            str_contains($agente, 'Safari/') => 'Safari',
            default => 'Navegador',
        };
        $sistema = match (true) {
            str_contains($agente, 'Windows') => 'Windows',
            str_contains($agente, 'Android') => 'Android',
            str_contains($agente, 'iPhone') || str_contains($agente, 'iPad') => 'iOS',
            str_contains($agente, 'Mac OS') => 'macOS',
            str_contains($agente, 'Linux') => 'Linux',
            default => 'sistema desconhecido',
        };

        return "{$navegador} em {$sistema}";
    }
}
