<?php

namespace Tests\Feature;

use App\Http\Controllers\HoraController;
use App\Models\Empresa;
use App\Models\Projeto;
use App\Models\ProjetoComentario;
use App\Models\ProjetoHora;
use App\Models\ProjetoTarefa;
use App\Models\User;
use App\Notifications\MencaoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProjetosMediaPrioridadeTest extends TestCase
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

    private function tarefa(Projeto $p, string $titulo, ?string $ini, ?string $fim, string $status = 'a_fazer', ?int $resp = null): ProjetoTarefa
    {
        $t = new ProjetoTarefa(['titulo' => $titulo, 'fase' => 0, 'status' => $status, 'inicio' => $ini, 'fim' => $fim, 'responsavel_id' => $resp]);
        $t->empresa_id = $p->empresa_id;
        $t->projeto_id = $p->id;
        $t->save();

        return $t;
    }

    public function test_atividade_lista_eventos_do_projeto_so_da_empresa(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $p = $this->projeto($u);
        $this->patchJson("/projetos/{$p->id}/campos/nome", ['valor' => 'Novo nome']);

        $this->get("/projetos/{$p->id}/atividade")->assertOk()->assertSee('Projeto criado')->assertSee('Campo do projeto editado')->assertSee($u->name);
        $this->actingAs($this->usuario($this->empresa('Outra')))->get("/projetos/{$p->id}/atividade")->assertNotFound();
    }

    public function test_comentario_com_mencao_valida_e_notifica_so_com_email_ligado(): void
    {
        config(['seguranca.email_ativo' => true]);
        Notification::fake();
        $e = $this->empresa();
        $u = $this->usuario($e);
        $colega = $this->usuario($e);
        $estranho = $this->usuario($this->empresa('Outra'));
        $p = $this->projeto($u);
        $t = $this->tarefa($p, 'Modelar', null, null);

        $this->post("/projetos/{$p->id}/comentarios", ['texto' => 'Olá <b>time</b>', 'tarefa_id' => $t->id, 'mencionados' => [$colega->id, $u->id]])->assertSessionHasNoErrors();
        $c = ProjetoComentario::firstOrFail();
        $this->assertSame([$colega->id], $c->mencionados, 'autor nao menciona a si mesmo');
        Notification::assertSentTo($colega, MencaoNotification::class);
        Notification::assertNotSentTo($u, MencaoNotification::class);

        $this->post("/projetos/{$p->id}/comentarios", ['texto' => 'x', 'mencionados' => [$colega->id]])->assertSessionHasErrors('texto');
        $this->post("/projetos/{$p->id}/comentarios", ['texto' => 'Com estranho', 'mencionados' => [$estranho->id]])->assertSessionHasErrors('mencionados.0');

        $this->get("/projetos/{$p->id}/conversa")->assertOk()->assertSee('&lt;b&gt;time&lt;/b&gt;', false)->assertDontSee('<b>time</b>', false);
        $this->get("/projetos/{$p->id}/conversa?tarefa={$t->id}")->assertOk()->assertSee('Modelar');
    }

    public function test_comentario_permissoes_e_remocao(): void
    {
        $e = $this->empresa();
        $adm = $this->usuario($e);
        $p = $this->projeto($adm);
        $leitor = $this->usuario($e, 'Leitor');
        $this->actingAs($leitor)->post("/projetos/{$p->id}/comentarios", ['texto' => 'Oi leitor'])->assertForbidden();
        $this->actingAs($leitor)->get("/projetos/{$p->id}/conversa")->assertOk()->assertDontSee('Novo comentário');

        $this->actingAs($adm)->post("/projetos/{$p->id}/comentarios", ['texto' => 'Do admin']);
        $c = ProjetoComentario::firstOrFail();
        $this->actingAs($leitor)->delete("/projetos/{$p->id}/comentarios/{$c->id}")->assertForbidden();
        $this->actingAs($adm)->delete("/projetos/{$p->id}/comentarios/{$c->id}")->assertRedirect();
        $this->assertSame(0, ProjetoComentario::count());
    }

    public function test_apontamento_de_horas_formatos_totais_e_validacoes(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $outro = $this->usuario($e);
        $p = $this->projeto($u);
        $t = $this->tarefa($p, 'Modelar', null, null);
        $hoje = now()->format('Y-m-d');

        $this->post("/projetos/{$p->id}/horas", ['data' => $hoje, 'duracao' => '1:30', 'tarefa_id' => $t->id, 'descricao' => 'Modelagem'])->assertSessionHasNoErrors();
        $this->post("/projetos/{$p->id}/horas", ['data' => $hoje, 'duracao' => '2,5'])->assertSessionHasNoErrors();
        $this->assertSame([90, 150], ProjetoHora::orderBy('id')->pluck('minutos')->all());

        $this->post("/projetos/{$p->id}/horas", ['data' => $hoje, 'duracao' => 'abc'])->assertSessionHasErrors('duracao');
        $this->post("/projetos/{$p->id}/horas", ['data' => $hoje, 'duracao' => '0:00'])->assertSessionHasErrors('duracao');
        $this->post("/projetos/{$p->id}/horas", ['data' => now()->addDay()->format('Y-m-d'), 'duracao' => '1'])->assertSessionHasErrors('data');
        $this->post("/projetos/{$p->id}/horas", ['data' => $hoje, 'duracao' => '1', 'tarefa_id' => 9999])->assertSessionHasErrors('tarefa_id');

        $this->get("/projetos/{$p->id}/horas")->assertOk()->assertSee('Total do mês: 4h00')->assertSee('Modelagem')->assertSee('Sem tarefa');
        $this->get("/projetos/{$p->id}/horas?mes=lixo")->assertOk();

        $hora = ProjetoHora::first();
        $this->actingAs($this->usuario($e, 'Leitor'))->delete("/projetos/{$p->id}/horas/{$hora->id}")->assertForbidden();
        $this->actingAs($u)->delete("/projetos/{$p->id}/horas/{$hora->id}")->assertRedirect();
        $this->assertSame(1, ProjetoHora::count());
        $this->assertSame(90, HoraController::minutos('1:30'));
    }

    public function test_calendario_do_projeto_e_geral_com_filtro_das_minhas(): void
    {
        $e = $this->empresa();
        $u = $this->usuario($e);
        $outro = $this->usuario($e);
        $p = $this->projeto($u, 'Prensa');
        $q = $this->projeto($u, 'Torno');
        $this->tarefa($p, 'Montar prensa', '2027-01-05', '2027-01-07', 'em_andamento', $u->id);
        $this->tarefa($q, 'Usinar eixo', '2027-01-20', '2027-01-20', 'a_fazer', $outro->id);

        $this->get('/projetos/calendario?mes=2027-01')->assertOk()->assertSee('Montar prensa')->assertSee('Usinar eixo')->assertSee('/2027');
        $this->get('/projetos/calendario?mes=2027-01&minhas=1')->assertOk()->assertSee('Montar prensa')->assertDontSee('Usinar eixo');
        $this->get("/projetos/{$q->id}/calendario?mes=2027-01")->assertOk()->assertSee('Usinar eixo')->assertDontSee('Montar prensa');
        $this->get('/projetos/calendario?mes=2027-02')->assertOk()->assertDontSee('Montar prensa');
        $this->actingAs($this->usuario($this->empresa('Outra')))->get("/projetos/{$p->id}/calendario")->assertNotFound();
    }

    public function test_indicadores_mostram_numeros_e_respeitam_a_empresa(): void
    {
        $u = $this->usuario($this->empresa());
        $p = $this->projeto($u);
        $this->tarefa($p, 'Atrasada demais', '2020-01-01', '2020-01-10');
        $this->post("/projetos/{$p->id}/horas", ['data' => now()->format('Y-m-d'), 'duracao' => '3']);
        $this->post("/projetos/{$p->id}/aprovadores", ['user_id' => $u->id, 'etapa' => 1, 'prazo_dias' => 1]);

        $this->get('/projetos/indicadores')->assertOk()->assertSee('Tarefas atrasadas')->assertSee('Atrasada demais')->assertSee('class="lista-barras"', false)->assertSee('(você)', false);

        $outra = $this->usuario($this->empresa('Outra'));
        $this->actingAs($outra)->get('/projetos/indicadores')->assertOk()->assertDontSee('Atrasada demais');
    }
}
