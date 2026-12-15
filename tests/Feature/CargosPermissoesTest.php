<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Cargo;
use App\Models\Convite;
use App\Models\Empresa;
use App\Models\User;
use App\Support\Permissoes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CargosPermissoesTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'SenhaMuitoForte!2026';

    private function empresa(string $nome = 'Indústria Alfa'): Empresa
    {
        return Empresa::create(['nome' => $nome]);
    }

    private function usuario(Empresa $empresa, string $cargo, array $extra = []): User
    {
        return User::factory()->comDoisFatores()->create(array_merge([
            'empresa_id' => $empresa->id,
            'cargo_id' => $empresa->cargo($cargo)->id,
        ], $extra));
    }

    private function agindoComo(User $usuario): static
    {
        return $this->actingAs($usuario)->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function cargoPersonalizado(Empresa $empresa, string $nome, array $permissoes): Cargo
    {
        $cargo = new Cargo(['nome' => $nome]);
        $cargo->empresa_id = $empresa->id;
        $cargo->permissoes = $permissoes;
        $cargo->save();

        return $cargo;
    }

    // ---- catalogo e cargos prontos -------------------------------------------------

    public function test_cargos_prontos_so_usam_permissoes_do_catalogo(): void
    {
        foreach (config('permissoes.cargos') as $nome => $dados) {
            if ($dados['permissoes'] === '*') {
                continue;
            }
            foreach ($dados['permissoes'] as $codigo) {
                $this->assertTrue(Permissoes::existe($codigo), "Cargo {$nome} usa permissão inexistente: {$codigo}");
            }
        }
    }

    public function test_empresa_nova_ganha_os_cargos_prontos_com_um_administrador(): void
    {
        $empresa = $this->empresa();

        $this->assertSame(count(config('permissoes.cargos')), $empresa->cargos()->count());
        $this->assertSame(1, $empresa->cargos()->where('administrador', true)->count());
        $this->assertTrue($empresa->cargos()->where('sistema', false)->doesntExist());
    }

    // ---- matriz de permissoes ----------------------------------------------------------

    public function test_matriz_de_permissoes_por_cargo(): void
    {
        $empresa = $this->empresa();

        $esperado = [
            'Administrador da empresa' => ['itens.liberar' => true, 'usuarios.gerenciar' => true, 'configuracoes.alterar' => true],
            'Engenharia' => ['itens.editar' => true, 'itens.liberar' => false, 'usuarios.ver' => false, 'arquivos.baixar' => true],
            'Aprovador' => ['itens.liberar' => true, 'mudancas.aprovar' => true, 'usuarios.gerenciar' => false],
            'Qualidade' => ['ferramentas.editar' => true, 'itens.liberar' => false, 'auditoria.ver' => true],
            'Fabricação e processo' => ['roteiros.editar' => true, 'itens.editar' => false, 'arquivos.baixar' => true],
            'Leitor' => ['itens.ver' => true, 'itens.editar' => false, 'arquivos.baixar' => true, 'arquivos.enviar' => false],
        ];

        foreach ($esperado as $cargo => $casos) {
            $usuario = $this->usuario($empresa, $cargo);
            foreach ($casos as $permissao => $deveTer) {
                $this->assertSame($deveTer, $usuario->temPermissao($permissao), "{$cargo} / {$permissao}");
            }
        }
    }

    public function test_negar_por_padrao(): void
    {
        $empresa = $this->empresa();

        $semCargo = User::factory()->comDoisFatores()->create(['empresa_id' => $empresa->id]);
        $this->assertSame([], $semCargo->permissoesEfetivas());

        $inativo = $this->usuario($empresa, 'Administrador da empresa', ['ativo' => false]);
        $this->assertFalse($inativo->temPermissao('itens.ver'));

        $this->assertFalse($this->usuario($empresa, 'Administrador da empresa')->temPermissao('inventada.acao'));
    }

    public function test_administrador_do_sistema_nao_tem_permissoes_de_projeto(): void
    {
        $sistema = User::factory()->admin()->comDoisFatores()->create();

        $this->assertSame([], $sistema->permissoesEfetivas());
        $this->actingAs($sistema)->get('/equipe')->assertForbidden();
        $this->get('/configuracoes/segmentos')->assertForbidden();
    }

    public function test_ajustes_por_usuario_valem_sobre_o_cargo(): void
    {
        $empresa = $this->empresa();
        $leitor = $this->usuario($empresa, 'Leitor', ['permissoes_ajustes' => ['itens.editar' => true, 'arquivos.baixar' => false]]);

        $this->assertTrue($leitor->temPermissao('itens.editar'));
        $this->assertFalse($leitor->temPermissao('arquivos.baixar'));
        $this->assertTrue($leitor->temPermissao('itens.ver'));
    }

    // ---- acesso as telas ---------------------------------------------------------------

    public function test_telas_de_equipe_exigem_permissao(): void
    {
        $empresa = $this->empresa();

        $this->actingAs($this->usuario($empresa, 'Leitor'))->get('/equipe')->assertForbidden();
        $this->actingAs($this->usuario($empresa, 'Engenharia'))->get('/equipe/cargos')->assertForbidden();
        $this->actingAs($this->usuario($empresa, 'Aprovador'))->get('/configuracoes/segmentos')->assertForbidden();
        $this->actingAs($this->usuario($empresa, 'Administrador da empresa'))->get('/equipe')->assertOk();
    }

    public function test_alterar_cargo_e_permissoes_exige_confirmar_a_senha(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');

        $this->actingAs($admin)->get("/equipe/usuarios/{$alvo->id}/editar")->assertRedirect(route('password.confirm'));
        $this->agindoComo($admin)->get("/equipe/usuarios/{$alvo->id}/editar")->assertOk();
    }

    // ---- isolamento entre empresas -------------------------------------------------------

    public function test_administrador_de_uma_empresa_nao_alcanca_a_outra(): void
    {
        $a = $this->empresa('A');
        $b = $this->empresa('B');
        $adminA = $this->usuario($a, 'Administrador da empresa');
        $usuarioB = $this->usuario($b, 'Leitor');
        $conviteB = Convite::emitir($b, 'X', 'x@b.com', null, $b->cargo('Leitor')->id)[0];

        $this->agindoComo($adminA);
        $this->get("/equipe/usuarios/{$usuarioB->id}/editar")->assertNotFound();
        $this->put("/equipe/usuarios/{$usuarioB->id}", ['cargo_id' => $a->cargo('Leitor')->id])->assertNotFound();
        $this->patch("/equipe/usuarios/{$usuarioB->id}/ativo")->assertNotFound();
        $this->delete("/equipe/convites/{$conviteB->id}")->assertNotFound();
        $this->get('/equipe/cargos/'.$b->cargo('Leitor')->id.'/editar')->assertNotFound();
        $this->delete('/equipe/cargos/'.$b->cargo('Leitor')->id)->assertNotFound();

        $this->assertTrue($usuarioB->fresh()->ativo);
        $this->assertNotNull(Convite::find($conviteB->id));
    }

    public function test_nao_atribui_cargo_de_outra_empresa(): void
    {
        $a = $this->empresa('A');
        $b = $this->empresa('B');
        $admin = $this->usuario($a, 'Administrador da empresa');
        $alvo = $this->usuario($a, 'Leitor');

        $this->agindoComo($admin)
            ->put("/equipe/usuarios/{$alvo->id}", ['cargo_id' => $b->cargo('Aprovador')->id])
            ->assertSessionHasErrors('cargo_id');
        $this->post('/equipe/convites', ['nome' => 'N', 'email' => 'n@a.com', 'cargo_id' => $b->cargo('Aprovador')->id])
            ->assertSessionHasErrors('cargo_id');

        $this->assertSame($a->cargo('Leitor')->id, $alvo->fresh()->cargo_id);
    }

    // ---- editar usuario ----------------------------------------------------------------

    public function test_troca_de_cargo_e_ajustes_ficam_na_auditoria(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');

        // Marca tudo do Engenharia e mais exportar projetos; desmarca editar itens.
        $marcadas = array_values(array_diff($empresa->cargo('Engenharia')->permissoesEfetivas(), ['itens.editar']));
        $marcadas[] = 'projetos.exportar';

        $this->agindoComo($admin)
            ->put("/equipe/usuarios/{$alvo->id}", ['cargo_id' => $empresa->cargo('Engenharia')->id, 'permissoes' => $marcadas])
            ->assertRedirect(route('equipe.index'));

        $alvo->refresh();
        $this->assertSame('Engenharia', $alvo->cargo->nome);
        $this->assertEqualsCanonicalizing(['itens.editar' => false, 'projetos.exportar' => true], $alvo->permissoes_ajustes);
        $this->assertTrue($alvo->permissoes_ajustes['projetos.exportar']);
        $this->assertFalse($alvo->permissoes_ajustes['itens.editar']);
        $this->assertTrue($alvo->temPermissao('projetos.exportar'));
        $this->assertFalse($alvo->temPermissao('itens.editar'));

        $this->assertDatabaseHas('auditoria', ['acao' => 'usuario_cargo_alterado', 'alvo_id' => $alvo->id]);
        $this->assertDatabaseHas('auditoria', ['acao' => 'usuario_permissoes_alteradas', 'alvo_id' => $alvo->id]);
    }

    public function test_cargo_administrador_descarta_ajustes(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor', ['permissoes_ajustes' => ['itens.editar' => true]]);

        $this->agindoComo($admin)
            ->put("/equipe/usuarios/{$alvo->id}", ['cargo_id' => $empresa->cargo('Administrador da empresa')->id])
            ->assertRedirect();

        $this->assertNull($alvo->fresh()->permissoes_ajustes);
        $this->assertTrue($alvo->fresh()->ehAdministradorDaEmpresa());
    }

    // ---- ultimo administrador ------------------------------------------------------------

    public function test_ultimo_administrador_nao_pode_ser_rebaixado_nem_desativado(): void
    {
        $empresa = $this->empresa();
        $unico = $this->usuario($empresa, 'Administrador da empresa');

        $this->agindoComo($unico)
            ->put("/equipe/usuarios/{$unico->id}", ['cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasErrors('cargo_id');
        $this->patch("/equipe/usuarios/{$unico->id}/ativo")->assertSessionHasErrors('usuario');

        $this->assertTrue($unico->fresh()->ehAdministradorDaEmpresa());
        $this->assertTrue($unico->fresh()->ativo);
    }

    public function test_com_dois_administradores_um_pode_ser_rebaixado_mas_nunca_o_ultimo(): void
    {
        $empresa = $this->empresa();
        $um = $this->usuario($empresa, 'Administrador da empresa');
        $dois = $this->usuario($empresa, 'Administrador da empresa');

        $this->agindoComo($um)
            ->put("/equipe/usuarios/{$dois->id}", ['cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasNoErrors();
        $this->assertFalse($dois->fresh()->ehAdministradorDaEmpresa());

        $this->put("/equipe/usuarios/{$um->id}", ['cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasErrors('cargo_id');
    }

    public function test_administrador_inativo_nao_conta_como_administrador_ativo(): void
    {
        $empresa = $this->empresa();
        $ativo = $this->usuario($empresa, 'Administrador da empresa');
        $this->usuario($empresa, 'Administrador da empresa', ['ativo' => false]);

        $this->agindoComo($ativo)
            ->put("/equipe/usuarios/{$ativo->id}", ['cargo_id' => $empresa->cargo('Leitor')->id])
            ->assertSessionHasErrors('cargo_id');
    }

    // ---- anti-escalonamento ----------------------------------------------------------------

    public function test_quem_gerencia_nao_concede_o_que_nao_tem(): void
    {
        $empresa = $this->empresa();
        $gerente = $this->usuario($empresa, 'Leitor', [
            'permissoes_ajustes' => ['usuarios.ver' => true, 'usuarios.gerenciar' => true, 'usuarios.convidar' => true],
        ]);
        $alvo = $this->usuario($empresa, 'Leitor');

        // tenta dar o cargo Aprovador (tem itens.liberar, que o gerente nao tem)
        $this->agindoComo($gerente)
            ->put("/equipe/usuarios/{$alvo->id}", ['cargo_id' => $empresa->cargo('Aprovador')->id, 'permissoes' => $empresa->cargo('Aprovador')->permissoesEfetivas()])
            ->assertSessionHasErrors('permissoes');
        $this->assertSame('Leitor', $alvo->fresh()->cargo->nome);

        // nao atribui o cargo administrador
        $this->put("/equipe/usuarios/{$alvo->id}", ['cargo_id' => $empresa->cargo('Administrador da empresa')->id])
            ->assertSessionHasErrors();
        $this->assertFalse($alvo->fresh()->ehAdministradorDaEmpresa());

        // nao convida para cargo acima do seu
        $this->post('/equipe/convites', ['nome' => 'N', 'email' => 'n@a.com', 'cargo_id' => $empresa->cargo('Aprovador')->id])
            ->assertSessionHasErrors('cargo_id');
        $this->assertDatabaseMissing('convites', ['email' => 'n@a.com']);
    }

    public function test_quem_nao_e_administrador_nao_mexe_em_administradores(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $gerente = $this->usuario($empresa, 'Leitor', ['permissoes_ajustes' => ['usuarios.ver' => true, 'usuarios.gerenciar' => true]]);

        $this->agindoComo($gerente);
        $this->get("/equipe/usuarios/{$admin->id}/editar")->assertForbidden();
        $this->put("/equipe/usuarios/{$admin->id}", ['cargo_id' => $empresa->cargo('Leitor')->id])->assertForbidden();
        $this->patch("/equipe/usuarios/{$admin->id}/ativo")->assertForbidden();
        $this->assertTrue($admin->fresh()->ehAdministradorDaEmpresa());
    }

    // ---- cargos personalizados ---------------------------------------------------------------

    public function test_cria_duplica_edita_e_apaga_cargo(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $this->agindoComo($admin);

        $this->get('/equipe/cargos/novo?copiar='.$empresa->cargo('Engenharia')->id)->assertOk()->assertSee('Engenharia (cópia)');

        $this->post('/equipe/cargos', ['nome' => 'Projetista', 'descricao' => 'Só projeta', 'permissoes' => ['itens.ver', 'itens.criar', 'inventada.x']])
            ->assertRedirect(route('equipe.cargos.index'));

        $cargo = $empresa->cargos()->where('nome', 'Projetista')->firstOrFail();
        $this->assertFalse($cargo->sistema);
        $this->assertSame(['itens.ver', 'itens.criar'], $cargo->permissoes);

        $this->put("/equipe/cargos/{$cargo->id}", ['nome' => 'Projetista', 'permissoes' => ['itens.ver']])->assertRedirect();
        $this->assertSame(['itens.ver'], $cargo->fresh()->permissoes);

        $this->delete("/equipe/cargos/{$cargo->id}")->assertRedirect();
        $this->assertNull(Cargo::find($cargo->id));

        foreach (['cargo_criado', 'cargo_alterado', 'cargo_removido'] as $acao) {
            $this->assertDatabaseHas('auditoria', ['acao' => $acao]);
        }
    }

    public function test_cargo_pronto_nao_e_editado_nem_apagado(): void
    {
        $empresa = $this->empresa();
        $this->agindoComo($this->usuario($empresa, 'Administrador da empresa'));
        $pronto = $empresa->cargo('Leitor');

        $this->get("/equipe/cargos/{$pronto->id}/editar")->assertForbidden();
        $this->put("/equipe/cargos/{$pronto->id}", ['nome' => 'Outro'])->assertForbidden();
        $this->delete("/equipe/cargos/{$pronto->id}")->assertForbidden();
    }

    public function test_nome_de_cargo_repetido_e_recusado(): void
    {
        $empresa = $this->empresa();
        $this->agindoComo($this->usuario($empresa, 'Administrador da empresa'))
            ->post('/equipe/cargos', ['nome' => 'Leitor'])
            ->assertSessionHasErrors('nome');
    }

    public function test_cargo_em_uso_nao_e_apagado(): void
    {
        $empresa = $this->empresa();
        $cargo = $this->cargoPersonalizado($empresa, 'Estagiário', ['itens.ver']);
        $this->usuario($empresa, 'Leitor', ['cargo_id' => $cargo->id]);

        $this->agindoComo($this->usuario($empresa, 'Administrador da empresa'))
            ->delete("/equipe/cargos/{$cargo->id}")
            ->assertSessionHasErrors('cargo');
        $this->assertNotNull(Cargo::find($cargo->id));
    }

    public function test_cargo_nao_inclui_permissao_que_o_autor_nao_tem(): void
    {
        $empresa = $this->empresa();
        $gerente = $this->usuario($empresa, 'Leitor', ['permissoes_ajustes' => ['usuarios.ver' => true, 'usuarios.gerenciar' => true]]);

        $this->agindoComo($gerente)
            ->post('/equipe/cargos', ['nome' => 'Poderoso', 'permissoes' => ['itens.liberar']])
            ->assertSessionHasErrors('permissoes');
        $this->assertDatabaseMissing('cargos', ['nome' => 'Poderoso']);
    }

    // ---- convites com cargo ----------------------------------------------------------------

    public function test_convite_da_equipe_leva_o_cargo_ate_o_novo_usuario(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');

        $this->agindoComo($admin)
            ->post('/equipe/convites', ['nome' => 'Bia', 'email' => 'bia@alfa.com', 'cargo_id' => $empresa->cargo('Qualidade')->id])
            ->assertRedirect(route('equipe.index'));

        $token = Str::afterLast(session('link_convite'), '/');
        auth()->logout();

        $this->post("/convite/{$token}", ['password' => self::SENHA, 'password_confirmation' => self::SENHA])->assertRedirect('/login');

        $bia = User::firstWhere('email', 'bia@alfa.com');
        $this->assertSame('Qualidade', $bia->cargo->nome);
        $this->assertSame($empresa->id, $bia->empresa_id);
    }

    public function test_convite_antigo_sem_cargo_cai_em_leitor(): void
    {
        $empresa = $this->empresa();
        [, $token] = Convite::emitir($empresa, 'Antigo', 'antigo@alfa.com', null);

        $this->post("/convite/{$token}", ['password' => self::SENHA, 'password_confirmation' => self::SENHA]);

        $this->assertSame('Leitor', User::firstWhere('email', 'antigo@alfa.com')->cargo->nome);
    }

    public function test_desativar_usuario_pela_equipe_e_nunca_a_si_mesmo(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $alvo = $this->usuario($empresa, 'Leitor');

        $this->agindoComo($admin)->patch("/equipe/usuarios/{$alvo->id}/ativo")->assertRedirect();
        $this->assertFalse($alvo->fresh()->ativo);
        $this->patch("/equipe/usuarios/{$admin->id}/ativo")->assertSessionHasErrors('usuario');
        $this->assertTrue($admin->fresh()->ativo);
    }

    // ---- segmentos normativos ------------------------------------------------------------------

    public function test_segmentos_usam_o_padrao_do_catalogo_ate_a_empresa_mudar(): void
    {
        $empresa = $this->empresa();

        $this->assertSame('aviso', $empresa->modoDoSegmento('calibracao'));
        $this->assertSame('desligado', $empresa->modoDoSegmento('separacao_funcoes'));
        $this->assertSame('desligado', $empresa->modoDoSegmento('segmento_que_nao_existe'));
    }

    public function test_mudar_segmento_exige_justificativa_e_fica_na_auditoria(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');
        $this->agindoComo($admin);

        $this->put('/configuracoes/segmentos/calibracao', ['senha_atual' => 'password', 'modo' => 'obrigatorio', 'justificativa' => 'curto'])
            ->assertSessionHasErrors('justificativa');
        $this->assertSame('aviso', $empresa->modoDoSegmento('calibracao'));

        $this->put('/configuracoes/segmentos/calibracao', ['senha_atual' => 'password', 'modo' => 'obrigatorio', 'justificativa' => 'Auditoria de certificação em março'])
            ->assertSessionHasNoErrors();
        $this->assertSame('obrigatorio', $empresa->modoDoSegmento('calibracao'));

        $registro = Auditoria::where('acao', 'segmento_alterado')->firstOrFail();
        $this->assertSame($empresa->id, $registro->empresa_id);
        $this->assertSame('aviso', $registro->dados['de']);
        $this->assertSame('obrigatorio', $registro->dados['para']);
        $this->assertSame('Auditoria de certificação em março', $registro->dados['justificativa']);

        $this->get('/configuracoes/segmentos')->assertOk()->assertSee('Auditoria de certificação em março');
    }

    public function test_desligar_segmento_nao_apaga_historico_e_e_isolado_por_empresa(): void
    {
        $a = $this->empresa('A');
        $b = $this->empresa('B');

        $this->agindoComo($this->usuario($a, 'Administrador da empresa'))
            ->put('/configuracoes/segmentos/manutencao', ['senha_atual' => 'password', 'modo' => 'desligado', 'justificativa' => 'Em fase de implantação'])
            ->assertSessionHasNoErrors();

        $this->assertSame('desligado', $a->modoDoSegmento('manutencao'));
        $this->assertSame('aviso', $b->modoDoSegmento('manutencao'));

        // segundo registro de historico depois de religar
        $this->put('/configuracoes/segmentos/manutencao', ['senha_atual' => 'password', 'modo' => 'aviso', 'justificativa' => 'Implantação concluída'])->assertSessionHasNoErrors();
        $this->assertSame(2, Auditoria::where('acao', 'segmento_alterado')->where('empresa_id', $a->id)->count());
        $this->assertSame(0, Auditoria::where('acao', 'segmento_alterado')->where('empresa_id', $b->id)->count());
    }

    public function test_segmento_invalido_ou_modo_invalido_e_recusado(): void
    {
        $empresa = $this->empresa();
        $this->agindoComo($this->usuario($empresa, 'Administrador da empresa'));

        $this->put('/configuracoes/segmentos/nao_existe', ['senha_atual' => 'password', 'modo' => 'aviso', 'justificativa' => 'Teste de segmento'])->assertNotFound();
        $this->put('/configuracoes/segmentos/calibracao', ['senha_atual' => 'password', 'modo' => 'qualquer', 'justificativa' => 'Teste de modo inválido'])->assertSessionHasErrors('modo');
    }

    public function test_so_quem_tem_permissao_altera_segmentos(): void
    {
        $empresa = $this->empresa();
        $leitor = $this->usuario($empresa, 'Leitor', ['permissoes_ajustes' => ['configuracoes.ver' => true]]);

        $this->agindoComo($leitor)->get('/configuracoes/segmentos')->assertOk()->assertDontSee('Novo modo');
        $this->put('/configuracoes/segmentos/calibracao', ['senha_atual' => 'password', 'modo' => 'desligado', 'justificativa' => 'Tentativa sem permissão'])->assertForbidden();
        $this->assertSame('aviso', $empresa->modoDoSegmento('calibracao'));
    }

    public function test_segmentos_abrem_sem_senha_mas_salvar_exige_a_senha(): void
    {
        $empresa = $this->empresa();
        $admin = $this->usuario($empresa, 'Administrador da empresa');

        $this->actingAs($admin)->get('/configuracoes/segmentos')->assertOk();

        $this->actingAs($admin)
            ->put('/configuracoes/segmentos/calibracao', ['modo' => 'desligado', 'justificativa' => 'Sem informar a senha'])
            ->assertSessionHasErrors('senha_atual');
        $this->actingAs($admin)
            ->put('/configuracoes/segmentos/calibracao', ['senha_atual' => 'errada', 'modo' => 'desligado', 'justificativa' => 'Com senha errada'])
            ->assertSessionHasErrors('senha_atual');
        $this->assertSame('aviso', $empresa->modoDoSegmento('calibracao'));
    }
}
