<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaSegmento;
use App\Models\Item;
use App\Models\Projeto;
use App\Models\ProjetoVinculo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubprojetosTest extends TestCase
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

    private function projeto(User $usuario, string $nome): Projeto
    {
        $this->actingAs($usuario)->post('/projetos', ['nome' => $nome])->assertSessionHasNoErrors();

        return Projeto::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();
    }

    private function fase(Projeto $projeto, int $fase): void
    {
        $projeto->forceFill(['fase_atual' => $fase])->save();
    }

    private function modo(Empresa $empresa, string $modo): void
    {
        $registro = new EmpresaSegmento;
        $registro->empresa_id = $empresa->id;
        $registro->segmento = 'projeto_desenvolvimento';
        $registro->modo = $modo;
        $registro->save();
    }

    private function vincular(User $usuario, Projeto $pai, Projeto $sub, int $para = 3, int $exigida = 6)
    {
        return $this->actingAs($usuario)->post("/projetos/{$pai->id}/vinculos", [
            'subprojeto_id' => $sub->id, 'para_fase_pai' => $para, 'fase_exigida' => $exigida,
        ]);
    }

    public function test_vincula_subprojeto_e_um_subprojeto_pode_servir_a_varios_pais(): void
    {
        $u = $this->usuario($this->empresa());
        $placa = $this->projeto($u, 'Placa PCB');
        $equipA = $this->projeto($u, 'Equipamento A');
        $equipB = $this->projeto($u, 'Equipamento B');

        $this->vincular($u, $equipA, $placa)->assertSessionHasNoErrors();
        $this->vincular($u, $equipB, $placa)->assertSessionHasNoErrors();

        $this->assertSame(2, ProjetoVinculo::where('subprojeto_id', $placa->id)->count());
        $this->get("/projetos/{$placa->id}/subprojetos")->assertOk()->assertSee($equipA->codigo)->assertSee($equipB->codigo);
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_vinculado']);
    }

    public function test_recusa_vinculo_consigo_mesmo_duplicado_e_ciclos(): void
    {
        $u = $this->usuario($this->empresa());
        $a = $this->projeto($u, 'A');
        $b = $this->projeto($u, 'B');
        $c = $this->projeto($u, 'C');

        $this->vincular($u, $a, $a)->assertSessionHasErrors('vinculo');

        $this->vincular($u, $a, $b)->assertSessionHasNoErrors();
        $this->vincular($u, $a, $b)->assertSessionHasErrors('vinculo');
        $this->vincular($u, $b, $a)->assertSessionHasErrors('vinculo');

        $this->vincular($u, $b, $c)->assertSessionHasNoErrors();
        $this->vincular($u, $c, $a)->assertSessionHasErrors('vinculo');

        $this->assertSame(2, ProjetoVinculo::count());
    }

    public function test_nao_vincula_projeto_de_outra_empresa(): void
    {
        $u1 = $this->usuario($this->empresa('Alfa'));
        $u2 = $this->usuario($this->empresa('Beta'));
        $meu = $this->projeto($u1, 'Meu');
        $alheio = $this->projeto($u2, 'Alheio');

        $this->vincular($u1, $meu, $alheio)->assertSessionHasErrors('subprojeto_id');
        $this->assertSame(0, ProjetoVinculo::withoutGlobalScopes()->count());
    }

    public function test_leitor_nao_vincula_nem_remove(): void
    {
        $e = $this->empresa();
        $admin = $this->usuario($e);
        $leitor = $this->usuario($e, 'Leitor');
        $a = $this->projeto($admin, 'A');
        $b = $this->projeto($admin, 'B');
        $this->vincular($admin, $a, $b);

        $this->vincular($leitor, $a, $b, 4)->assertForbidden();
        $this->actingAs($leitor)->delete("/projetos/{$a->id}/vinculos/{$b->id}")->assertForbidden();
        $this->assertSame(1, ProjetoVinculo::count());
    }

    public function test_remove_vinculo(): void
    {
        $u = $this->usuario($this->empresa());
        $a = $this->projeto($u, 'A');
        $b = $this->projeto($u, 'B');
        $this->vincular($u, $a, $b);

        $this->actingAs($u)->delete("/projetos/{$a->id}/vinculos/{$b->id}")->assertSessionHasNoErrors();

        $this->assertSame(0, ProjetoVinculo::count());
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_desvinculado']);
    }

    public function test_modo_obrigatorio_bloqueia_o_fase_ate_o_subprojeto_chegar_na_fase(): void
    {
        $e = $this->empresa();
        $this->modo($e, 'obrigatorio');
        $u = $this->usuario($e);
        $placa = $this->projeto($u, 'Placa PCB');
        $equip = $this->projeto($u, 'Equipamento');
        $this->fase($equip, 2);
        $this->vincular($u, $equip, $placa, 3, 4);

        $this->actingAs($u)->post("/projetos/{$equip->id}/fase", ['decisao' => 'aprovar', 'parecer' => 'Conceito aprovado pela diretoria'])
            ->assertSessionHasErrors('fase');
        $this->assertSame(2, $equip->fresh()->fase_atual);

        $this->fase($placa, 4);
        $this->actingAs($u)->post("/projetos/{$equip->id}/fase", ['decisao' => 'aprovar', 'parecer' => 'Conceito aprovado pela diretoria'])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $equip->fresh()->fase_atual);
    }

    public function test_modo_aviso_exige_justificativa_e_registra_a_excecao(): void
    {
        $e = $this->empresa();
        $this->modo($e, 'aviso');
        $u = $this->usuario($e);
        $placa = $this->projeto($u, 'Placa PCB');
        $equip = $this->projeto($u, 'Equipamento');
        $this->fase($equip, 2);
        $this->vincular($u, $equip, $placa, 3, 4);

        $this->actingAs($u)->post("/projetos/{$equip->id}/fase", ['decisao' => 'aprovar'])->assertSessionHasErrors('parecer');
        $this->assertSame(2, $equip->fresh()->fase_atual);

        $this->actingAs($u)->post("/projetos/{$equip->id}/fase", ['decisao' => 'aprovar', 'parecer' => 'Placa atrasada, seguimos com o conceito'])
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $equip->fresh()->fase_atual);
        $this->assertStringContainsString('subprojetos pendentes', $equip->portoes()->first()->parecer);
        $this->assertStringContainsString($placa->codigo, $equip->portoes()->first()->parecer);
    }

    public function test_modo_desligado_ignora_os_vinculos_e_devolver_nunca_e_bloqueado(): void
    {
        $e = $this->empresa();
        $this->modo($e, 'desligado');
        $u = $this->usuario($e);
        $placa = $this->projeto($u, 'Placa PCB');
        $equip = $this->projeto($u, 'Equipamento');
        $this->fase($equip, 2);
        $this->vincular($u, $equip, $placa, 3, 6);

        $this->actingAs($u)->post("/projetos/{$equip->id}/fase", ['decisao' => 'aprovar'])->assertSessionHasNoErrors();
        $this->assertSame(3, $equip->fresh()->fase_atual);

        $this->modo2($e, 'obrigatorio');
        $this->actingAs($u)->post("/projetos/{$equip->id}/fase", ['decisao' => 'devolver', 'parecer' => 'Voltar para refazer o conceito'])->assertSessionHasNoErrors();
        $this->assertSame(2, $equip->fresh()->fase_atual);
    }

    private function modo2(Empresa $empresa, string $modo): void
    {
        EmpresaSegmento::withoutGlobalScopes()->where('empresa_id', $empresa->id)->where('segmento', 'projeto_desenvolvimento')->update(['modo' => $modo]);
        $empresa->refresh();
    }

    public function test_tela_do_projeto_mostra_pendencias_da_fase(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $placa = $this->projeto($u, 'Placa PCB');
        $equip = $this->projeto($u, 'Equipamento');
        $this->vincular($u, $equip, $placa, 1, 5);

        $this->get("/projetos/{$equip->id}")->assertOk()
            ->assertSee('Avanço de fase retido por subprojetos');
        $this->get("/projetos/{$equip->id}/subprojetos")->assertOk()
            ->assertSee('Subprojetos exigidos')
            ->assertSee($placa->codigo);
        $this->get("/projetos/{$placa->id}/subprojetos")->assertOk()->assertSee('Também é subprojeto de');
    }

    public function test_entregavel_marcado_ao_vincular_item_e_alternavel(): void
    {
        $u = $this->usuario($this->empresa());
        $projeto = $this->projeto($u, 'Placa PCB');
        $this->post('/itens', ['descricao' => 'Placa PCB', 'tipo' => 'montagem', 'unidade' => 'un', 'controle' => 'nenhum'])->assertSessionHasNoErrors();
        $item = Item::orderByDesc('id')->firstOrFail();

        $this->post("/projetos/{$projeto->id}/itens", ['item_id' => $item->id, 'entregavel' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $projeto->itens()->first()->pivot->entregavel);
        $this->get("/itens/{$item->id}")->assertOk()->assertSee('(entregável)');

        $this->put("/projetos/{$projeto->id}/itens/{$item->id}/entregavel", ['entregavel' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $projeto->itens()->first()->pivot->entregavel);
        $this->assertDatabaseHas('auditoria', ['acao' => 'projeto_entregavel_alterado']);
    }

    public function test_item_criado_dentro_do_projeto_pode_nascer_como_entregavel(): void
    {
        $u = $this->usuario($this->empresa());
        $projeto = $this->projeto($u, 'Molde da carcaça');

        $this->post('/itens', [
            'descricao' => 'Molde da carcaça', 'tipo' => 'peca_fabricada', 'unidade' => 'un', 'controle' => 'nenhum',
            'projeto' => $projeto->id, 'entregavel' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue((bool) $projeto->itens()->first()->pivot->entregavel);
    }

    public function test_marcar_entregavel_de_item_que_nao_e_do_projeto_da_404(): void
    {
        $u = $this->usuario($this->empresa());
        $projeto = $this->projeto($u, 'P');
        $this->post('/itens', ['descricao' => 'X', 'tipo' => 'comprado', 'unidade' => 'un', 'controle' => 'nenhum']);
        $item = Item::orderByDesc('id')->firstOrFail();

        $this->put("/projetos/{$projeto->id}/itens/{$item->id}/entregavel", ['entregavel' => '1'])->assertNotFound();
    }
}
