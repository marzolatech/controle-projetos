<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\DispositivoConfiavel;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class DispositivoConfiavelTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'SenhaMuitoForte!2026';

    private const SEGREDO = 'JBSWY3DPEHPK3PXP';

    private function usuario(array $extra = []): User
    {
        $empresa = Empresa::create(['nome' => 'Alfa']);

        return User::factory()->comDoisFatores()->create(array_merge([
            'empresa_id' => $empresa->id,
            'cargo_id' => $empresa->cargo('Administrador da empresa')->id,
            'password' => self::SENHA,
            'two_factor_secret' => encrypt(self::SEGREDO),
        ], $extra));
    }

    private function codigo(): string
    {
        return (new Google2FA)->getCurrentOtp(self::SEGREDO);
    }

    /** Faz login + 2FA com o codigo do aplicativo e devolve o token do cookie (ou null). */
    private function entrarConfiando(User $u, bool $marcar = true): ?string
    {
        // O Fortify recusa reutilizar o mesmo codigo na mesma janela (anti-replay); aqui reiniciamos.
        Cache::flush();
        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA])->assertRedirect(route('two-factor.login'));
        $resposta = $this->post('/two-factor-challenge', array_filter(['code' => $this->codigo(), 'confiar_dispositivo' => $marcar ? '1' : null]));
        $resposta->assertRedirect();

        return $this->tokenDoCookie($resposta, $u);
    }

    private function tokenDoCookie(TestResponse $resposta, User $u): ?string
    {
        $cookie = $resposta->getCookie(DispositivoConfiavel::nomeDoCookie($u), false);
        if (! $cookie) {
            return null;
        }

        $aberto = app('encrypter')->decrypt($cookie->getValue(), false);

        return explode('|', $aberto, 2)[1];
    }

    private function sairDoNavegador(): void
    {
        // Na vida real cada requisicao e um processo novo; no teste a fila de cookies sobrevive.
        Cookie::flushQueuedCookies();
        $this->post('/logout');
        $this->flushSession();
    }

    public function test_tela_de_desafio_oferece_a_opcao_desmarcada(): void
    {
        $u = $this->usuario();
        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA]);

        $this->get('/two-factor-challenge')->assertOk()->assertSee('confiar_dispositivo')->assertDontSee('checked');
    }

    public function test_sem_marcar_a_opcao_nada_e_guardado(): void
    {
        $u = $this->usuario();

        $this->assertNull($this->entrarConfiando($u, false));
        $this->assertSame(0, DispositivoConfiavel::count());
    }

    public function test_marcando_a_opcao_cria_registro_com_hash_e_cookie_httponly(): void
    {
        $u = $this->usuario();
        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA]);
        $resposta = $this->post('/two-factor-challenge', ['code' => $this->codigo(), 'confiar_dispositivo' => '1']);

        $token = $this->tokenDoCookie($resposta, $u);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertTrue($resposta->getCookie(DispositivoConfiavel::nomeDoCookie($u), false)->isHttpOnly());

        $registro = DispositivoConfiavel::firstOrFail();
        $this->assertSame(hash('sha256', $token), $registro->token_hash);
        $this->assertNotSame($token, $registro->token_hash);
        $this->assertTrue($registro->expira_em->between(now()->addDays(29), now()->addDays(31)));
        $this->assertTrue(Auditoria::where('acao', 'dispositivo_confiavel_criado')->exists());
    }

    public function test_dispositivo_confiavel_pula_o_desafio_mas_exige_senha(): void
    {
        $u = $this->usuario();
        $token = $this->entrarConfiando($u);
        $this->sairDoNavegador();

        $this->withCookie(DispositivoConfiavel::nomeDoCookie($u), $token);

        $this->post('/login', ['email' => $u->email, 'password' => 'senha-errada'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->assertTrue(Auditoria::where('acao', 'login_dispositivo_confiavel')->exists());
    }

    public function test_sem_o_cookie_o_desafio_continua(): void
    {
        $u = $this->usuario();
        $this->entrarConfiando($u);
        $this->sairDoNavegador();
        $this->flushHeaders();

        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_token_adulterado_ou_de_outro_usuario_nao_vale(): void
    {
        $u = $this->usuario();
        $outro = $this->usuario();
        $tokenOutro = $this->entrarConfiando($outro);
        $this->sairDoNavegador();

        foreach ([str_repeat('a', 64), 'curto', $tokenOutro] as $token) {
            $this->withCookie(DispositivoConfiavel::nomeDoCookie($u), $token);
            $this->post('/login', ['email' => $u->email, 'password' => self::SENHA])->assertRedirect(route('two-factor.login'));
            $this->assertGuest();
        }
    }

    public function test_dispositivo_expirado_nao_vale(): void
    {
        $u = $this->usuario();
        $token = $this->entrarConfiando($u);
        $this->sairDoNavegador();
        DispositivoConfiavel::query()->update(['expira_em' => now()->subMinute()]);

        $this->withCookie(DispositivoConfiavel::nomeDoCookie($u), $token);
        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA])->assertRedirect(route('two-factor.login'));
    }

    public function test_codigo_de_recuperacao_nao_cria_confianca_e_derruba_as_existentes(): void
    {
        $u = $this->usuario();
        $this->entrarConfiando($u);
        $this->sairDoNavegador();
        $this->assertSame(1, DispositivoConfiavel::count());

        $this->flushHeaders();
        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA]);
        $resposta = $this->post('/two-factor-challenge', ['recovery_code' => 'a-1', 'confiar_dispositivo' => '1']);

        $this->assertNull($this->tokenDoCookie($resposta, $u));
        $this->assertSame(0, DispositivoConfiavel::count());
    }

    public function test_trocar_senha_mudar_2fa_ou_desativar_conta_revoga_tudo(): void
    {
        foreach ([
            fn (User $u) => $u->forceFill(['password' => 'OutraSenhaForte!2027'])->save(),
            fn (User $u) => $u->forceFill(['two_factor_secret' => encrypt('KRSXG5CTMVRXEZLU')])->save(),
            fn (User $u) => $u->forceFill(['ativo' => false])->save(),
        ] as $acao) {
            $u = $this->usuario();
            $this->entrarConfiando($u);
            $this->sairDoNavegador();
            $this->assertSame(1, DispositivoConfiavel::where('user_id', $u->id)->count());

            $acao($u);

            $this->assertSame(0, DispositivoConfiavel::where('user_id', $u->id)->count());
        }
    }

    public function test_editar_o_perfil_nao_revoga(): void
    {
        $u = $this->usuario();
        $this->entrarConfiando($u);

        $this->post('/perfil', ['name' => 'Novo Nome']);

        $this->assertSame(1, DispositivoConfiavel::count());
    }

    public function test_administrador_do_sistema_nao_pode_confiar_em_dispositivo(): void
    {
        $admin = $this->usuario(['is_admin' => true, 'empresa_id' => null, 'cargo_id' => null]);

        $this->assertNull($this->entrarConfiando($admin));
        $this->assertSame(0, DispositivoConfiavel::count());
    }

    public function test_recurso_desligado_por_configuracao(): void
    {
        config(['seguranca.dispositivo_confiavel_dias' => 0]);
        $u = $this->usuario();
        $this->post('/login', ['email' => $u->email, 'password' => self::SENHA]);

        $this->get('/two-factor-challenge')->assertDontSee('confiar_dispositivo');
        $this->assertNull($this->tokenDoCookie($this->post('/two-factor-challenge', ['code' => $this->codigo(), 'confiar_dispositivo' => '1']), $u));
        $this->assertSame(0, DispositivoConfiavel::count());
    }

    public function test_limite_de_dispositivos_por_usuario_mantem_os_mais_recentes(): void
    {
        $u = $this->usuario();
        for ($i = 0; $i < 7; $i++) {
            DispositivoConfiavel::confiar($u, request());
        }

        $this->assertSame(5, DispositivoConfiavel::where('user_id', $u->id)->count());
    }

    public function test_usuario_remove_o_proprio_dispositivo_e_nao_o_de_outro(): void
    {
        $u = $this->usuario();
        $outro = $this->usuario();
        DispositivoConfiavel::confiar($u, request());
        DispositivoConfiavel::confiar($outro, request());
        $meu = DispositivoConfiavel::where('user_id', $u->id)->first();
        $dele = DispositivoConfiavel::where('user_id', $outro->id)->first();

        $this->actingAs($u)->get('/perfil')->assertOk()->assertSee('Dispositivos confiáveis');
        $this->actingAs($u)->post("/perfil/dispositivos/{$dele->id}/revogar")->assertNotFound();
        $this->assertSame(2, DispositivoConfiavel::count());

        $this->actingAs($u)->post("/perfil/dispositivos/{$meu->id}/revogar")->assertRedirect();
        $this->assertSame(1, DispositivoConfiavel::count());
        $this->assertTrue(Auditoria::where('acao', 'dispositivo_confiavel_revogado')->exists());
    }

    public function test_remover_todos(): void
    {
        $u = $this->usuario();
        DispositivoConfiavel::confiar($u, request());
        DispositivoConfiavel::confiar($u, request());

        $this->actingAs($u)->post('/perfil/dispositivos/revogar-todos')->assertRedirect();

        $this->assertSame(0, DispositivoConfiavel::where('user_id', $u->id)->count());
    }

    public function test_acoes_sensiveis_continuam_pedindo_senha_em_dispositivo_confiavel(): void
    {
        $u = $this->usuario();
        $this->entrarConfiando($u);

        $this->postJson('/user/two-factor-authentication')->assertStatus(423);
    }
}
