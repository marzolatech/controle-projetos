<?php

namespace App\Support;

/**
 * Endereco de css/js com a versao do arquivo no CAMINHO (/v1a2b3c4d/css/app.css) e nao na query (?v=).
 * Caches de borda e de hospedagem compartilhada costumam ignorar a query e continuar entregando um
 * arquivo antigo depois do deploy; com a versao no caminho, cada mudanca vira um endereco novo.
 * O servidor web remove o prefixo (public/.htaccess) e, onde nao ha .htaccess, a rota assets.versionado faz o mesmo.
 */
class Assets
{
    public static function url(string $caminho): string
    {
        $arquivo = public_path($caminho);
        $versao = is_file($arquivo) ? substr(md5_file($arquivo), 0, 8) : '00000000';

        return asset('v'.$versao.'/'.ltrim($caminho, '/'));
    }
}
