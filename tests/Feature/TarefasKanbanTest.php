<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Projeto;
use App\Models\ProjetoTarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefasKanbanTest extends TestCase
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

    private function projeto(User $u, int $fase = 2): Projeto
    {
        $this->actingAs($u)->post('/projetos', ['nome' => 'Equipamento'])->assertSessionHasNoErrors();
        $p = Projeto::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();
        $p->forceFill(['fase_atual' => $fase])->save();

        return $p;
    }

    private function criar(User $u, Projeto $p, array $extra = [])
    {
        return $this->actingAs($u)->post("/projetos/{$p->id}/tarefas", $extra + ['titulo' => 'Definir requisitos', 'fase' => 1, 'status' => 'a_fazer']);
    }

    public function test_cria_tarefa_e_mostra_no_quadro(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);

        $this->criar($u, $p, ['inicio' => '2027-01-01', 'fim' => '2027-01-10', 'responsavel_id' => $u->id])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projeto_tarefas', ['projeto_id' => $p->id, 'titulo' => 'Definir requisitos', 'fase' => 1]);
        $this->assertDatabaseHas('auditoria', ['acao' => 'tarefa_criada']);
        $this->get("/projetos/{$p->id}/tarefas")->assertOk()->assertSee('Definir requisitos')->assertSee('A fazer')->assertSee('Em andamento')->assertSee('Concluída')->assertSee('js/quadro-tarefas.js', false);
    }

    public function test_valida_campos_e_bloqueia_fase_futura(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u, 2);

        $this->criar($u, $p, ['titulo' => ''])->assertSessionHasErrors('titulo');
        $this->criar($u, $p, ['fase' => 5])->assertSessionHasErrors('fase');
        $this->criar($u, $p, ['inicio' => '2027-02-01', 'fim' => '2027-01-01'])->assertSessionHasErrors('fim');
        $this->criar($u, $p, ['status' => 'xyz'])->assertSessionHasErrors('status');
        $estranho = $this->usuario($this->empresa('Outra'));
        $this->criar($u, $p, ['responsavel_id' => $estranho->id])->assertSessionHasErrors('responsavel_id');
        $this->assertSame(0, ProjetoTarefa::count());
    }

    public function test_edita_e_remove_tarefa(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $this->criar($u, $p);
        $t = ProjetoTarefa::firstOrFail();

        $this->put("/projetos/{$p->id}/tarefas/{$t->id}", ['titulo' => 'Novo título', 'fase' => 2, 'status' => 'em_andamento'])->assertSessionHasNoErrors();
        $this->assertSame('Novo título', $t->fresh()->titulo);

        $this->delete("/projetos/{$p->id}/tarefas/{$t->id}")->assertRedirect();
        $this->assertSame(0, ProjetoTarefa::count());
        $this->assertDatabaseHas('auditoria', ['acao' => 'tarefa_removida']);
    }

    public function test_mover_cartao_muda_coluna_e_ordem(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $this->criar($u, $p, ['titulo' => 'A']);
        $this->criar($u, $p, ['titulo' => 'B']);
        [$a, $b] = [ProjetoTarefa::where('titulo', 'A')->first(), ProjetoTarefa::where('titulo', 'B')->first()];

        $this->patchJson("/projetos/{$p->id}/tarefas/{$a->id}/mover", ['status' => 'concluida', 'ids' => [$a->id]])->assertOk()->assertJsonPath('status', 'concluida');
        $this->patchJson("/projetos/{$p->id}/tarefas/{$b->id}/mover", ['status' => 'concluida', 'ids' => [$b->id, $a->id]])->assertOk();

        $this->assertSame('concluida', $a->fresh()->status);
        $this->assertSame(1, $b->fresh()->ordem);
        $this->assertSame(2, $a->fresh()->ordem);
        $this->assertDatabaseHas('auditoria', ['acao' => 'tarefa_movida']);

        $this->patchJson("/projetos/{$p->id}/tarefas/{$a->id}/mover", ['status' => 'invalido', 'ids' => [$a->id]])->assertStatus(422);
        $this->patchJson("/projetos/{$p->id}/tarefas/{$a->id}/mover", ['status' => 'a_fazer', 'ids' => [$a->id, 9999]])->assertStatus(422);
    }

    public function test_leitor_ve_mas_nao_altera_e_outra_empresa_nao_acessa(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);
        $this->criar($u, $p);
        $t = ProjetoTarefa::firstOrFail();

        $leitor = $this->usuario($e, 'Leitor');
        $this->actingAs($leitor)->get("/projetos/{$p->id}/tarefas")->assertOk()->assertDontSee('draggable', false)->assertDontSee('Nova tarefa');
        $this->actingAs($leitor)->patchJson("/projetos/{$p->id}/tarefas/{$t->id}/mover", ['status' => 'concluida', 'ids' => [$t->id]])->assertForbidden();
        $this->actingAs($leitor)->post("/projetos/{$p->id}/tarefas", ['titulo' => 'x', 'fase' => 0, 'status' => 'a_fazer'])->assertForbidden();

        $outro = $this->usuario($this->empresa('Outra'));
        $this->actingAs($outro)->get("/projetos/{$p->id}/tarefas")->assertNotFound();
    }

    public function test_tarefa_de_outro_projeto_nao_e_alcancada(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p1 = $this->projeto($u);
        $p2 = $this->projeto($u);
        $this->criar($u, $p1);
        $t = ProjetoTarefa::firstOrFail();

        $this->delete("/projetos/{$p2->id}/tarefas/{$t->id}")->assertNotFound();
        $this->assertSame(1, ProjetoTarefa::count());
    }

    public function test_filtro_por_fase_e_atalho_no_menu(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $this->criar($u, $p, ['titulo' => 'Da fase um', 'fase' => 1]);
        $this->criar($u, $p, ['titulo' => 'Da fase dois', 'fase' => 2]);

        $this->get("/projetos/{$p->id}/tarefas?fase=1")->assertOk()->assertSee('Da fase um')->assertDontSee('Da fase dois');
        $this->get("/projetos/{$p->id}")->assertSee("/projetos/{$p->id}/tarefas", false);
    }
}
