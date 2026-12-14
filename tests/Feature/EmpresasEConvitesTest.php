<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Convite;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class EmpresasEConvitesTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'SenhaMuitoForte!2026';

    private function admin(): User
    {
        return User::factory()->admin()->comDoisFatores()->create();
    }

    private function empresa(string $nome = 'Indústria Alfa'): Empresa
    {
        return Empresa::create(['nome' => $nome]);
    }

    private function tokenDoLink(string $link): string
    {
        return Str::afterLast($link, '/');
    }

    public function test_area_admin_exige_login_2fa_e_perfil_admin(): void
    {
        $this->get('/admin/empresas')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/admin/empresas')
            ->assertRedirect(route('seguranca.2fa'));

        $this->actingAs(User::factory()->comDoisFatores()->create(['empresa_id' => $this->empresa()->id]))
            ->get('/admin/empresas')->assertForbidden();

        $this->actingAs($this->admin())->get('/admin/empresas')->assertOk();
    }

    public function test_admin_cria_empresa_e_registra_na_auditoria(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/empresas', ['nome' => 'Indústria Beta', 'cnpj' => '12.345.678/0001-95'])
            ->assertRedirect();

        $empresa = Empresa::firstWhere('nome', 'Indústria Beta');
        $this->assertNotNull($empresa);
        $this->assertDatabaseHas('auditoria', ['acao' => 'empresa_criada', 'alvo_id' => $empresa->id]);
    }

    public function test_cnpj_invalido_e_rejeitado(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/empresas', ['nome' => 'X', 'cnpj' => '123'])
            ->assertSessionHasErrors('cnpj');
    }

    public function test_convite_guarda_so_o_hash_e_mostra_o_link_uma_vez(): void
    {
        $empresa = $this->empresa();

        $resposta = $this->actingAs($this->admin())
            ->followingRedirects()
            ->post("/admin/empresas/{$empresa->id}/convites", ['nome' => 'Maria', 'email' => 'Maria@Alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id]);

        $resposta->assertOk()->assertSee('/convite/');

        $convite = Convite::firstOrFail();
        $this->assertSame('maria@alfa.com', $convite->email);
        $this->assertSame(64, strlen($convite->token_hash));
        $this->assertTrue($convite->expira_em->between(now()->addHours(23), now()->addHours(25)));

        // Segunda visita: o link nao aparece mais.
        $this->get("/admin/empresas/{$empresa->id}")->assertOk()->assertDontSee('/convite/');
    }

    public function test_fluxo_completo_do_convite_ate_o_2fa(): void
    {
        $empresa = $this->empresa();
        $this->actingAs($this->admin())
            ->post("/admin/empresas/{$empresa->id}/convites", ['nome' => 'Maria', 'email' => 'maria@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id]);
        $token = $this->tokenDoLink(session('link_convite'));
        auth()->logout();

        $this->get("/convite/{$token}")->assertOk()->assertSee('maria@alfa.com');

        $this->post("/convite/{$token}", ['password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'maria@alfa.com']);

        $this->post("/convite/{$token}", ['password' => self::SENHA, 'password_confirmation' => self::SENHA])
            ->assertRedirect('/login');

        $usuario = User::firstWhere('email', 'maria@alfa.com');
        $this->assertSame($empresa->id, $usuario->empresa_id);
        $this->assertFalse($usuario->is_admin);
        $this->assertFalse($usuario->temDoisFatoresConfirmado());

        // Uso unico.
        $this->get("/convite/{$token}")->assertSee('não é válido');

        // Primeiro acesso cai na ativacao do 2FA.
        $this->post('/login', ['email' => 'maria@alfa.com', 'password' => self::SENHA])->assertRedirect('/painel');
        $this->get('/painel')->assertRedirect(route('seguranca.2fa'));
    }

    public function test_convite_expirado_ou_revogado_nao_funciona(): void
    {
        $empresa = $this->empresa();
        [$convite, $token] = Convite::emitir($empresa, 'Ana', 'ana@alfa.com', null);

        $convite->forceFill(['expira_em' => now()->subMinute()])->save();
        $this->get("/convite/{$token}")->assertSee('não é válido');
        $this->post("/convite/{$token}", ['password' => self::SENHA, 'password_confirmation' => self::SENHA]);
        $this->assertDatabaseMissing('users', ['email' => 'ana@alfa.com']);

        [$outro, $token2] = Convite::emitir($empresa, 'Bia', 'bia@alfa.com', null);
        $this->actingAs($this->admin())->delete("/admin/convites/{$outro->id}")->assertRedirect();
        auth()->logout();
        $this->get("/convite/{$token2}")->assertSee('não é válido');
    }

    public function test_token_inexistente_nao_funciona(): void
    {
        $this->get('/convite/'.Str::random(48))->assertOk()->assertSee('não é válido');
    }

    public function test_limite_de_cinco_usuarios_conta_convites_pendentes(): void
    {
        $empresa = $this->empresa();
        User::factory()->count(3)->create(['empresa_id' => $empresa->id]);
        Convite::emitir($empresa, 'P1', 'p1@alfa.com', null);
        $this->assertSame(1, $empresa->vagasDisponiveis());

        $admin = $this->admin();
        $this->actingAs($admin)->post("/admin/empresas/{$empresa->id}/convites", ['nome' => 'P2', 'email' => 'p2@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/empresas/{$empresa->id}/convites", ['nome' => 'P3', 'email' => 'p3@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, $empresa->fresh()->vagasDisponiveis());
        $this->assertDatabaseMissing('convites', ['email' => 'p3@alfa.com']);
    }

    public function test_nao_convida_email_ja_cadastrado_nem_em_empresa_desativada(): void
    {
        $empresa = $this->empresa();
        User::factory()->create(['email' => 'ja@alfa.com']);
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/empresas/{$empresa->id}/convites", ['nome' => 'J', 'email' => 'ja@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasErrors('email');

        $empresa->forceFill(['ativa' => false])->save();
        $this->actingAs($admin)->post("/admin/empresas/{$empresa->id}/convites", ['nome' => 'K', 'email' => 'k@alfa.com', 'cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasErrors('email');
    }

    public function test_usuario_desativado_ou_de_empresa_desativada_nao_entra(): void
    {
        $empresa = $this->empresa();
        $usuario = User::factory()->comDoisFatores()->create(['empresa_id' => $empresa->id, 'email' => 'u@alfa.com', 'password' => self::SENHA]);

        $usuario->forceFill(['ativo' => false])->save();
        $this->post('/login', ['email' => 'u@alfa.com', 'password' => self::SENHA])->assertSessionHasErrors('email');
        $this->assertGuest();

        $usuario->forceFill(['ativo' => true])->save();
        $empresa->forceFill(['ativa' => false])->save();
        $this->post('/login', ['email' => 'u@alfa.com', 'password' => self::SENHA])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sessao_aberta_e_derrubada_quando_a_conta_e_desativada(): void
    {
        $empresa = $this->empresa();
        $usuario = User::factory()->comDoisFatores()->create(['empresa_id' => $empresa->id]);

        $this->actingAs($usuario)->get('/painel')->assertOk();

        $usuario->forceFill(['ativo' => false])->save();
        $this->get('/painel')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_nao_desativa_a_si_mesmo_nem_outro_admin(): void
    {
        $admin = $this->admin();
        $outro = User::factory()->admin()->create();

        $this->actingAs($admin)->patch("/admin/usuarios/{$admin->id}/ativo")->assertSessionHasErrors('usuario');
        $this->patch("/admin/usuarios/{$outro->id}/ativo")->assertSessionHasErrors('usuario');
        $this->assertTrue($admin->fresh()->ativo && $outro->fresh()->ativo);
    }

    public function test_login_e_falha_de_login_entram_na_auditoria_sem_senha(): void
    {
        $usuario = User::factory()->create(['email' => 'a@alfa.com', 'password' => self::SENHA]);

        $this->post('/login', ['email' => 'a@alfa.com', 'password' => 'errada-errada-1!']);
        $this->post('/login', ['email' => 'a@alfa.com', 'password' => self::SENHA]);

        $this->assertDatabaseHas('auditoria', ['acao' => 'login_falhou']);
        $this->assertDatabaseHas('auditoria', ['acao' => 'login', 'user_id' => $usuario->id]);
        $this->assertStringNotContainsString('errada-errada', json_encode(Auditoria::all()->toArray()));
        $this->assertStringNotContainsString(self::SENHA, json_encode(Auditoria::all()->toArray()));
    }

    public function test_auditoria_nao_pode_ser_alterada_ou_apagada(): void
    {
        $registro = Auditoria::registrar('teste');

        $this->expectException(LogicException::class);
        $registro->update(['acao' => 'outra']);
    }

    public function test_auditoria_nao_pode_ser_apagada_pelo_modelo(): void
    {
        $registro = Auditoria::registrar('teste');

        $this->expectException(LogicException::class);
        $registro->delete();
    }

    public function test_cadeia_de_hashes_detecta_adulteracao(): void
    {
        Auditoria::registrar('um', null, ['a' => 1]);
        Auditoria::registrar('dois', null, ['b' => 2]);
        Auditoria::registrar('tres');

        $this->assertTrue(Auditoria::verificarCadeia()['ok']);
        $this->artisan('app:verificar-auditoria')->assertSuccessful();

        $segundo = Auditoria::orderBy('id')->skip(1)->first();
        DB::table('auditoria')->where('id', $segundo->id)->update(['acao' => 'adulterado']);

        $resultado = Auditoria::verificarCadeia();
        $this->assertFalse($resultado['ok']);
        $this->assertSame($segundo->id, $resultado['falha_em']);
        $this->artisan('app:verificar-auditoria')->assertFailed();
    }

    public function test_remocao_de_registro_quebra_a_cadeia(): void
    {
        Auditoria::registrar('um');
        $meio = Auditoria::registrar('dois');
        Auditoria::registrar('tres');

        DB::table('auditoria')->where('id', $meio->id)->delete();

        $this->assertFalse(Auditoria::verificarCadeia()['ok']);
    }

    public function test_painel_mostra_a_empresa_do_usuario(): void
    {
        $empresa = $this->empresa('Indústria Gama');
        $this->actingAs(User::factory()->comDoisFatores()->create(['empresa_id' => $empresa->id]))
            ->get('/painel')->assertOk()->assertSee('Indústria Gama')->assertDontSee('Empresas e usuários');
    }
}
