<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Projeto;
use App\Models\ProjetoTarefa;
use App\Models\ProjetoTarefaDependencia;
use App\Models\User;
use App\Services\Gantt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GanttTest extends TestCase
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
        $p = Projeto::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();
        $p->forceFill(['fase_atual' => 3])->save();

        return $p;
    }

    private function tarefa(Projeto $p, string $titulo, ?string $inicio, ?string $fim, int $fase = 1): ProjetoTarefa
    {
        $t = new ProjetoTarefa(['titulo' => $titulo, 'fase' => $fase, 'status' => 'a_fazer', 'inicio' => $inicio, 'fim' => $fim]);
        $t->empresa_id = $p->empresa_id;
        $t->projeto_id = $p->id;
        $t->save();

        return $t;
    }

    private function dep(ProjetoTarefa $depois, ProjetoTarefa $antes, int $atraso = 0): ProjetoTarefaDependencia
    {
        $d = new ProjetoTarefaDependencia(['atraso_dias' => $atraso]);
        $d->empresa_id = $depois->empresa_id;
        $d->tarefa_id = $depois->id;
        $d->predecessora_id = $antes->id;
        $d->save();

        return $d;
    }

    public function test_tela_vazia_sem_datas_e_com_barras_quando_ha_datas(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $this->tarefa($p, 'Sem datas', null, null);

        $this->get("/projetos/{$p->id}/gantt")->assertOk()->assertSee('Nenhuma tarefa com datas')->assertDontSee('<svg class="gantt"', false);

        $this->tarefa($p, 'Modelar peça', '2027-01-04', '2027-01-15');
        $this->get("/projetos/{$p->id}/gantt")->assertOk()->assertSee('<svg class="gantt"', false)->assertSee('Modelar peça')->assertSee('g-barra', false);
        foreach (['dia', 'semana', 'mes'] as $escala) {
            $this->get("/projetos/{$p->id}/gantt?escala={$escala}")->assertOk();
        }
        $this->get("/projetos/{$p->id}/gantt?escala=hack&abrir=abc,1")->assertOk();
    }

    public function test_caminho_critico_e_conflito_de_dependencia(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $a = $this->tarefa($p, 'A', '2027-01-04', '2027-01-08');
        $b = $this->tarefa($p, 'B', '2027-01-09', '2027-01-15');
        $curta = $this->tarefa($p, 'Curta', '2027-01-04', '2027-01-05');
        $this->dep($b, $a);

        $criticas = Gantt::criticas($p->tarefas()->get(), ProjetoTarefaDependencia::all());
        $this->assertContains($a->id, $criticas);
        $this->assertContains($b->id, $criticas);
        $this->assertNotContains($curta->id, $criticas, 'tarefa curta e solta tem folga');

        $this->assertFalse(Gantt::conflita(ProjetoTarefaDependencia::first()->load(['tarefa', 'predecessora'])));
        $c = $this->tarefa($p, 'C', '2027-01-06', '2027-01-07');
        $d = $this->dep($c, $a);
        $this->assertTrue(Gantt::conflita($d->load(['tarefa', 'predecessora'])));
        $this->get("/projetos/{$p->id}/gantt")->assertOk()->assertSee('g-dep-conflito', false)->assertSee('Conflito');
    }

    public function test_cria_e_remove_dependencia_com_validacoes(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);
        $a = $this->tarefa($p, 'A', '2027-01-04', '2027-01-08');
        $b = $this->tarefa($p, 'B', '2027-01-11', '2027-01-15');
        $outroProjeto = $this->projeto($u, 'Outro');
        $x = $this->tarefa($outroProjeto, 'X', '2027-01-04', '2027-01-08');

        $url = "/projetos/{$p->id}/dependencias";
        $this->post($url, ['tarefa_id' => $b->id, 'predecessora_id' => $a->id, 'atraso_dias' => 2])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projeto_tarefa_dependencias', ['tarefa_id' => $b->id, 'predecessora_id' => $a->id, 'atraso_dias' => 2]);
        $this->assertDatabaseHas('auditoria', ['acao' => 'tarefa_dependencia_criada']);

        $this->post($url, ['tarefa_id' => $b->id, 'predecessora_id' => $a->id])->assertSessionHasErrors('tarefa_id');
        $this->post($url, ['tarefa_id' => $a->id, 'predecessora_id' => $a->id])->assertSessionHasErrors('predecessora_id');
        $this->post($url, ['tarefa_id' => $a->id, 'predecessora_id' => $b->id])->assertSessionHasErrors('tarefa_id');
        $this->post($url, ['tarefa_id' => $x->id, 'predecessora_id' => $a->id])->assertSessionHasErrors('tarefa_id');

        $dep = ProjetoTarefaDependencia::firstOrFail();
        $this->delete("/projetos/{$outroProjeto->id}/dependencias/{$dep->id}")->assertNotFound();
        $this->delete("/projetos/{$p->id}/dependencias/{$dep->id}")->assertRedirect();
        $this->assertSame(0, ProjetoTarefaDependencia::count());
    }

    public function test_subprojeto_recolhido_e_expandido(): void
    {
        $u = $this->usuario($this->empresa());
        $pai = $this->projeto($u, 'Equipamento');
        $sub = $this->projeto($u, 'Placa PCB');
        $this->tarefa($pai, 'Montagem final', '2027-02-01', '2027-02-10');
        $this->tarefa($sub, 'Layout da placa', '2027-01-04', '2027-01-20');
        $this->post("/projetos/{$pai->id}/vinculos", ['subprojeto_id' => $sub->id, 'para_fase_pai' => 3, 'fase_exigida' => 3])->assertSessionHasNoErrors();

        $this->get("/projetos/{$pai->id}/gantt")->assertOk()->assertSee('Placa PCB')->assertSee('▸', false)->assertDontSee('Layout da placa');
        $this->get("/projetos/{$pai->id}/gantt?abrir={$sub->id}")->assertOk()->assertSee('▾', false)->assertSee('Layout da placa');
    }

    public function test_linha_de_base_so_para_quem_aprova_e_guarda_datas(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);
        $t = $this->tarefa($p, 'A', '2027-01-04', '2027-01-08');
        $this->tarefa($p, 'Sem datas', null, null);

        $this->actingAs($this->usuario($e, 'Leitor'))->post("/projetos/{$p->id}/linha-de-base")->assertForbidden();

        $this->actingAs($u)->post("/projetos/{$p->id}/linha-de-base")->assertSessionHasNoErrors();
        $t->refresh();
        $this->assertSame('2027-01-08', $t->base_fim->format('Y-m-d'));
        $this->assertNotNull($p->fresh()->linha_de_base_em);
        $this->assertDatabaseHas('auditoria', ['acao' => 'linha_de_base_salva']);
        $this->get("/projetos/{$p->id}/gantt")->assertOk()->assertSee('g-base', false)->assertSee('Linha de base salva');
    }

    public function test_leitor_ve_cronograma_sem_formularios_e_outra_empresa_nao(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);
        $this->tarefa($p, 'A', '2027-01-04', '2027-01-08');

        $this->actingAs($this->usuario($e, 'Leitor'))->get("/projetos/{$p->id}/gantt")->assertOk()->assertDontSee('Criar dependência')->assertDontSee('Salvar linha de base');
        $this->actingAs($this->usuario($this->empresa('Outra')))->get("/projetos/{$p->id}/gantt")->assertNotFound();
        $this->actingAs($u)->get("/projetos/{$p->id}")->assertSee("/projetos/{$p->id}/gantt", false);
    }
}
