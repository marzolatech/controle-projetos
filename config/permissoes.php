<?php

/*
 * Catalogo de permissoes (area + acao) e cargos prontos. As permissoes sao fixas no
 * codigo; o que cada empresa edita e o conjunto de permissoes de cada cargo
 * (docs/05-modelo-de-dados-engenharia.md, secao 2). Negar por padrao.
 */

return [

    'areas' => [
        'projetos' => ['rotulo' => 'Projetos', 'acoes' => [
            'ver' => 'Ver', 'criar' => 'Criar', 'editar' => 'Editar', 'aprovar_fase' => 'Aprovar fases', 'exportar' => 'Exportar',
        ]],
        'itens' => ['rotulo' => 'Itens e revisões', 'acoes' => [
            'ver' => 'Ver', 'criar' => 'Criar', 'editar' => 'Editar rascunhos', 'enviar_revisao' => 'Enviar para revisão',
            'liberar' => 'Liberar revisões', 'obsoletar' => 'Obsoletar', 'exportar' => 'Exportar',
        ]],
        'estruturas' => ['rotulo' => 'Estruturas (BOM)', 'acoes' => [
            'ver' => 'Ver', 'editar' => 'Editar', 'exportar' => 'Exportar',
        ]],
        'roteiros' => ['rotulo' => 'Roteiros de fabricação', 'acoes' => [
            'ver' => 'Ver', 'editar' => 'Editar', 'exportar' => 'Exportar',
        ]],
        'ferramentas' => ['rotulo' => 'Ferramentas', 'acoes' => [
            'ver' => 'Ver', 'criar' => 'Criar', 'editar' => 'Editar', 'obsoletar' => 'Baixar', 'exportar' => 'Exportar',
        ]],
        'maquinas' => ['rotulo' => 'Máquinas e processos', 'acoes' => [
            'ver' => 'Ver', 'criar' => 'Criar', 'editar' => 'Editar', 'obsoletar' => 'Baixar', 'exportar' => 'Exportar',
        ]],
        'arquivos' => ['rotulo' => 'Arquivos', 'acoes' => [
            'ver' => 'Ver', 'enviar' => 'Enviar', 'baixar' => 'Baixar', 'obsoletar' => 'Obsoletar',
        ]],
        'links_externos' => ['rotulo' => 'Links externos (fornecedor, auditor)', 'acoes' => [
            'ver' => 'Ver', 'criar' => 'Criar', 'revogar' => 'Revogar',
        ]],
        'mudancas' => ['rotulo' => 'Pedidos de mudança', 'acoes' => [
            'ver' => 'Ver', 'criar' => 'Criar', 'aprovar' => 'Aprovar',
        ]],
        'auditoria' => ['rotulo' => 'Relatórios e auditoria', 'acoes' => [
            'ver' => 'Ver', 'exportar' => 'Exportar',
        ]],
        'usuarios' => ['rotulo' => 'Usuários e cargos', 'acoes' => [
            'ver' => 'Ver', 'convidar' => 'Convidar', 'gerenciar' => 'Gerenciar cargos e permissões',
        ]],
        'configuracoes' => ['rotulo' => 'Configurações e segmentos normativos', 'acoes' => [
            'ver' => 'Ver', 'alterar' => 'Alterar',
        ]],
    ],

    // Cargos criados em toda empresa nova. "*" = todas as permissoes (inclusive as futuras).
    'cargos' => [
        'Administrador da empresa' => [
            'administrador' => true,
            'descricao' => 'Acesso total. Toda empresa precisa de ao menos um.',
            'permissoes' => '*',
        ],
        'Engenharia' => [
            'descricao' => 'Projeta: cria e edita itens, estruturas, roteiros e arquivos; envia para revisão.',
            'permissoes' => [
                'projetos.ver', 'projetos.criar', 'projetos.editar',
                'itens.ver', 'itens.criar', 'itens.editar', 'itens.enviar_revisao',
                'estruturas.ver', 'estruturas.editar', 'roteiros.ver', 'roteiros.editar',
                'ferramentas.ver', 'maquinas.ver',
                'arquivos.ver', 'arquivos.enviar', 'arquivos.baixar',
                'mudancas.ver', 'mudancas.criar', 'links_externos.ver',
            ],
        ],
        'Aprovador' => [
            'descricao' => 'Analisa e libera revisões, aprova fases e mudanças, cria links externos.',
            'permissoes' => [
                'projetos.ver', 'projetos.criar', 'projetos.editar', 'projetos.aprovar_fase', 'projetos.exportar',
                'itens.ver', 'itens.criar', 'itens.editar', 'itens.enviar_revisao', 'itens.liberar', 'itens.obsoletar', 'itens.exportar',
                'estruturas.ver', 'estruturas.editar', 'estruturas.exportar', 'roteiros.ver', 'roteiros.editar', 'roteiros.exportar',
                'ferramentas.ver', 'maquinas.ver',
                'arquivos.ver', 'arquivos.enviar', 'arquivos.baixar', 'arquivos.obsoletar',
                'links_externos.ver', 'links_externos.criar', 'links_externos.revogar',
                'mudancas.ver', 'mudancas.criar', 'mudancas.aprovar',
                'auditoria.ver',
            ],
        ],
        'Qualidade' => [
            'descricao' => 'Cuida de ferramentas, máquinas, calibração, manutenção, auditoria e não conformidades.',
            'permissoes' => [
                'projetos.ver', 'itens.ver', 'estruturas.ver', 'roteiros.ver',
                'ferramentas.ver', 'ferramentas.criar', 'ferramentas.editar', 'ferramentas.obsoletar', 'ferramentas.exportar',
                'maquinas.ver', 'maquinas.criar', 'maquinas.editar', 'maquinas.obsoletar', 'maquinas.exportar',
                'arquivos.ver', 'arquivos.enviar', 'arquivos.baixar',
                'mudancas.ver', 'mudancas.criar', 'auditoria.ver', 'auditoria.exportar',
            ],
        ],
        'Fabricação e processo' => [
            'descricao' => 'Revisa roteiros e recursos de fabricação; baixa arquivos de produção.',
            'permissoes' => [
                'projetos.ver', 'itens.ver', 'estruturas.ver', 'roteiros.ver', 'roteiros.editar',
                'ferramentas.ver', 'maquinas.ver', 'maquinas.editar',
                'arquivos.ver', 'arquivos.baixar', 'mudancas.ver',
            ],
        ],
        'Leitor' => [
            'descricao' => 'Consulta e baixa arquivos; não altera nada.',
            'permissoes' => [
                'projetos.ver', 'itens.ver', 'estruturas.ver', 'roteiros.ver',
                'ferramentas.ver', 'maquinas.ver', 'arquivos.ver', 'arquivos.baixar', 'mudancas.ver',
            ],
        ],
    ],
];
