<?php

namespace Tests\Feature;

use App\Support\Assets;
use Tests\TestCase;

class AssetsVersionadosTest extends TestCase
{
    public function test_a_versao_vai_no_caminho_e_nao_na_query(): void
    {
        $url = Assets::url('css/app.css');

        $this->assertMatchesRegularExpression('#/v[0-9a-f]{8}/css/app\.css$#', $url);
        $this->assertStringNotContainsString('?', $url);
    }

    public function test_o_endereco_versionado_entrega_o_arquivo(): void
    {
        $caminho = parse_url(Assets::url('css/app.css'), PHP_URL_PATH);

        $this->get($caminho)->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
    }

    public function test_caminhos_fora_de_css_e_js_nao_sao_entregues(): void
    {
        $this->get('/vabcdef12/.htaccess')->assertNotFound();
        $this->get('/vabcdef12/css/../../.env')->assertNotFound();
    }
}
