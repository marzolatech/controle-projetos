<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\EmpresaSegmento;
use App\Models\Item;
use App\Models\Projeto;
use App\Models\User;
use App\Services\RevisaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class ProjetosItensRevisoesTest extends TestCase
{
    use RefreshDatabase;

    private function empresa(string $nome = 'Indústria Alfa'): Empresa
    {
        return Empresa::create(['nome' => $nome]);
    }

    private function usuario(Empresa $empresa, string $cargo = 'Administrador da empresa', array $extra = []): User
    {
        return User::factory()->comDoisFatores()->create(array_merge([
            'empresa_id' => $empresa->id,
            'cargo_id' => $empresa->cargo($cargo)->id,
        ], $extra));
    }

    private function modo(Empresa $empresa, string $segmento, string $modo): void
    {
        $registro = new EmpresaSegmento;
        $registro->empresa_id = $empresa->id;
        $registro->segmento = $segmento;
        $registro->modo = $modo;
        $registro->save();
    }

    private function item(User $usuario, array $extra = []): Item
    {
        $this->actingAs($usuario);
        $this->post('/itens', array_merge([
            'descricao' => 'Suporte do motor',
            'tipo' => 'peca_fabricada',
            'unidade' => 'un',
            'controle' => 'nenhum',
        ], $extra))->assertSessionHasNoErrors();

        return Item::orderByDesc('id')->firstOrFail();
    }

    private function liberar(Item $item, User $por, string $letra = 'A', array $marcados = []): void
    {
        $this->actingAs($por)->post("/itens/{$item->id}/revisoes/{$letra}/liberar", ['marcados' => $marcados]);
    }

    public function test_item_nasce_com_codigo_automatico_e_revisao_a_em_rascunho(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);

        $this->assertSame('IT-000001', $item->codigo);
        $this->assertSame(['A'], $item->revisoes->pluck('revisao')->all());
        $this->assertSame('rascunho', $item->revisoes->first()->status);
    }

    public function test_codigo_proprio_fica_maiusculo_e_nao_repete_na_empresa(): void
    {
        $usuario = $this->usuario($this->empresa());
        $this->item($usuario, ['codigo' => 'abc-100']);

        $this->assertDatabaseHas('itens', ['codigo' => 'ABC-100']);
        $this->actingAs($usuario)->post('/itens', ['codigo' => 'ABC-100', 'descricao' => 'x', 'tipo' => 'comprado', 'unidade' => 'un', 'controle' => 'nenhum'])
            ->assertSessionHasErrors('codigo');
    }

    public function test_mesmo_codigo_pode_existir_em_empresas_diferentes(): void
    {
        $this->item($this->usuario($this->empresa('A')), ['codigo' => 'P-1']);
        $this->item($this->usuario($this->empresa('B')), ['codigo' => 'P-1']);

        $this->assertSame(2, Item::withoutGlobalScopes()->where('codigo', 'P-1')->count());
    }

    public function test_isolamento_entre_empresas_retorna_404(): void
    {
        $item = $this->item($this->usuario($this->empresa('A')));
        $projeto = $this->actingAs($this->usuario($this->empresa('Z')))->post('/projetos', ['nome' => 'Proj Z']);
        $outro = $this->usuario($this->empresa('B'));

        $this->actingAs($outro)->get("/itens/{$item->id}")->assertNotFound();
        $this->actingAs($outro)->get("/itens/{$item->id}/revisoes/A")->assertNotFound();
        $this->actingAs($outro)->post("/itens/{$item->id}/revisoes/A/liberar")->assertNotFound();
        $this->actingAs($outro)->get('/itens')->assertOk()->assertDontSee($item->codigo);
        $this->actingAs($outro)->get('/projetos/'.Projeto::withoutGlobalScopes()->first()->id)->assertNotFound();
    }

    public function test_administrador_do_sistema_nao_ve_dados_das_empresas(): void
    {
        $item = $this->item($this->usuario($this->empresa()));
        $admin = User::factory()->comDoisFatores()->create(['is_admin' => true, 'empresa_id' => null]);

        $this->actingAs($admin)->get("/itens/{$item->id}")->assertNotFound();
        $this->assertSame(0, Item::count());
    }

    public function test_leitor_nao_cria_nem_libera(): void
    {
        $empresa = $this->empresa();
        $dono = $this->usuario($empresa);
        $item = $this->item($dono);
        $leitor = $this->usuario($empresa, 'Leitor');

        $this->actingAs($leitor)->get("/itens/{$item->id}")->assertOk();
        $this->actingAs($leitor)->post('/itens', ['descricao' => 'x', 'tipo' => 'comprado', 'unidade' => 'un', 'controle' => 'nenhum'])->assertForbidden();
        $this->actingAs($leitor)->post("/itens/{$item->id}/revisoes/A/liberar")->assertForbidden();
        $this->actingAs($leitor)->post('/projetos', ['nome' => 'x'])->assertForbidden();
    }

    public function test_quem_projeta_nao_libera(): void
    {
        $empresa = $this->empresa();
        $projetista = $this->usuario($empresa, 'Engenharia');
        $item = $this->item($projetista);

        $this->actingAs($projetista)->post("/itens/{$item->id}/revisoes/A/liberar")->assertForbidden();
        $this->actingAs($projetista)->post("/itens/{$item->id}/revisoes/A/enviar")->assertRedirect();
        $this->assertSame('em_revisao', $item->revisoes()->first()->status);
    }

    public function test_liberar_grava_hash_controles_e_auditoria(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');

        $this->liberar($item, $usuario);

        $revisao = $item->revisoes()->first();
        $this->assertSame('liberada', $revisao->status);
        $this->assertSame($revisao->calcularHash(), $revisao->hash_conteudo);
        $this->assertTrue($revisao->integridadeOk());
        $this->assertSame($usuario->id, $revisao->liberado_por);
        $this->assertArrayHasKey('segmentos', $revisao->controles_vigentes);
        $this->assertTrue(Auditoria::where('acao', 'revisao_liberada')->exists());
        $this->assertTrue(Auditoria::verificarCadeia()['ok']);
    }

    public function test_revisao_liberada_e_imutavel(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->liberar($item, $usuario);
        $revisao = $item->revisoes()->first();

        $this->expectException(LogicException::class);
        $revisao->descricao_mudanca = 'adulterada';
        $revisao->save();
    }

    public function test_revisao_liberada_nao_e_apagada_e_obsoleta_nao_muda(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->liberar($item, $usuario);
        $revisao = $item->revisoes()->first();

        try {
            $revisao->delete();
            $this->fail('Apagou revisão liberada.');
        } catch (LogicException) {
        }

        $revisao->forceFill(['status' => 'obsoleta', 'obsoletada_em' => now()])->save();

        $this->expectException(LogicException::class);
        $revisao->forceFill(['status' => 'liberada'])->save();
    }

    public function test_alteracao_direta_no_banco_quebra_a_integridade(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->liberar($item, $usuario);

        \DB::table('item_revisoes')->where('item_id', $item->id)->update(['dados_tecnicos' => json_encode(['material' => 'trocado'])]);

        $this->assertFalse($item->revisoes()->first()->integridadeOk());
    }

    public function test_nova_revisao_copia_dados_obsoleta_a_anterior_e_exige_so_uma_em_aberto(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->put("/itens/{$item->id}/revisoes/A", ['dados' => ['material' => 'Aço 1020']]);
        $this->liberar($item, $usuario);

        $this->post("/itens/{$item->id}/revisoes", ['descricao_mudanca' => 'Furo maior'])->assertRedirect("/itens/{$item->id}/revisoes/B");
        $b = $item->revisoes()->where('revisao', 'B')->first();
        $this->assertSame('Aço 1020', $b->dados_tecnicos['material']);
        $this->assertSame('rascunho', $b->status);

        $this->post("/itens/{$item->id}/revisoes", ['descricao_mudanca' => 'outra'])->assertSessionHasErrors('revisao');

        $this->liberar($item, $usuario, 'B');
        $this->assertSame('obsoleta', $item->revisoes()->where('revisao', 'A')->first()->status);
        $this->assertSame('liberada', $b->fresh()->status);
        $this->assertSame(1, $item->revisoes()->where('status', 'liberada')->count());
    }

    public function test_rascunho_e_editavel_e_liberada_nao_pelo_endpoint(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->put("/itens/{$item->id}/revisoes/A", ['dados' => ['material' => 'Alumínio']])->assertSessionHasNoErrors();
        $this->liberar($item, $usuario);

        $this->put("/itens/{$item->id}/revisoes/A", ['dados' => ['material' => 'Outro']])->assertSessionHasErrors('revisao');
        $this->assertSame('Alumínio', $item->revisoes()->first()->dados_tecnicos['material']);
    }

    // ---- regras por segmento --------------------------------------------------------

    public function test_checklist_obrigatorio_bloqueia_ate_marcar_tudo(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'obrigatorio');

        $this->liberar($item, $usuario);
        $this->assertSame('rascunho', $item->revisoes()->first()->status);

        $todos = array_keys($item->revisoes()->first()->checklist());
        $this->liberar($item, $usuario, 'A', $todos);
        $this->assertSame('liberada', $item->revisoes()->first()->status);
    }

    public function test_checklist_em_aviso_libera_e_registra_avisos(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'aviso');

        $this->liberar($item, $usuario);

        $revisao = $item->revisoes()->first();
        $this->assertSame('liberada', $revisao->status);
        $this->assertNotEmpty($revisao->controles_vigentes['avisos']);
    }

    public function test_perfil_eletronico_segue_o_segmento_ipc(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario, ['tipo' => 'montagem', 'perfis' => ['eletronico']]);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->modo($usuario->empresa, 'eletronica_ipc', 'obrigatorio');
        $itensIpc = collect($item->revisoes()->first()->checklist())->filter(fn ($d) => $d['segmento'] === 'eletronica_ipc');
        $this->assertNotEmpty($itensIpc);

        $this->liberar($item, $usuario);
        $this->assertSame('rascunho', $item->revisoes()->first()->status);

        $this->liberar($item, $usuario, 'A', $itensIpc->keys()->all());
        $this->assertSame('liberada', $item->revisoes()->first()->status);
    }

    public function test_controle_de_mudancas_exige_descricao_a_partir_da_revisao_b(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->modo($usuario->empresa, 'controle_mudancas', 'obrigatorio');
        $this->liberar($item, $usuario);

        $this->post("/itens/{$item->id}/revisoes", ['descricao_mudanca' => '']);
        $this->liberar($item, $usuario, 'B');
        $this->assertSame('rascunho', $item->revisoes()->where('revisao', 'B')->first()->status);

        $this->put("/itens/{$item->id}/revisoes/B", ['descricao_mudanca' => 'Reforço da aba']);
        $this->liberar($item, $usuario, 'B');
        $this->assertSame('liberada', $item->revisoes()->where('revisao', 'B')->first()->status);
    }

    public function test_separacao_de_funcoes_bloqueia_com_mais_de_um_usuario(): void
    {
        $empresa = $this->empresa();
        $dono = $this->usuario($empresa);
        $this->usuario($empresa, 'Leitor');
        $item = $this->item($dono);
        $this->modo($empresa, 'projeto_desenvolvimento', 'desligado');
        $this->modo($empresa, 'separacao_funcoes', 'obrigatorio');

        $this->liberar($item, $dono);
        $this->assertSame('rascunho', $item->revisoes()->first()->status);

        $outro = $this->usuario($empresa);
        $this->liberar($item, $outro);
        $this->assertSame('liberada', $item->revisoes()->first()->status);
    }

    public function test_separacao_de_funcoes_nao_trava_empresa_de_um_usuario(): void
    {
        $dono = $this->usuario($this->empresa());
        $item = $this->item($dono);
        $this->modo($dono->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->modo($dono->empresa, 'separacao_funcoes', 'obrigatorio');

        $this->liberar($item, $dono);

        $revisao = $item->revisoes()->first();
        $this->assertSame('liberada', $revisao->status);
        $this->assertTrue($revisao->controles_vigentes['sem_separacao_de_funcoes']);
    }

    public function test_devolver_exige_parecer_e_volta_para_rascunho(): void
    {
        $empresa = $this->empresa();
        $dono = $this->usuario($empresa);
        $item = $this->item($dono);
        $this->post("/itens/{$item->id}/revisoes/A/enviar");

        $this->post("/itens/{$item->id}/revisoes/A/devolver", ['parecer' => 'curto'])->assertSessionHasErrors('parecer');
        $this->post("/itens/{$item->id}/revisoes/A/devolver", ['parecer' => 'Falta definir o material.'])->assertSessionHasNoErrors();
        $this->assertSame('rascunho', $item->revisoes()->first()->status);
    }

    public function test_obsoletar_exige_motivo_e_liberada(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');

        $this->post("/itens/{$item->id}/revisoes/A/obsoletar", ['motivo' => 'Item descontinuado'])->assertSessionHasErrors('revisao');
        $this->liberar($item, $usuario);
        $this->post("/itens/{$item->id}/revisoes/A/obsoletar", ['motivo' => 'curto'])->assertSessionHasErrors('motivo');
        $this->post("/itens/{$item->id}/revisoes/A/obsoletar", ['motivo' => 'Item descontinuado']);
        $this->assertSame('obsoleta', $item->revisoes()->first()->status);
    }

    public function test_cadastro_trava_unidade_e_perfis_depois_da_liberacao_e_codigo_nunca_muda(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'desligado');
        $this->liberar($item, $usuario);

        $this->put("/itens/{$item->id}", ['descricao' => 'Nova descrição', 'unidade' => 'kg', 'controle' => 'lote', 'perfis' => ['regulado'], 'codigo' => 'OUTRO', 'tipo' => 'comprado'])->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('Nova descrição', $item->descricao);
        $this->assertSame('un', $item->unidade);
        $this->assertSame('nenhum', $item->controle);
        $this->assertSame([], $item->perfis);
        $this->assertSame('IT-000001', $item->codigo);
        $this->assertSame('peca_fabricada', $item->tipo);
    }

    // ---- projetos -------------------------------------------------------------------

    public function test_projeto_tem_codigo_sequencial_e_vincula_itens(): void
    {
        $usuario = $this->usuario($this->empresa());
        $this->actingAs($usuario)->post('/projetos', ['nome' => 'Bolsa térmica'])->assertSessionHasNoErrors();
        $projeto = Projeto::firstOrFail();
        $item = $this->item($usuario);

        $this->assertSame('PRJ-000001', $projeto->codigo);
        $this->assertSame(0, $projeto->fase_atual);

        $this->post("/projetos/{$projeto->id}/itens", ['item_id' => $item->id]);
        $this->assertTrue($projeto->itens()->whereKey($item->id)->exists());
        $this->delete("/projetos/{$projeto->id}/itens/{$item->id}");
        $this->assertFalse($projeto->itens()->whereKey($item->id)->exists());
    }

    public function test_nao_vincula_item_de_outra_empresa(): void
    {
        $itemDeFora = $this->item($this->usuario($this->empresa('B')));
        $usuario = $this->usuario($this->empresa('A'));
        $this->actingAs($usuario)->post('/projetos', ['nome' => 'P']);
        $projeto = Projeto::firstOrFail();

        $this->post("/projetos/{$projeto->id}/itens", ['item_id' => $itemDeFora->id])->assertNotFound();
    }

    public function test_responsavel_precisa_ser_da_mesma_empresa(): void
    {
        $estranho = $this->usuario($this->empresa('B'));
        $usuario = $this->usuario($this->empresa('A'));

        $this->actingAs($usuario)->post('/projetos', ['nome' => 'P', 'responsavel_id' => $estranho->id])->assertSessionHasErrors('responsavel_id');
    }

    public function test_portao_exige_parecer_quando_obrigatorio_e_registra_historico(): void
    {
        $usuario = $this->usuario($this->empresa());
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'obrigatorio');
        $this->actingAs($usuario)->post('/projetos', ['nome' => 'P']);
        $projeto = Projeto::firstOrFail();

        $this->post("/projetos/{$projeto->id}/portao", ['decisao' => 'aprovar'])->assertSessionHasErrors('parecer');
        $this->assertSame(0, $projeto->fresh()->fase_atual);

        $this->post("/projetos/{$projeto->id}/portao", ['decisao' => 'aprovar', 'parecer' => 'Requisitos aprovados pelo cliente.']);
        $this->assertSame(1, $projeto->fresh()->fase_atual);
        $this->assertSame(1, $projeto->portoes()->count());
        $this->assertTrue(Auditoria::where('acao', 'portao_decidido')->exists());
    }

    public function test_portao_em_aviso_avanca_sem_parecer_mas_devolver_sempre_exige(): void
    {
        $usuario = $this->usuario($this->empresa());
        $this->modo($usuario->empresa, 'projeto_desenvolvimento', 'aviso');
        $this->actingAs($usuario)->post('/projetos', ['nome' => 'P']);
        $projeto = Projeto::firstOrFail();

        $this->post("/projetos/{$projeto->id}/portao", ['decisao' => 'aprovar']);
        $this->assertSame(1, $projeto->fresh()->fase_atual);

        $this->post("/projetos/{$projeto->id}/portao", ['decisao' => 'devolver'])->assertSessionHasErrors('parecer');
        $this->post("/projetos/{$projeto->id}/portao", ['decisao' => 'devolver', 'parecer' => 'Faltou análise de risco.']);
        $this->assertSame(0, $projeto->fresh()->fase_atual);
    }

    public function test_portao_respeita_limites_e_permissao(): void
    {
        $empresa = $this->empresa();
        $dono = $this->usuario($empresa);
        $this->modo($empresa, 'projeto_desenvolvimento', 'desligado');
        $this->actingAs($dono)->post('/projetos', ['nome' => 'P']);
        $projeto = Projeto::firstOrFail();

        $this->post("/projetos/{$projeto->id}/portao", ['decisao' => 'devolver', 'parecer' => 'Já na primeira fase.'])->assertSessionHasErrors('portao');

        $projetista = $this->usuario($empresa, 'Engenharia');
        $this->actingAs($projetista)->post("/projetos/{$projeto->id}/portao", ['decisao' => 'aprovar'])->assertForbidden();
    }

    public function test_service_nao_apaga_primeira_revisao(): void
    {
        $usuario = $this->usuario($this->empresa());
        $item = $this->item($usuario);

        $this->expectException(ValidationException::class);
        RevisaoService::apagarRascunho($item->revisoes()->first(), $usuario);
    }

    public function test_sequencia_nao_reaproveita_numero(): void
    {
        $usuario = $this->usuario($this->empresa());
        $a = $this->item($usuario);
        $b = $this->item($usuario);

        $this->assertSame('IT-000001', $a->codigo);
        $this->assertSame('IT-000002', $b->codigo);
    }
}
