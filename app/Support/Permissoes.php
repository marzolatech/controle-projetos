<?php

namespace App\Support;

class Permissoes
{
    /** @return array<string, string> codigo => rotulo completo */
    public static function todas(): array
    {
        $lista = [];
        foreach (config('permissoes.areas') as $area => $dados) {
            foreach ($dados['acoes'] as $acao => $rotulo) {
                $lista["{$area}.{$acao}"] = $rotulo;
            }
        }

        return $lista;
    }

    /** @return list<string> */
    public static function codigos(): array
    {
        return array_keys(self::todas());
    }

    public static function existe(string $codigo): bool
    {
        return array_key_exists($codigo, self::todas());
    }

    /** @return array<string, array{rotulo: string, acoes: array<string, string>}> */
    public static function areas(): array
    {
        return config('permissoes.areas');
    }

    /**
     * Mantem so codigos que existem no catalogo, sem repeticao.
     *
     * @param  array<int, mixed>  $codigos
     * @return list<string>
     */
    public static function filtrar(array $codigos): array
    {
        return array_values(array_unique(array_filter($codigos, fn ($c) => is_string($c) && self::existe($c))));
    }
}
