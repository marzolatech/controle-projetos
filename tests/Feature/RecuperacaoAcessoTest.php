<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Convite;
use App\Models\DispositivoConfiavel;
use App\Models\Empresa;
use App\Models\User;
use App\Notifications\ConviteNotification;
use App\Notifications\RedefinirSenhaNotification;
use App\Notifications\SenhaAlteradaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RecuperacaoAcessoTest extends TestCase
{
    use RefreshDatabase;

    private const NOVA = 'NovaSenhaMuitoForte!2027';

    protected function setUp(): void
    {
        parent::setUp();
        config(['seguranca.email_ativo' => true]);
        Notification::fake();
    }

    private function usuario(Empresa $empresa, string $cargo, array $extra = []): User
    {
        return User::factory()->comDoisFatores()->create(array_merge([
            'empresa_id' => $empresa->id,
            'cargo_id' => $empresa->cargo($cargo)->id,
        ], $extra));
    }

    private function como(User $u): static
    {
        return $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function empresa(string $nome = 'Indústria Alfa'): Empresa
    {
        return Empresa::create(['nome' => $nome]);
    }

    public function test_esqueci_a_senha_responde_igual_exista_o_e_mail_ou_nao(): void
    {
        $u = $this->usuario($this->empresa(), 'Leitor');

        $this->get('/forgot-password')->assertOk()->assertSee('Enviar link');

        $a = $this->post('/forgot-password', ['email' => $u->email]);
        $b = $this->post('/forgot-password', ['email' => 'ninguem@exemplo.com']);

        $a->assertSessionHas('status');
        $this->assertSame(session('status'), $b->getSession()->get('status'));
        $b->assertSessionHasNoErrors();
        Notification::assertSentTo($u, RedefinirSenhaNotification::class);
        Notification::assertCount(1);
    }

    public function test_conta_desativada_ou_empresa_inativa_nao_recebe_link(): void
    {
        $empresa = $this->empresa();
        $desativado = $this->usuario($empresa, 'Leitor', ['ativo' => false]);
        $this->post('/forgot-password', ['email' => $desativado->email])->assertSessionHas('status');

        $empresa->forceFill(['ativa' => false])->save();
        $deEmpresaInativa = $this->usuario($empresa, 'Leitor');
        $this->post('/forgot-password', ['email' => $deEmpresaInativa->email])->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_sem_e_mail_configurado_nada_e_enviado_e_o_login_usa_a_janela(): void
    {
        config(['seguranca.email_ativo' => false]);
        $u = $this->usuario($this->empresa(), 'Leitor');

        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHas('status');
        Notification::assertNothingSent();
        $this->get('/login')->assertSee('data-modal="ajuda-acesso"', false)->assertDontSee(route('password.request'), false);
    }

    public function test_link_redefine_a_senha_derruba_dispositivos_avisa_e_exige_2fa_de_novo(): void
    {
        $u = $this->usuario($this->empresa(), 'Leitor');
        DispositivoConfiavel::confiar($u, request());
        $this->assertSame(1, DispositivoConfiavel::where('user_id', $u->id)->count());

        $token = Password::broker()->createToken($u);
        $this->get("/reset-password/{$token}?email=".urlencode($u->email))->assertOk()->assertSee('Nova senha');

        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => self::NOVA, 'password_confirmation' => self::NOVA])
            ->assertRedirect(route('login'));

        $u->refresh();
        $this->assertTrue(password_verify(self::NOVA, $u->password));
        $this->assertSame(0, DispositivoConfiavel::where('user_id', $u->id)->count());
        $this->assertTrue($u->temDoisFatoresConfirmado(), 'a senha nova nao tira o 2FA');
        $this->assertNotNull(Auditoria::where('acao', 'senha_redefinida')->first());
        Notification::assertSentTo($u, SenhaAlteradaNotification::class);

        // o link e de uso unico
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'OutraSenhaForte!2028', 'password_confirmation' => 'OutraSenhaForte!2028'])
            ->assertSessionHasErrors('email');

        // com a senha nova o login ainda pede o codigo
        $this->post('/login', ['email' => $u->email, 'password' => self::NOVA])->assertRedirect(route('two-factor.login'));
    }

    public function test_senha_fraca_e_recusada_na_redefinicao(): void
    {
        $u = $this->usuario($this->empresa(), 'Leitor');
        $token = Password::broker()->createToken($u);

        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors('password');
    }

    public function test_pedidos_em_excesso_sao_limitados_com_mensagem_amigavel(): void
    {
        RateLimiter::clear('recuperacao:password.email:127.0.0.1');

        // varios pedidos seguidos (testes, engano) passam; o limite so pega abuso
        for ($i = 0; $i < 20; $i++) {
            $this->post('/forgot-password', ['email' => 'x@exemplo.com'])->assertSessionHasNoErrors();
        }

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'x@exemplo.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');
    }

    public function test_administrador_reenvia_o_acesso_para_o_e_mail_do_usuario(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');

        $this->como($admin)->post(route('equipe.usuarios.reenviar', $alvo->id))->assertSessionHasNoErrors();

        Notification::assertSentTo($alvo, RedefinirSenhaNotification::class);
        $this->assertFalse($alvo->fresh()->redefinir_2fa_pendente);
        $this->assertTrue($alvo->fresh()->temDoisFatoresConfirmado(), 'o autenticador so sai quando a pessoa usar o link');
        $this->assertNotNull(Auditoria::where('acao', 'acesso_reenviado')->first());
    }

    public function test_perdeu_o_autenticador_remove_o_2fa_so_ao_usar_o_link(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');

        $this->como($admin)->post(route('equipe.usuarios.reenviar', $alvo->id), ['redefinir_2fa' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($alvo->fresh()->temDoisFatoresConfirmado());

        $token = null;
        Notification::assertSentTo($alvo, RedefinirSenhaNotification::class, function ($n) use (&$token) {
            $r = new \ReflectionProperty($n, 'token');
            $token = $r->getValue($n);

            return true;
        });

        $this->flushSession();
        auth()->forgetGuards();
        $this->post('/reset-password', ['token' => $token, 'email' => $alvo->email, 'password' => self::NOVA, 'password_confirmation' => self::NOVA])
            ->assertRedirect(route('login'));

        $alvo->refresh();
        $this->assertFalse($alvo->temDoisFatoresConfirmado());
        $this->assertNull($alvo->two_factor_secret);
        $this->assertFalse($alvo->redefinir_2fa_pendente);
        Notification::assertSentTo($alvo, SenhaAlteradaNotification::class);

        // no proximo login a pessoa e levada a cadastrar o novo autenticador
        $this->post('/login', ['email' => $alvo->email, 'password' => self::NOVA])->assertRedirect();
        $this->get('/painel')->assertRedirect(route('seguranca.2fa'));
    }

    public function test_regras_de_quem_pode_reenviar_o_acesso(): void
    {
        $a = $this->empresa('A');
        $b = $this->empresa('B');
        $admin = $this->usuario($a, 'Administrador da empresa');
        $engenheiro = $this->usuario($a, 'Engenharia');
        $deOutra = $this->usuario($b, 'Leitor');

        // nao para si mesmo
        $this->como($admin)->post(route('equipe.usuarios.reenviar', $admin->id))->assertSessionHasErrors('usuario');
        // nao para outra empresa
        $this->como($admin)->post(route('equipe.usuarios.reenviar', $deOutra->id))->assertNotFound();
        // sem a permissao de gerenciar usuarios
        $leitor = $this->usuario($a, 'Leitor');
        $this->como($leitor)->post(route('equipe.usuarios.reenviar', $engenheiro->id))->assertForbidden();
        // sem confirmar a senha, vai para a confirmacao
        $this->flushSession();
        $this->actingAs($admin)->post(route('equipe.usuarios.reenviar', $engenheiro->id))->assertRedirect(route('password.confirm'));

        Notification::assertNothingSent();
    }

    public function test_sem_e_mail_configurado_o_reenvio_e_recusado_e_a_conta_inativa_tambem(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');

        config(['seguranca.email_ativo' => false]);
        $this->como($admin)->post(route('equipe.usuarios.reenviar', $alvo->id))->assertSessionHasErrors('usuario');

        config(['seguranca.email_ativo' => true]);
        $alvo->forceFill(['ativo' => false])->save();
        $this->como($admin)->post(route('equipe.usuarios.reenviar', $alvo->id))->assertSessionHasErrors('usuario');
        Notification::assertNothingSent();
    }

    public function test_reenvios_em_excesso_para_o_mesmo_usuario_sao_limitados(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');
        RateLimiter::clear('reenviar-acesso:'.$alvo->id);

        for ($i = 0; $i < 3; $i++) {
            $this->como($admin)->post(route('equipe.usuarios.reenviar', $alvo->id))->assertSessionHasNoErrors();
        }
        $this->como($admin)->post(route('equipe.usuarios.reenviar', $alvo->id))->assertSessionHasErrors('usuario');
    }

    public function test_administrador_do_sistema_reenvia_para_usuario_de_empresa_mas_nao_para_admin(): void
    {
        $empresa = $this->empresa();
        $adminEmpresa = $this->usuario($empresa, 'Administrador da empresa');
        $sistema = User::factory()->comDoisFatores()->admin()->create();
        $outroSistema = User::factory()->comDoisFatores()->admin()->create();

        $this->como($sistema)->post(route('admin.usuarios.reenviar', $adminEmpresa))->assertSessionHasNoErrors();
        Notification::assertSentTo($adminEmpresa, RedefinirSenhaNotification::class);

        $this->como($sistema)->post(route('admin.usuarios.reenviar', $outroSistema))->assertForbidden();
        $this->como($adminEmpresa)->post(route('admin.usuarios.reenviar', $adminEmpresa))->assertForbidden();
    }

    public function test_convite_vai_por_e_mail_e_o_link_nao_aparece_na_tela(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');

        $this->como($admin)->post(route('equipe.convidar'), ['nome' => 'Maria', 'email' => 'maria@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('link_convite');

        Notification::assertSentOnDemand(ConviteNotification::class, fn ($n, $canais, $para) => $para->routes['mail'] === 'maria@alfa.com');
        $this->assertSame(1, Convite::count());
    }

    public function test_sem_e_mail_o_convite_continua_mostrando_o_link_uma_vez(): void
    {
        config(['seguranca.email_ativo' => false]);
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');

        $this->como($admin)->post(route('equipe.convidar'), ['nome' => 'Maria', 'email' => 'maria@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHas('link_convite');
        Notification::assertNothingSent();
    }
}
