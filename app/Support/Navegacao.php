<?php

namespace App\Support;

use App\Models\User;

/**
 * Menu do sistema: abas no topo (secoes) e, para a secao atual, o trilho de icones a esquerda.
 * Em tela estreita tudo vira a gaveta do menu hamburguer. Cada item respeita as permissoes.
 */
class Navegacao
{
    /** @return list<array<string, mixed>> */
    private static function definicao(): array
    {
        return [
            ['chave' => 'visao', 'rotulo' => 'Visão Geral', 'icone' => 'painel', 'rota' => 'painel', 'ativa' => ['painel'], 'permissao' => null, 'filhos' => [
                ['rotulo' => 'Painel', 'icone' => 'painel', 'rota' => 'painel', 'ativa' => ['painel']],
            ]],
            ['chave' => 'projetos', 'rotulo' => 'Projetos', 'icone' => 'projetos', 'rota' => 'projetos.index', 'ativa' => ['projetos.*'], 'permissao' => 'projetos.ver', 'filhos' => [
                ['rotulo' => 'Lista de projetos', 'icone' => 'projetos', 'rota' => 'projetos.index', 'ativa' => ['projetos.index', 'projetos.create', 'projetos.visoes.*']],
                ['rotulo' => 'Calendário', 'icone' => 'calendario', 'rota' => 'projetos.calendario', 'ativa' => ['projetos.calendario']],
                ['rotulo' => 'Indicadores', 'icone' => 'grafico', 'rota' => 'projetos.indicadores', 'ativa' => ['projetos.indicadores']],
            ]],
            ['chave' => 'itens', 'rotulo' => 'Itens e revisões', 'icone' => 'itens', 'rota' => 'itens.index', 'ativa' => ['itens.*'], 'permissao' => 'itens.ver', 'filhos' => [
                ['rotulo' => 'Lista de itens', 'icone' => 'itens', 'rota' => 'itens.index', 'ativa' => ['itens.*']],
            ]],
            ['chave' => 'equipe', 'rotulo' => 'Equipe', 'icone' => 'equipe', 'rota' => 'equipe.index', 'ativa' => ['equipe.*'], 'permissao' => 'usuarios.ver', 'filhos' => [
                ['rotulo' => 'Usuários', 'icone' => 'equipe', 'rota' => 'equipe.index', 'ativa' => ['equipe.index', 'equipe.usuarios.*', 'equipe.convites.*']],
                ['rotulo' => 'Cargos e permissões', 'icone' => 'escudo', 'rota' => 'equipe.cargos.index', 'ativa' => ['equipe.cargos.*']],
            ]],
            ['chave' => 'empresas', 'rotulo' => 'Empresas', 'icone' => 'empresa', 'rota' => 'admin.empresas.index', 'ativa' => ['admin.*'], 'permissao' => '@admin', 'filhos' => [
                ['rotulo' => 'Empresas e usuários', 'icone' => 'empresa', 'rota' => 'admin.empresas.index', 'ativa' => ['admin.*']],
            ]],
            ['chave' => 'config', 'rotulo' => 'Configurações', 'icone' => 'engrenagem', 'rota' => 'perfil.edit', 'ativa' => ['perfil.*', 'seguranca.*', 'configuracoes.*'], 'permissao' => null, 'filhos' => [
                ['rotulo' => 'Meu perfil', 'icone' => 'usuario', 'rota' => 'perfil.edit', 'ativa' => ['perfil.*']],
                ['rotulo' => 'Segurança (2FA)', 'icone' => 'escudo', 'rota' => 'seguranca.2fa', 'ativa' => ['seguranca.*']],
                ['rotulo' => 'Segmentos normativos', 'icone' => 'norma', 'rota' => 'configuracoes.segmentos.index', 'ativa' => ['configuracoes.segmentos.*'], 'permissao' => 'configuracoes.ver'],
                ['rotulo' => 'Campos do projeto', 'icone' => 'itens', 'rota' => 'configuracoes.campos.index', 'ativa' => ['configuracoes.campos.*'], 'permissao' => 'configuracoes.ver'],
                ['rotulo' => 'Dados da empresa', 'icone' => 'empresa', 'rota' => 'configuracoes.empresa.edit', 'ativa' => ['configuracoes.empresa.*'], 'permissao' => 'configuracoes.ver'],
            ]],
        ];
    }

    private static function permitido(User $usuario, ?string $permissao): bool
    {
        return match (true) {
            $permissao === null => true,
            $permissao === '@admin' => (bool) $usuario->is_admin,
            default => $usuario->can($permissao),
        };
    }

    /** @return array{secoes: list<array<string, mixed>>, atual: ?array<string, mixed>} */
    public static function para(User $usuario): array
    {
        $secoes = [];
        $atual = null;

        foreach (self::definicao() as $secao) {
            if (! self::permitido($usuario, $secao['permissao'])) {
                continue;
            }

            $secao['url'] = route($secao['rota']);
            $secao['ativo'] = request()->routeIs(...$secao['ativa']);
            $secao['filhos'] = collect($secao['filhos'])
                ->filter(fn ($f) => self::permitido($usuario, $f['permissao'] ?? null))
                ->map(fn ($f) => $f + ['url' => route($f['rota']), 'ativo' => request()->routeIs(...$f['ativa'])])
                ->values()
                ->all();

            if ($secao['ativo'] && $atual === null) {
                $atual = $secao;
            }
            $secoes[] = $secao;
        }

        return ['secoes' => $secoes, 'atual' => $atual];
    }
}
