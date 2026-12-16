<?php

namespace App\Support;

/** Endereco de css/js com a versao do arquivo, para o navegador nunca usar uma copia antiga depois de um deploy. */
class Assets
{
    public static function url(string $caminho): string
    {
        $arquivo = public_path($caminho);
        $versao = is_file($arquivo) ? substr(md5_file($arquivo), 0, 8) : '0';

        return asset($caminho).'?v='.$versao;
    }
}
