<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Projeto;
use App\Models\ProjetoAprovador;
use App\Models\User;
use App\Notifications\AprovacaoPendenteNotification;
use App\Services\AprovacaoEtapas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AprovacaoEtapasTest extends TestCase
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

    private function projeto(User $u): Projeto
    {
        $this->actingAs($u)->post('/projetos', ['nome' => 'Equipamento'])->assertSessionHasNoErrors();
        $p = Projeto::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();
        $p->forceFill(['fase_atual' => 1])->save();

        return $p;
    }

    private function aprovador(User $quem, Projeto $p, User $u, int $etapa, ?int $prazo = null)
    {
        return $this->actingAs($quem)->post("/projetos/{$p->id}/aprovadores", ['user_id' => $u->id, 'etapa' => $etapa, 'prazo_dias' => $prazo]);
    }

    private function decidir(User $u, Projeto $p, string $decisao = 'aprovar', string $parecer = 'Parecer com mais de dez caracteres')
    {
        return $this->actingAs($u)->post("/projetos/{$p->id}/fase", ['decisao' => $decisao, 'parecer' => $parecer]);
    }

    public function test_cadastro_do_fluxo_com_validacoes_e_remocao(): void
    {
        $e = $this->empresa();
        $adm = $this->usuario($e);
        $p = $this->projeto($adm);
        $leitor = $this->usuario($e, 'Leitor');
        $outro = $this->usuario($this->empresa('Outra'));

        $this->aprovador($adm, $p, $adm, 1, 3)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projeto_aprovadores', ['projeto_id' => $p->id, 'user_id' => $adm->id, 'etapa' => 1, 'prazo_dias' => 3]);
        $this->aprovador($adm, $p, $adm, 1)->assertSessionHasErrors('user_id');
        $this->aprovador($adm, $p, $leitor, 1)->assertSessionHasErrors('user_id');
        $this->aprovador($adm, $p, $outro, 1)->assertSessionHasErrors('user_id');
        $this->actingAs($adm)->post("/projetos/{$p->id}/aprovadores", ['user_id' => $adm->id, 'etapa' => 99])->assertSessionHasErrors('etapa');
        $this->actingAs($leitor)->post("/projetos/{$p->id}/aprovadores", ['user_id' => $adm->id, 'etapa' => 1])->assertForbidden();

        $this->actingAs($adm)->get("/projetos/{$p->id}/aprovacao")->assertOk()->assertSee('Fluxo de aprovação de fase');

        $a = ProjetoAprovador::firstOrFail();
        $this->actingAs($adm)->delete("/projetos/{$p->id}/aprovadores/{$a->id}")->assertRedirect();
        $this->assertSame(0, ProjetoAprovador::count());
        $this->assertDatabaseHas('auditoria', ['acao' => 'aprovador_removido']);
    }

    public function test_sequencial_so_vota_quem_esta_na_vez_e_fase_avanca_no_fim(): void
    {
        $e = $this->empresa();
        $a = $this->usuario($e);
        $b = $this->usuario($e);
        $p = $this->projeto($a);
        $this->aprovador($a, $p, $a, 1);
        $this->aprovador($a, $p, $b, 2);

        $this->decidir($b, $p)->assertSessionHasErrors('fase');
        $this->assertSame(1, $p->fresh()->fase_atual);

        $this->decidir($a, $p)->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(1, $p->fresh()->fase_atual, 'ainda falta a etapa 2');
        $this->assertDatabaseHas('projeto_votos', ['projeto_id' => $p->id, 'user_id' => $a->id, 'decisao' => 'aprovado']);
        $this->decidir($a, $p)->assertSessionHasErrors('fase');

        $this->decidir($b, $p)->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(2, $p->fase_atual);
        $this->assertSame(2, $p->rodada_aprovacao);
        $this->assertDatabaseHas('projeto_portoes', ['projeto_id' => $p->id, 'de_fase' => 1, 'para_fase' => 2, 'decisao' => 'aprovado']);
        $this->assertSame(1, AprovacaoEtapas::pendentes($p)->min('etapa'), 'nova rodada recomeca na etapa 1');
    }

    public function test_paralelo_exige_todos_e_devolver_por_qualquer_um(): void
    {
        $e = $this->empresa();
        $a = $this->usuario($e);
        $b = $this->usuario($e);
        $p = $this->projeto($a);
        $this->aprovador($a, $p, $a, 1);
        $this->aprovador($a, $p, $b, 1);

        $this->decidir($a, $p)->assertSessionHasNoErrors();
        $this->assertSame(1, $p->fresh()->fase_atual);
        $this->decidir($b, $p, 'devolver', 'Faltou o requisito de segurança')->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(0, $p->fase_atual);
        $this->assertDatabaseHas('projeto_portoes', ['projeto_id' => $p->id, 'decisao' => 'devolvido']);
        $this->assertDatabaseHas('auditoria', ['acao' => 'voto_de_fase']);
    }

    public function test_sem_fluxo_continua_a_regra_simples(): void
    {
        $adm = $this->usuario($this->empresa());
        $p = $this->projeto($adm);

        $this->decidir($adm, $p)->assertSessionHasNoErrors();
        $this->assertSame(2, $p->fresh()->fase_atual);
    }

    public function test_prazo_e_lembretes_sem_repeticao(): void
    {
        config(['seguranca.email_ativo' => true]);
        Cache::flush();
        Notification::fake();
        $e = $this->empresa();
        $a = $this->usuario($e);
        $p = $this->projeto($a);
        $this->aprovador($a, $p, $a, 1, 2);

        $this->artisan('projetos:lembrar-aprovacoes')->assertSuccessful();
        Notification::assertSentToTimes($a, AprovacaoPendenteNotification::class, 1);
        $this->artisan('projetos:lembrar-aprovacoes')->assertSuccessful();
        Notification::assertSentToTimes($a, AprovacaoPendenteNotification::class, 1);

        $p->forceFill(['aprovacao_iniciada_em' => now()->subDays(5)])->save();
        $this->artisan('projetos:lembrar-aprovacoes')->assertSuccessful();
        Notification::assertSentToTimes($a, AprovacaoPendenteNotification::class, 2);
        $this->actingAs($a)->get("/projetos/{$p->id}/aprovacao")->assertOk()->assertSee('atrasado');
    }

    public function test_sem_email_ligado_nao_envia_e_tela_do_projeto_mostra_o_fluxo(): void
    {
        config(['seguranca.email_ativo' => false]);
        Notification::fake();
        $a = $this->usuario($this->empresa());
        $p = $this->projeto($a);
        $this->aprovador($a, $p, $a, 1);

        $this->artisan('projetos:lembrar-aprovacoes')->assertSuccessful();
        Notification::assertNothingSent();
        $this->actingAs($a)->get("/projetos/{$p->id}")->assertOk()->assertSee('Fluxo em etapas')->assertSee("/projetos/{$p->id}/aprovacao", false);
    }
}
