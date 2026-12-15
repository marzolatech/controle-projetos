<?php

namespace App\Actions\Fortify;

use App\Models\Auditoria;
use App\Models\User;
use App\Notifications\SenhaAlteradaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Valida e redefine a senha esquecida. Se o administrador pediu, remove tambem o autenticador
     * (a pessoa cadastra outro no proximo login). Derruba sessoes abertas e avisa por e-mail.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $removeu2fa = $user->redefinir_2fa_pendente;

        $user->forceFill(['password' => Hash::make($input['password'])]);

        if ($removeu2fa) {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'redefinir_2fa_pendente' => false,
            ]);
        }

        $user->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        Auditoria::registrar('senha_redefinida', $user, ['autenticador_removido' => $removeu2fa], $user->empresa_id, $user->id);

        if (config('seguranca.email_ativo')) {
            try {
                $user->notify(new SenhaAlteradaNotification($removeu2fa));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
