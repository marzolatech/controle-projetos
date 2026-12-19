<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaSegmento;
use App\Models\EstruturaLinha;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class EstruturaBomTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(?Empresa $empresa = null): User
    {
        $empresa ??= Empresa::create(['nome' => 'Indústria Alfa']);

        return User::factory()->comDoisFatores()->create(['empresa_id' => $empresa->id, 'cargo_id' => $empresa->cargo('Administrador da empresa')->id]);
    }

    private function item(User $u, string $tipo, string $descricao, string $unidade = 'un'): Item
    {
        $this->actingAs($u)->post('/itens', ['descricao' => $descricao, 'tipo' => $tipo, 'unidade' => $unidade, 'controle' => 'nenhum'])->assertSessionHasNoErrors();

        return Item::orderByDesc('id')->firstOrFail();
    }

    private function linha(Item $pai, Item $filho, ?string $qtd = '1', string $rev = 'A')
    {
        return $this->post("/itens/{$pai->id}/revisoes/{$rev}/estrutura", ['item_filho' => $filho->id, 'quantidade' => $qtd]);
    }

    private function liberar(Item $item, string $letra = 'A'): void
    {
        $this->post("/itens/{$item->id}/revisoes/{$letra}/liberar", ['marcados' => []]);
    }

    private function desligar(User $u, string $modo = 'desligado'): void
    {
        EmpresaSegmento::updateOrCreate(
            ['empresa_id' => $u->empresa_id, 'segmento' => 'projeto_desenvolvimento'],
            ['modo' => $modo],
        );
    }

    public function test_adiciona_componentes_e_consumivel_sem_quantidade(): void
    {
        $u = $this->usuario();
        $placa = $this->item($u, 'montagem', 'Placa montada');
        $resistor = $this->item($u, 'comprado', 'Resistor 10k');
        $cola = $this->item($u, 'consumivel', 'Cola instantânea');

        $this->linha($placa, $resistor, '4,5')->assertSessionHasNoErrors();
        $this->linha($placa, $cola, null)->assertSessionHasNoErrors();

        $this->assertEquals(4.5, EstruturaLinha::where('item_filho_id', $resistor->id)->first()->quantidade);
        $this->assertNull(EstruturaLinha::where('item_filho_id', $cola->id)->first()->quantidade);
        $this->get("/itens/{$placa->id}/revisoes/A")->assertOk()->assertSee('Resistor 10k')->assertSee('conforme necessário');
    }

    public function test_quantidade_obrigatoria_exceto_consumivel(): void
    {
        $u = $this->usuario();
        $placa = $this->item($u, 'montagem', 'Placa');
        $parafuso = $this->item($u, 'comprado', 'Parafuso');

        $this->linha($placa, $parafuso, null)->assertSessionHasErrors('estrutura');
        $this->linha($placa, $parafuso, '0')->assertSessionHasErrors('estrutura');
        $this->linha($placa, $parafuso, 'abc')->assertSessionHasErrors('estrutura');
        $this->assertSame(0, EstruturaLinha::count());
    }

    public function test_bloqueia_duplicado_proprio_item_e_peca_como_pai(): void
    {
        $u = $this->usuario();
        $placa = $this->item($u, 'montagem', 'Placa');
        $peca = $this->item($u, 'peca_fabricada', 'Suporte');

        $this->linha($placa, $placa)->assertSessionHasErrors('estrutura');
        $this->linha($placa, $peca)->assertSessionHasNoErrors();
        $this->linha($placa, $peca)->assertSessionHasErrors('estrutura');
        $this->linha($peca, $placa)->assertSessionHasErrors('estrutura');
        $this->assertSame(1, EstruturaLinha::count());
    }

    public function test_bloqueia_referencia_circular(): void
    {
        $u = $this->usuario();
        $a = $this->item($u, 'montagem', 'Conjunto A');
        $b = $this->item($u, 'montagem', 'Conjunto B');
        $c = $this->item($u, 'montagem', 'Conjunto C');

        $this->linha($a, $b)->assertSessionHasNoErrors();
        $this->linha($b, $c)->assertSessionHasNoErrors();
        $this->linha($c, $a)->assertSessionHasErrors('estrutura');
    }

    public function test_liberacao_exige_estrutura_e_filhos_liberados_e_fixa_revisao(): void
    {
        $u = $this->usuario();
        $conjunto = $this->item($u, 'montagem', 'Conjunto');
        $peca = $this->item($u, 'peca_fabricada', 'Suporte');
        $this->desligar($u, 'obrigatorio');

        $this->liberar($conjunto);
        $this->assertSame('rascunho', $conjunto->revisoes()->first()->status, 'estrutura vazia');

        $this->linha($conjunto, $peca)->assertSessionHasNoErrors();
        $this->liberar($conjunto);
        $this->assertSame('rascunho', $conjunto->revisoes()->first()->status, 'filho sem revisao liberada');

        $this->desligar($u);
        $this->liberar($peca);
        $this->liberar($conjunto);
        $revisao = $conjunto->revisoes()->first();
        $this->assertSame('liberada', $revisao->status);
        $this->assertSame('A', EstruturaLinha::first()->revisao_filha);
        $this->assertTrue($revisao->integridadeOk());
    }

    public function test_estrutura_liberada_e_imutavel_e_entra_no_hash(): void
    {
        $u = $this->usuario();
        $this->desligar($u);
        $conjunto = $this->item($u, 'montagem', 'Conjunto');
        $peca = $this->item($u, 'peca_fabricada', 'Suporte');
        $outra = $this->item($u, 'peca_fabricada', 'Tampa');
        $this->liberar($peca);
        $this->liberar($outra);
        $this->linha($conjunto, $peca, '2');
        $this->liberar($conjunto);
        $revisao = $conjunto->revisoes()->first();

        $this->linha($conjunto, $outra)->assertSessionHasErrors('estrutura');
        $linha = EstruturaLinha::first();
        $this->delete("/itens/{$conjunto->id}/revisoes/A/estrutura/{$linha->id}")->assertSessionHasErrors('estrutura');

        $this->expectException(LogicException::class);
        try {
            $linha->quantidade = 9;
            $linha->save();
        } finally {
            $this->assertTrue($revisao->fresh()->integridadeOk());
        }
    }

    public function test_arvore_e_lista_consolidada_somam_niveis(): void
    {
        $u = $this->usuario();
        $produto = $this->item($u, 'montagem', 'Produto');
        $placa = $this->item($u, 'montagem', 'Placa');
        $resistor = $this->item($u, 'comprado', 'Resistor');
        $cola = $this->item($u, 'consumivel', 'Cola');
        $parafuso = $this->item($u, 'comprado', 'Parafuso');

        $this->linha($placa, $resistor, '10');
        $this->linha($placa, $cola, null);
        $this->linha($produto, $placa, '2');
        $this->linha($produto, $parafuso, '4');
        $this->linha($produto, $resistor, '1');

        $this->get("/itens/{$produto->id}/revisoes/A?vista=arvore")->assertOk()->assertSee('arvore-bom', false)->assertSee('Placa')->assertSee('Cola');
        $resposta = $this->get("/itens/{$produto->id}/revisoes/A?vista=consolidada")->assertOk();
        $resposta->assertSeeInOrder(['Resistor', '21', 'Parafuso', '4']);
        $resposta->assertSee('conforme necessário');
    }

    public function test_onde_usado_lista_as_montagens(): void
    {
        $u = $this->usuario();
        $placa = $this->item($u, 'montagem', 'Placa principal');
        $resistor = $this->item($u, 'comprado', 'Resistor');
        $this->linha($placa, $resistor, '3');

        $this->get("/itens/{$resistor->id}")->assertOk()->assertSee('Placa principal');
        $this->get("/itens/{$placa->id}")->assertOk()->assertSee('não está em nenhuma estrutura');
    }

    public function test_isolamento_entre_empresas(): void
    {
        $u1 = $this->usuario();
        $placa = $this->item($u1, 'montagem', 'Placa');
        $u2 = $this->usuario(Empresa::create(['nome' => 'Outra']));
        $alheio = $this->item($u2, 'comprado', 'Item alheio');

        $this->actingAs($u1)->post("/itens/{$placa->id}/revisoes/A/estrutura", ['item_filho' => $alheio->id, 'quantidade' => '1'])->assertNotFound();
        $this->actingAs($u2)->get("/itens/{$placa->id}/revisoes/A")->assertNotFound();
    }

    public function test_leitor_nao_edita_estrutura(): void
    {
        $admin = $this->usuario();
        $placa = $this->item($admin, 'montagem', 'Placa');
        $peca = $this->item($admin, 'peca_fabricada', 'Suporte');
        $leitor = User::factory()->comDoisFatores()->create(['empresa_id' => $admin->empresa_id, 'cargo_id' => $admin->empresa->cargo('Leitor')->id]);

        $this->actingAs($leitor)->post("/itens/{$placa->id}/revisoes/A/estrutura", ['item_filho' => $peca->id, 'quantidade' => '1'])->assertForbidden();
    }
}
