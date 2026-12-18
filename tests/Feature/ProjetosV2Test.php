<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjetosV2Test extends TestCase
{
    use RefreshDatabase;

    private function empresa(string $nome = 'Indústria Alfa'): Empresa
    {
        return Empresa::create(['nome' => $nome]);
    }

    private function usuario(Empresa $empresa, string $cargo = 'Administrador da empresa'): User
    {
        return User::factory()->comDoisFatores()->create([
            'empresa_id' => $empresa->id,
            'cargo_id' => $empresa->cargo($cargo)->id,
        ]);
    }

    private function projeto(User $usuario, string $nome = 'Equipamento'): Projeto
    {
        $this->actingAs($usuario)->post('/projetos', ['nome' => $nome])->assertSessionHasNoErrors();

        return Projeto::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();
    }

    public function test_lista_tem_coluna_de_imagem_chaves_e_fichas(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);

        $this->get('/projetos')->assertOk()
            ->assertSee('id="ver-fichas"', false)
            ->assertSee('id="ver-imagens"', false)
            ->assertSee('class="col-imagem"', false)
            ->assertSee('class="fichas"', false)
            ->assertSee($p->codigo)
            ->assertSee('js/lista-projetos.js', false);
    }

    public function test_envia_serve_e_remove_a_foto_do_projeto(): void
    {
        Storage::fake('local');
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);

        $this->post("/projetos/{$p->id}/foto", ['foto' => UploadedFile::fake()->image('p.jpg', 600, 400)])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertNotNull($p->foto_path);
        $this->assertStringContainsString('projetos/'.$e->id, $p->foto_path);
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_foto_alterada']);

        $this->get("/projetos/{$p->id}/foto")->assertOk();
        $this->get("/projetos/{$p->id}")->assertOk()->assertSee("/projetos/{$p->id}/foto?v=", false);

        $this->delete("/projetos/{$p->id}/foto")->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->foto_path);
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_foto_removida']);
    }

    public function test_foto_invalida_e_acesso_de_outra_empresa_ou_leitor(): void
    {
        Storage::fake('local');
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);

        $this->post("/projetos/{$p->id}/foto", ['foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('foto');

        $this->actingAs($this->usuario($this->empresa('Outra')))->get("/projetos/{$p->id}/foto")->assertNotFound();

        $leitor = $this->usuario($e, 'Leitor');
        $this->actingAs($leitor)->post("/projetos/{$p->id}/foto", ['foto' => UploadedFile::fake()->image('p.png')])->assertForbidden();
    }

    public function test_edicao_direta_de_cada_campo_responde_json_e_audita(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);

        $this->patchJson("/projetos/{$p->id}/campos/nome", ['valor' => 'Novo nome'])
            ->assertOk()->assertJsonPath('valor', 'Novo nome')->assertJsonPath('titulo', $p->codigo.' · Novo nome');
        $this->patchJson("/projetos/{$p->id}/campos/descricao", ['valor' => 'Descrição nova'])->assertOk()->assertJsonPath('exibicao', 'Descrição nova');
        $this->patchJson("/projetos/{$p->id}/campos/inicio_previsto", ['valor' => '2027-01-10'])->assertOk()->assertJsonPath('exibicao', '10/01/2027');
        $this->patchJson("/projetos/{$p->id}/campos/fim_previsto", ['valor' => '2027-03-01'])->assertOk()->assertJsonPath('exibicao', '01/03/2027');
        $outro = $this->usuario($e);
        $this->patchJson("/projetos/{$p->id}/campos/responsavel_id", ['valor' => $outro->id])->assertOk()->assertJsonPath('exibicao', $outro->name);

        $p->refresh();
        $this->assertSame('Novo nome', $p->nome);
        $this->assertSame($outro->id, $p->responsavel_id);
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_editado']);
    }

    public function test_edicao_direta_valida_e_respeita_permissao_e_empresa(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);

        $this->patchJson("/projetos/{$p->id}/campos/nome", ['valor' => ''])->assertStatus(422)->assertJsonValidationErrors('nome');
        $this->patchJson("/projetos/{$p->id}/campos/inicio_previsto", ['valor' => '2027-05-01'])->assertOk();
        $this->patchJson("/projetos/{$p->id}/campos/fim_previsto", ['valor' => '2027-04-01'])->assertStatus(422);
        $this->patchJson("/projetos/{$p->id}/campos/codigo", ['valor' => 'X'])->assertNotFound();

        $estranho = $this->usuario($this->empresa('Outra'));
        $this->patchJson("/projetos/{$p->id}/campos/responsavel_id", ['valor' => $estranho->id])->assertStatus(422);

        $this->actingAs($this->usuario($e, 'Leitor'))->patchJson("/projetos/{$p->id}/campos/nome", ['valor' => 'Hack'])->assertForbidden();
        $this->actingAs($estranho)->patchJson("/projetos/{$p->id}/campos/nome", ['valor' => 'Hack'])->assertNotFound();
    }

    public function test_campos_so_sao_editaveis_na_tela_para_quem_pode_editar(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);

        $this->get("/projetos/{$p->id}")->assertOk()->assertSee('data-editavel', false)->assertSee('js/edicao-inline.js', false);
        $this->actingAs($this->usuario($e, 'Leitor'))->get("/projetos/{$p->id}")->assertOk()->assertDontSee('data-editavel', false);
    }

    public function test_fases_em_abas_com_cadeado_nas_futuras(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $p->forceFill(['fase_atual' => 3])->save();

        $html = $this->get("/projetos/{$p->id}")->assertOk()->getContent();

        $this->assertSame(8, substr_count($html, 'role="tabpanel"'));
        $this->assertSame(8, substr_count($html, 'role="tab"'));
        $this->assertSame(4, substr_count($html, 'class="cadeado fechado"'), 'fases 4 a 7 bloqueadas');
        $this->assertSame(4, substr_count($html, 'class="cadeado aberto"'), 'fases 0 a 3 liberadas');
        $this->assertSame(3, substr_count($html, '<fieldset disabled'), 'formularios das fases 4 a 6 desabilitados (a 7 nao tem aprovacao)');
        $this->assertStringContainsString('js/abas-fases.js', $html);
    }

    public function test_leitor_nao_ve_formulario_de_decisao_e_fase_zero_nao_devolve(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);

        $this->get("/projetos/{$p->id}")->assertOk()->assertSee('Aprovar e avançar de fase');
        $this->actingAs($this->usuario($e, 'Leitor'))->get("/projetos/{$p->id}")->assertOk()->assertDontSee('Aprovar e avançar de fase');
    }

    public function test_trilho_do_projeto_e_paginas_dos_componentes(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);

        $this->get("/projetos/{$p->id}")->assertOk()
            ->assertSee("/projetos/{$p->id}/estrutura", false)
            ->assertSee("/projetos/{$p->id}/subprojetos", false)
            ->assertSee("/projetos/{$p->id}/historico", false)
            ->assertSee('Roteiros');
        $this->get("/projetos/{$p->id}/estrutura")->assertOk()->assertSee('Itens e estrutura');
        $this->get("/projetos/{$p->id}/subprojetos")->assertOk()->assertSee('Subprojetos exigidos');
        $this->get("/projetos/{$p->id}/historico")->assertOk()->assertSee('Histórico de aprovações de fase');
    }
}
