<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PainelPerfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function usuario(string $cargo = 'Administrador da empresa', ?Empresa $empresa = null): User
    {
        $empresa ??= Empresa::create(['nome' => 'Indústria Alfa']);

        return User::factory()->comDoisFatores()->create([
            'empresa_id' => $empresa->id,
            'cargo_id' => $empresa->cargo($cargo)->id,
        ]);
    }

    private function como(User $u): static
    {
        return $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function png(string $nome = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->image($nome, 800, 400);
    }

    public function test_painel_tem_topo_menu_lateral_e_botao_sair(): void
    {
        $u = $this->usuario();

        $this->como($u)->get('/painel')->assertOk()
            ->assertSee('id="menu-lateral"', false)
            ->assertSee('id="alternar-menu"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Indústria Alfa')
            ->assertSee(route('perfil.edit'), false)
            ->assertSee(route('configuracoes.segmentos.index'), false);
    }

    public function test_menu_so_mostra_o_que_o_cargo_permite(): void
    {
        $u = $this->usuario('Leitor');

        $this->como($u)->get('/painel')->assertOk()
            ->assertSee(route('projetos.index'), false)
            ->assertDontSee(route('equipe.index'), false)
            ->assertDontSee(route('configuracoes.segmentos.index'), false)
            ->assertDontSee(route('admin.empresas.index'), false);
    }

    public function test_paginas_do_painel_nao_usam_script_nem_estilo_inline(): void
    {
        $html = $this->como($this->usuario())->get('/painel')->getContent();

        $this->assertStringNotContainsString('style="', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)/i', $html);
    }

    public function test_painel_conta_apenas_dados_da_propria_empresa(): void
    {
        $a = $this->usuario();
        $b = $this->usuario();
        $this->como($a)->post('/projetos', ['nome' => 'Projeto A']);
        $this->como($b)->post('/projetos', ['nome' => 'Projeto B']);

        $this->como($a)->get('/painel')->assertSee('Projeto A')->assertDontSee('Projeto B');
    }

    public function test_perfil_salva_dados_pessoais_e_audita_so_os_nomes_dos_campos(): void
    {
        $u = $this->usuario();

        $this->como($u)->post('/perfil', [
            'name' => 'Carlos Marzola',
            'funcao' => 'Engenheiro',
            'setor' => 'P&D',
            'telefone' => '(11) 99999-0000',
            'data_nascimento' => '1985-03-20',
        ])->assertSessionHasNoErrors();

        $u->refresh();
        $this->assertSame('Engenheiro', $u->funcao);
        $this->assertSame('1985-03-20', $u->data_nascimento->format('Y-m-d'));

        $registro = Auditoria::where('acao', 'perfil_atualizado')->latest('id')->firstOrFail();
        $texto = json_encode($registro->dados);
        $this->assertStringContainsString('data_nascimento', $texto);
        $this->assertStringNotContainsString('1985', $texto);
        $this->assertStringNotContainsString('99999', $texto);
    }

    public function test_perfil_valida_telefone_e_data_futura(): void
    {
        $u = $this->usuario();

        $this->como($u)->post('/perfil', ['name' => 'X', 'telefone' => 'abc', 'data_nascimento' => now()->addDay()->format('Y-m-d')])
            ->assertSessionHasErrors(['telefone', 'data_nascimento']);
    }

    public function test_perfil_nao_altera_cargo_empresa_nem_admin(): void
    {
        $u = $this->usuario('Leitor');
        $cargo = $u->cargo_id;
        $empresa = $u->empresa_id;

        $this->como($u)->post('/perfil', ['name' => 'Novo', 'cargo_id' => 1, 'empresa_id' => 999, 'is_admin' => 1, 'email' => 'x@x.com'])->assertSessionHasNoErrors();

        $u->refresh();
        $this->assertSame($cargo, $u->cargo_id);
        $this->assertSame($empresa, $u->empresa_id);
        $this->assertFalse($u->is_admin);
        $this->assertNotSame('x@x.com', $u->email);
    }

    public function test_foto_e_regravada_como_png_e_servida_so_ao_dono(): void
    {
        $u = $this->usuario();

        $this->como($u)->post('/perfil', ['name' => $u->name, 'foto' => $this->png('foto.jpg')])->assertSessionHasNoErrors();
        $u->refresh();

        $this->assertNotNull($u->foto_path);
        $this->assertStringEndsWith('.png', $u->foto_path);
        Storage::disk('local')->assertExists($u->foto_path);
        $this->como($u)->get('/perfil/foto')->assertOk()->assertHeader('Content-Type', 'image/png');

        $outro = $this->usuario();
        $this->como($outro)->get('/perfil/foto')->assertNotFound();
    }

    public function test_foto_rejeita_svg_e_arquivo_disfarcado(): void
    {
        $u = $this->usuario();
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;');

        $this->como($u)->post('/perfil', ['name' => $u->name, 'foto' => $svg])->assertSessionHasErrors('foto');
        $this->como($u)->post('/perfil', ['name' => $u->name, 'foto' => $php])->assertSessionHasErrors('foto');
        $this->assertNull($u->fresh()->foto_path);
    }

    public function test_trocar_e_remover_foto_apaga_o_arquivo_antigo(): void
    {
        $u = $this->usuario();
        $this->como($u)->post('/perfil', ['name' => $u->name, 'foto' => $this->png()]);
        $primeira = $u->fresh()->foto_path;

        $this->como($u)->post('/perfil', ['name' => $u->name, 'foto' => $this->png()]);
        $segunda = $u->fresh()->foto_path;
        $this->assertNotSame($primeira, $segunda);
        Storage::disk('local')->assertMissing($primeira);

        $this->como($u)->post('/perfil', ['name' => $u->name, 'remover_foto' => 1]);
        $this->assertNull($u->fresh()->foto_path);
        Storage::disk('local')->assertMissing($segunda);
    }

    public function test_logo_da_empresa_aparece_no_topo_para_todos_da_empresa(): void
    {
        $admin = $this->usuario();
        $leitor = $this->usuario('Leitor', $admin->empresa);

        $this->como($admin)->post('/configuracoes/empresa', ['logo' => $this->png(), 'senha_atual' => 'password'])->assertSessionHasNoErrors();

        $this->assertNotNull($admin->empresa->fresh()->logo_path);
        $this->como($leitor)->get('/painel')->assertSee(route('empresa.logo'), false);
        $this->como($leitor)->get('/empresa/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_logo_nao_vaza_para_outra_empresa(): void
    {
        $a = $this->usuario();
        $this->como($a)->post('/configuracoes/empresa', ['logo' => $this->png(), 'senha_atual' => 'password']);
        $b = $this->usuario();

        $this->como($b)->get('/empresa/logo')->assertNotFound();
    }

    public function test_so_quem_altera_configuracoes_troca_o_logo(): void
    {
        $leitor = $this->usuario('Leitor');

        $this->como($leitor)->post('/configuracoes/empresa', ['logo' => $this->png(), 'senha_atual' => 'password'])->assertForbidden();
        $this->assertNull($leitor->empresa->fresh()->logo_path);
    }

    public function test_logo_rejeita_svg(): void
    {
        $admin = $this->usuario();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $this->como($admin)->post('/configuracoes/empresa', ['logo' => $svg, 'senha_atual' => 'password'])->assertSessionHasErrors('logo');
    }

    public function test_listas_trazem_janelas_modais_para_criar(): void
    {
        $u = $this->usuario();

        $this->como($u)->get('/projetos')->assertOk()
            ->assertSee('data-modal="novo-projeto"', false)
            ->assertSee('<dialog class="modal" id="novo-projeto"', false);
        $this->como($u)->get('/itens')->assertOk()
            ->assertSee('data-modal="novo-item"', false)
            ->assertSee('<dialog class="modal" id="novo-item"', false);
    }

    public function test_leitor_nao_ve_botao_nem_modal_de_criar(): void
    {
        $u = $this->usuario('Leitor');

        $this->como($u)->get('/projetos')->assertOk()->assertDontSee('novo-projeto');
    }

    public function test_modal_volta_aberto_com_o_erro_de_validacao(): void
    {
        $u = $this->usuario();

        $this->como($u)->from('/projetos')->followingRedirects()
            ->post('/projetos', ['_modal' => 'novo-projeto', 'nome' => ''])
            ->assertSee('data-abrir', false);
    }

    public function test_admin_do_sistema_ve_cartoes_e_modal_de_nova_empresa(): void
    {
        $admin = User::factory()->comDoisFatores()->create(['is_admin' => true, 'empresa_id' => null]);
        Empresa::create(['nome' => 'Alfa']);

        $this->actingAs($admin)->get('/admin/empresas')->assertOk()
            ->assertSee('Convites pendentes')
            ->assertSee('data-modal="nova-empresa"', false)
            ->assertSee('Alfa');
    }

    public function test_layout_tem_abas_busca_gaveta_hamburguer_e_ambiente(): void
    {
        $this->como($this->usuario())->get('/painel')->assertOk()
            ->assertSee('class="barra-abas"', false)
            ->assertSee('id="gaveta"', false)
            ->assertSee('id="alternar-menu"', false)
            ->assertSee('name="q"', false)
            ->assertSee('id="relogio"', false)
            ->assertSee('Ambiente: Homologação');
    }

    public function test_visao_geral_mostra_todas_as_abas_e_dentro_da_secao_so_voltar_e_nome(): void
    {
        $u = $this->usuario();

        $this->como($u)->get('/painel')->assertOk()
            ->assertSee('class="abas"', false)
            ->assertDontSee('class="voltar"', false);

        $this->como($u)->get(route('perfil.edit'))->assertOk()
            ->assertDontSee('class="abas"', false)
            ->assertSee('class="voltar"', false)
            ->assertSee('<strong class="secao-atual" aria-current="page">Configurações</strong>', false);
    }

    public function test_trilho_mostra_as_paginas_da_secao_atual(): void
    {
        $u = $this->usuario();

        $this->como($u)->get('/equipe/cargos')->assertOk()->assertSee('Cargos e permissões');
        $html = $this->como($u)->get('/painel')->getContent();
        $trilho = substr($html, strpos($html, 'id="menu-lateral"'), 900);
        $this->assertStringContainsString('title="Painel"', $trilho);
        $this->assertStringNotContainsString('Cargos e permissões', $trilho);
    }

    public function test_admin_do_sistema_ve_a_aba_empresas_e_nao_as_de_projeto(): void
    {
        $admin = User::factory()->comDoisFatores()->create(['is_admin' => true, 'empresa_id' => null]);

        $html = $this->actingAs($admin)->get('/painel')->assertOk()->getContent();
        $this->assertStringContainsString('Empresas', $html);
        $this->assertStringNotContainsString(route('projetos.index'), $html);
        $this->assertStringNotContainsString(route('itens.index'), $html);
    }

    public function test_cartoes_do_painel_refletem_itens_e_revisoes_da_empresa(): void
    {
        $u = $this->usuario();
        $this->como($u)->post('/itens', ['descricao' => 'Peça', 'tipo' => 'peca_fabricada', 'unidade' => 'un', 'controle' => 'nenhum']);

        $this->como($u)->get('/painel')->assertOk()
            ->assertSee('Revisões em aberto')
            ->assertSee('Pendente')
            ->assertSee('Itens por tipo')
            ->assertSee('Peça fabricada');
    }

    public function test_selo_de_pendencias_so_para_quem_libera(): void
    {
        $dono = $this->usuario();
        $this->como($dono)->post('/itens', ['descricao' => 'Peça', 'tipo' => 'peca_fabricada', 'unidade' => 'un', 'controle' => 'nenhum']);
        $item = Item::firstOrFail();
        $this->como($dono)->post("/itens/{$item->id}/revisoes/A/enviar");

        $this->como($dono)->get('/painel')->assertSee('aguardando liberação');
        $leitor = $this->usuario('Leitor', $dono->empresa);
        $this->como($leitor)->get('/painel')->assertDontSee('class="selo"', false);
    }

    public function test_dados_da_empresa_abrem_sem_senha_e_salvar_exige_a_senha(): void
    {
        $u = $this->usuario();

        $this->actingAs($u)->get('/configuracoes/empresa')->assertOk();

        $this->actingAs($u)->post('/configuracoes/empresa', ['logo' => $this->png()])->assertSessionHasErrors('senha_atual');
        $this->actingAs($u)->post('/configuracoes/empresa', ['logo' => $this->png(), 'senha_atual' => 'errada'])->assertSessionHasErrors('senha_atual');
        $this->assertNull($u->empresa->fresh()->logo_path);

        $this->actingAs($u)->post('/configuracoes/empresa', ['logo' => $this->png(), 'senha_atual' => 'password'])->assertSessionHasNoErrors();
        $this->assertNotNull($u->empresa->fresh()->logo_path);
    }
}
