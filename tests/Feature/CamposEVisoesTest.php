<?php

namespace Tests\Feature;

use App\Models\CampoProjeto;
use App\Models\Empresa;
use App\Models\Projeto;
use App\Models\User;
use App\Models\VisaoProjeto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CamposEVisoesTest extends TestCase
{
    use RefreshDatabase;

    private function empresa(string $nome = 'Indústria Alfa'): Empresa
    {
        return Empresa::create(['nome' => $nome]);
    }

    private function usuario(Empresa $empresa, string $cargo = 'Administrador da empresa'): User
    {
        return User::factory()->comDoisFatores()->create(['empresa_id' => $empresa->id, 'cargo_id' => $empresa->cargo($cargo)->id]);
    }

    private function projeto(User $u, string $nome = 'Equipamento'): Projeto
    {
        $this->actingAs($u)->post('/projetos', ['nome' => $nome])->assertSessionHasNoErrors();

        return Projeto::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();
    }

    private function campo(User $u, string $nome, string $tipo, ?string $opcoes = null): CampoProjeto
    {
        $this->actingAs($u)->post('/configuracoes/campos-projeto', ['nome' => $nome, 'tipo' => $tipo, 'opcoes' => $opcoes])->assertSessionHasNoErrors();

        return CampoProjeto::withoutGlobalScopes()->where('nome', $nome)->firstOrFail();
    }

    public function test_cria_edita_e_arquiva_campo_com_validacoes(): void
    {
        $e = $this->empresa();
        $adm = $this->usuario($e);

        $c = $this->campo($adm, 'Prioridade', 'lista', "Alta\nMédia\nBaixa");
        $this->assertSame(['Alta', 'Média', 'Baixa'], $c->opcoes);

        $this->post('/configuracoes/campos-projeto', ['nome' => 'Prioridade', 'tipo' => 'texto'])->assertSessionHasErrors('nome');
        $this->post('/configuracoes/campos-projeto', ['nome' => 'Lista curta', 'tipo' => 'lista', 'opcoes' => 'Só uma'])->assertSessionHasErrors('opcoes');
        $this->post('/configuracoes/campos-projeto', ['nome' => 'X', 'tipo' => 'invalido'])->assertSessionHasErrors('tipo');

        $this->put("/configuracoes/campos-projeto/{$c->id}", ['nome' => 'Prioridade do cliente', 'opcoes' => "Alta\nBaixa", 'ativo' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Prioridade do cliente', $c->fresh()->nome);
        $this->put("/configuracoes/campos-projeto/{$c->id}", ['nome' => 'Prioridade do cliente', 'opcoes' => "Alta\nBaixa"])->assertSessionHasNoErrors();
        $this->assertFalse($c->fresh()->ativo);
        $this->assertDatabaseHas('auditoria', ['acao' => 'campo_projeto_alterado']);

        $this->actingAs($this->usuario($e, 'Leitor'))->post('/configuracoes/campos-projeto', ['nome' => 'Hack', 'tipo' => 'texto'])->assertForbidden();
        $this->actingAs($adm)->get('/configuracoes/campos-projeto')->assertOk()->assertSee('Prioridade do cliente');
    }

    public function test_edicao_direta_de_cada_tipo_de_campo(): void
    {
        $adm = $this->usuario($this->empresa());
        $p = $this->projeto($adm);
        $texto = $this->campo($adm, 'Cliente', 'texto');
        $num = $this->campo($adm, 'Peso', 'numero');
        $data = $this->campo($adm, 'Entrega', 'data');
        $lista = $this->campo($adm, 'Linha', 'lista', "A\nB");
        $sn = $this->campo($adm, 'Crítico', 'sim_nao');
        $url = fn ($c) => "/projetos/{$p->id}/campos-extras/{$c->id}";

        $this->patchJson($url($texto), ['valor' => 'Acme'])->assertOk()->assertJsonPath('exibicao', 'Acme');
        $this->patchJson($url($num), ['valor' => '12,5'])->assertOk()->assertJsonPath('valor', '12,5');
        $this->patchJson($url($num), ['valor' => 'abc'])->assertStatus(422);
        $this->patchJson($url($data), ['valor' => '2027-03-05'])->assertOk()->assertJsonPath('exibicao', '05/03/2027');
        $this->patchJson($url($lista), ['valor' => 'A'])->assertOk();
        $this->patchJson($url($lista), ['valor' => 'Z'])->assertStatus(422);
        $this->patchJson($url($sn), ['valor' => 'sim'])->assertOk()->assertJsonPath('exibicao', 'Sim');

        $this->assertSame(5, $p->valoresExtras()->count());
        $this->patchJson($url($texto), ['valor' => ''])->assertOk()->assertJsonPath('valor', null);
        $this->assertSame(4, $p->valoresExtras()->count());
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_editado']);

        $this->get("/projetos/{$p->id}")->assertOk()->assertSee('Peso')->assertSee('12,5')->assertSee('data-editavel', false);
    }

    public function test_campo_arquivado_ou_de_outra_empresa_e_permissao(): void
    {
        $e = $this->empresa();
        $adm = $this->usuario($e);
        $p = $this->projeto($adm);
        $c = $this->campo($adm, 'Cliente', 'texto');

        $this->actingAs($this->usuario($e, 'Leitor'))->patchJson("/projetos/{$p->id}/campos-extras/{$c->id}", ['valor' => 'x'])->assertForbidden();
        $this->actingAs($this->usuario($this->empresa('Outra')))->patchJson("/projetos/{$p->id}/campos-extras/{$c->id}", ['valor' => 'x'])->assertNotFound();

        $this->actingAs($adm)->put("/configuracoes/campos-projeto/{$c->id}", ['nome' => 'Cliente']);
        $this->patchJson("/projetos/{$p->id}/campos-extras/{$c->id}", ['valor' => 'x'])->assertNotFound();
        $this->get("/projetos/{$p->id}")->assertOk()->assertDontSee('Cliente');
    }

    public function test_filtros_da_lista_por_texto_fase_responsavel_e_campo(): void
    {
        $e = $this->empresa();
        $adm = $this->usuario($e);
        $outro = $this->usuario($e);
        $a = $this->projeto($adm, 'Prensa hidráulica');
        $b = $this->projeto($adm, 'Torno CNC');
        $b->forceFill(['fase_atual' => 3, 'responsavel_id' => $outro->id])->save();
        $lista = $this->campo($adm, 'Linha', 'lista', "A\nB");
        $this->patchJson("/projetos/{$a->id}/campos-extras/{$lista->id}", ['valor' => 'A']);

        $this->get('/projetos')->assertOk()->assertSee('Prensa hidráulica')->assertSee('Torno CNC');
        $this->get('/projetos?q=prensa')->assertOk()->assertSee('Prensa hidráulica')->assertDontSee('Torno CNC');
        $this->get('/projetos?fase=3')->assertOk()->assertSee('Torno CNC')->assertDontSee('Prensa hidráulica');
        $this->get("/projetos?responsavel={$outro->id}")->assertOk()->assertSee('Torno CNC')->assertDontSee('Prensa hidráulica');
        $this->get("/projetos?cp[{$lista->id}]=A")->assertOk()->assertSee('Prensa hidráulica')->assertDontSee('Torno CNC');
        $this->get("/projetos?cp[{$lista->id}]=B")->assertOk()->assertDontSee('Prensa hidráulica');
        $this->get('/projetos?q[]=x&fase=abc&cp[999]=1')->assertOk();
        $this->get('/projetos?q=%25')->assertOk()->assertDontSee('Prensa hidráulica');
    }

    public function test_visoes_salvas_pessoais_e_compartilhadas(): void
    {
        $e = $this->empresa();
        $adm = $this->usuario($e);
        $leitor = $this->usuario($e, 'Leitor');
        $a = $this->projeto($adm, 'Prensa hidráulica');
        $b = $this->projeto($adm, 'Torno CNC');
        $b->forceFill(['fase_atual' => 3])->save();

        $this->post('/projetos/visoes', ['nome' => 'Vazia', 'filtros' => []])->assertSessionHasErrors('visao');
        $this->post('/projetos/visoes', ['nome' => 'Em projeto detalhado', 'compartilhada' => '1', 'filtros' => ['fase' => 3]])->assertSessionHasNoErrors();
        $visao = VisaoProjeto::firstOrFail();
        $this->assertTrue($visao->compartilhada);
        $this->assertSame(3, $visao->filtros['fase']);

        $this->get("/projetos?visao={$visao->id}")->assertOk()->assertSee('Torno CNC')->assertDontSee('Prensa hidráulica')->assertSee('Em projeto detalhado');

        // leitor ve a visao compartilhada, mas nao a remove; sua propria visao nao e compartilhavel
        $this->actingAs($leitor)->get("/projetos?visao={$visao->id}")->assertOk()->assertSee('Torno CNC');
        $this->actingAs($leitor)->delete("/projetos/visoes/{$visao->id}")->assertForbidden();
        $this->actingAs($leitor)->post('/projetos/visoes', ['nome' => 'Minha', 'compartilhada' => '1', 'filtros' => ['q' => 'x']])->assertSessionHasNoErrors();
        $propria = VisaoProjeto::where('nome', 'Minha')->firstOrFail();
        $this->assertFalse($propria->compartilhada);
        $this->actingAs($adm)->get("/projetos?visao={$propria->id}")->assertOk()->assertDontSee('Minha');

        // outra empresa nao enxerga
        $this->actingAs($this->usuario($this->empresa('Outra')))->get("/projetos?visao={$visao->id}")->assertOk()->assertDontSee('Em projeto detalhado');

        $this->actingAs($adm)->delete("/projetos/visoes/{$visao->id}")->assertRedirect();
        $this->assertDatabaseMissing('visoes_projeto', ['id' => $visao->id]);
    }
}
