<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CriarAdmin extends Command
{
    protected $signature = 'app:criar-admin {--nome= : Nome do administrador} {--email= : E-mail do administrador}';

    protected $description = 'Cria o primeiro administrador (a senha e pedida no terminal, nunca como argumento)';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Execute em terminal interativo: a senha nao pode ser passada como argumento.');

            return self::FAILURE;
        }

        if (User::query()->exists()) {
            $this->error('Ja existem usuarios. Este comando cria apenas o primeiro administrador.');

            return self::FAILURE;
        }

        $nome = $this->option('nome') ?: $this->ask('Nome');
        $email = strtolower((string) ($this->option('email') ?: $this->ask('E-mail')));
        $senha = (string) $this->secret('Senha (minimo 14 caracteres, com maiuscula, minuscula, numero e simbolo)');
        $confirmacao = (string) $this->secret('Repita a senha');

        $validador = Validator::make(
            ['name' => $nome, 'email' => $email, 'password' => $senha, 'password_confirmation' => $confirmacao],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(14)->mixedCase()->numbers()->symbols()],
            ],
            [], ['name' => 'nome', 'email' => 'e-mail', 'password' => 'senha'],
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $erro) {
                $this->error($erro);
            }

            return self::FAILURE;
        }

        $usuario = new User(['name' => $nome, 'email' => $email, 'password' => $senha]);
        $usuario->is_admin = true;
        $usuario->email_verified_at = now();
        $usuario->save();

        $this->info("Administrador {$email} criado. No primeiro acesso sera obrigatorio ativar o 2FA.");

        return self::SUCCESS;
    }
}
