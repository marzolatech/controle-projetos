<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA_FORTE = 'SenhaMuitoForte!2026';

    private function usuarioComDoisFatores(): User
    {
        $usuario = User::factory()->create();
        $usuario->forceFill([
            'two_factor_secret' => encrypt('SEGREDOTESTE234567'),
            'two_factor_recovery_codes' => encrypt(json_encode(['a-1'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $usuario;
    }

    public function test_tela_de_login_abre_sem_js_inline(): void
    {
        $this->get('/login')->assertOk()->assertSee('Entrar')->assertDontSee('<script>', false);
    }

    public function test_painel_exige_login(): void
    {
        $this->get('/painel')->assertRedirect('/login');
    }

    public function test_usuario_sem_2fa_e_levado_a_ativacao(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/painel')
            ->assertRedirect(route('seguranca.2fa'));
    }

    public function test_tela_de_ativacao_do_2fa_abre_para_usuario_logado(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seguranca.2fa'))
            ->assertOk()
            ->assertSee('dois-fatores.js');
    }

    public function test_tela_de_ativacao_do_2fa_fica_dentro_do_painel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('seguranca.2fa'))
            ->assertOk()
            ->assertSee('class="barra-topo"', false)
            ->assertSee('id="menu-lateral"', false)
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_desafio_de_2fa_so_tem_o_campo_do_codigo_e_a_ajuda_de_acesso(): void
    {
        $u = $this->usuarioComDoisFatores();
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);

        $this->get('/two-factor-challenge')->assertOk()
            ->assertSee('name="code"', false)
            ->assertDontSee('recovery_code', false)
            ->assertSee('id="ajuda-acesso"', false)
            ->assertSee('administrador da sua empresa');
    }

    public function test_login_tem_esqueci_a_senha_em_janela_modal(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('data-modal="ajuda-acesso"', false)
            ->assertSee('Gestão de Engenharia');
    }

    public function test_cabecalho_do_painel_tem_ajuda(): void
    {
        $this->actingAs($this->usuarioComDoisFatores())->get('/painel')->assertOk()
            ->assertSee('data-modal="ajuda"', false)
            ->assertSee('id="ajuda"', false);
    }

    public function test_tela_de_login_tem_barra_escura_e_botao_de_ver_senha(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Acesso ao sistema')
            ->assertSee('js/senha-olho.js', false)
            ->assertSee('Entrar no sistema')
            ->assertDontSee('style=', false);
    }

    public function test_usuario_com_2fa_acessa_o_painel(): void
    {
        $this->actingAs($this->usuarioComDoisFatores())->get('/painel')->assertOk();
    }

    public function test_ativacao_do_2fa_exige_confirmar_senha(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/user/two-factor-authentication')
            ->assertStatus(423);
    }

    public function test_fluxo_completo_de_ativacao_do_2fa(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->withSession(['auth.password_confirmed_at' => time()]);

        $this->postJson('/user/two-factor-authentication')->assertSuccessful();
        $this->getJson('/user/two-factor-qr-code')->assertOk()->assertJsonStructure(['svg', 'url']);

        $segredo = $this->getJson('/user/two-factor-secret-key')->assertOk()->json('secretKey');
        $codigo = (new Google2FA)->getCurrentOtp($segredo);

        $this->postJson('/user/confirmed-two-factor-authentication', ['code' => '000000'])->assertStatus(422);
        $this->postJson('/user/confirmed-two-factor-authentication', ['code' => $codigo])->assertSuccessful();

        $this->assertTrue($usuario->fresh()->temDoisFatoresConfirmado());
        $this->getJson('/user/two-factor-recovery-codes')->assertOk()->assertJsonCount(8);
        $this->get('/painel')->assertOk();
    }

    public function test_comando_cria_primeiro_admin(): void
    {
        $this->artisan('app:criar-admin', ['--nome' => 'Admin', '--email' => 'Admin@Example.com'])
            ->expectsQuestion('Senha (minimo 14 caracteres, com maiuscula, minuscula, numero e simbolo)', self::SENHA_FORTE)
            ->expectsQuestion('Repita a senha', self::SENHA_FORTE)
            ->assertSuccessful();

        $usuario = User::firstOrFail();
        $this->assertSame('admin@example.com', $usuario->email);
        $this->assertTrue($usuario->is_admin);
        $this->assertFalse($usuario->temDoisFatoresConfirmado());
        $this->assertNotSame(self::SENHA_FORTE, $usuario->password);
    }

    public function test_comando_rejeita_senha_fraca(): void
    {
        $this->artisan('app:criar-admin', ['--nome' => 'Admin', '--email' => 'admin@example.com'])
            ->expectsQuestion('Senha (minimo 14 caracteres, com maiuscula, minuscula, numero e simbolo)', 'curta')
            ->expectsQuestion('Repita a senha', 'curta')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_comando_rejeita_senhas_diferentes(): void
    {
        $this->artisan('app:criar-admin', ['--nome' => 'Admin', '--email' => 'admin@example.com'])
            ->expectsQuestion('Senha (minimo 14 caracteres, com maiuscula, minuscula, numero e simbolo)', self::SENHA_FORTE)
            ->expectsQuestion('Repita a senha', self::SENHA_FORTE.'x')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_comando_recusa_quando_ja_existe_usuario(): void
    {
        User::factory()->create();

        $this->artisan('app:criar-admin', ['--nome' => 'Outro', '--email' => 'outro@example.com'])
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_css_e_js_levam_a_versao_do_arquivo_para_nao_usar_copia_antiga(): void
    {
        $this->get('/login')->assertOk()->assertSeeText('Acesso ao sistema');

        $html = $this->get('/login')->getContent();
        $this->assertMatchesRegularExpression('#/v[0-9a-f]{8}/css/app\.css#', $html);
        $this->assertMatchesRegularExpression('#/v[0-9a-f]{8}/js/senha-olho\.js#', $html);
    }
}
