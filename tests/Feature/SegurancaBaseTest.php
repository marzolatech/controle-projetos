<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Tests\TestCase;

class SegurancaBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_resposta_web_traz_cabecalhos_de_seguranca(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy');
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_cadastro_publico_esta_desativado(): void
    {
        $this->post('/register', [
            'name' => 'Teste',
            'email' => 'teste@example.com',
            'password' => 'SenhaForte!12345',
            'password_confirmation' => 'SenhaForte!12345',
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_usuario_suporta_2fa(): void
    {
        $this->assertContains(
            TwoFactorAuthenticatable::class,
            class_uses_recursive(User::class)
        );
    }

    public function test_index_desliga_o_jit_do_pcre_na_hospedagem_compartilhada(): void
    {
        $index = file_get_contents(base_path('public/index.php'));

        $this->assertStringContainsString("ini_set('pcre.jit', '0');", $index);
        $this->assertLessThan(strpos($index, 'LARAVEL_START'), strpos($index, "ini_set('pcre.jit'"));
    }
}
