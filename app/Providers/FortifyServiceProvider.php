<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\DesafioDoisFatoresComConfianca;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\RecuperacaoSenhaResposta;
use App\Http\Responses\SenhaRedefinidaResposta;
use App\Models\Auditoria;
use App\Models\DispositivoConfiavel;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, RecuperacaoSenhaResposta::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, RecuperacaoSenhaResposta::class);
        $this->app->bind(FailedPasswordResetResponse::class, SenhaRedefinidaResposta::class);
        $this->app->bind(PasswordResetResponse::class, SenhaRedefinidaResposta::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(DesafioDoisFatoresComConfianca::class);

        // Confiar no dispositivo: so com codigo do aplicativo (nunca com codigo de recuperacao)
        // e so se a pessoa marcou a opcao.
        Event::listen(ValidTwoFactorAuthenticationCodeProvided::class, function ($evento) {
            $requisicao = request();
            $usuario = $evento->user;

            if ($requisicao->boolean('confiar_dispositivo') && $requisicao->filled('code') && ! $requisicao->filled('recovery_code') && DispositivoConfiavel::permitidoPara($usuario)) {
                $dispositivo = DispositivoConfiavel::confiar($usuario, $requisicao);
                Auditoria::registrar('dispositivo_confiavel_criado', $usuario, ['dispositivo' => $dispositivo->nome], $usuario->empresa_id, $usuario->id);
            }
        });

        // Codigo de recuperacao usado costuma significar celular perdido: derruba a confianca.
        Event::listen(RecoveryCodeReplaced::class, function ($evento) {
            if (DispositivoConfiavel::revogarTodos($evento->user) > 0) {
                Auditoria::registrar('dispositivos_confiaveis_revogados', $evento->user, ['motivo' => 'codigo_de_recuperacao'], $evento->user->empresa_id, $evento->user->id);
            }
        });

        // Conta ou empresa inativa nao entra, mesmo com a senha certa.
        Fortify::authenticateUsing(function (Request $request) {
            $usuario = User::where('email', strtolower((string) $request->input('email')))->first();

            if ($usuario && Hash::check((string) $request->input('password'), $usuario->password) && $usuario->podeAcessar()) {
                return $usuario;
            }

            return null;
        });

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['token' => $request->route('token'), 'email' => $request->query('email')]));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }
}
