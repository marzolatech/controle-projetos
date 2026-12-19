<?php

return [

    'prefixos' => ['projeto' => 'PRJ', 'item' => 'IT'],

    'fases' => [
        0 => 'Requisitos',
        1 => 'Planejamento',
        2 => 'Conceito',
        3 => 'Projeto detalhado',
        4 => 'Verificação e protótipo',
        5 => 'Validação',
        6 => 'Industrialização',
        7 => 'Produção e melhoria',
    ],

    // Colunas do quadro de tarefas.
    'tarefa_status' => [
        'a_fazer' => 'A fazer',
        'em_andamento' => 'Em andamento',
        'concluida' => 'Concluída',
    ],

    // Criterio para concluir cada fase (referencia: docs/06-fluxo-de-desenvolvimento.md).
    'criterios' => [
        0 => 'Requisitos completos, sem conflito e verificáveis.',
        1 => 'Plano aprovado: etapas, responsáveis, prazos e riscos.',
        2 => 'Conceito aprovado, com riscos aceitos ou tratados.',
        3 => 'Análise crítica do projeto realizada e registrada (ISO 9001, 8.3.4).',
        4 => 'Todos os requisitos verificados ou desvios aprovados.',
        5 => 'Validação aprovada no uso real.',
        6 => 'Revisões liberadas por um Aprovador, com estrutura, roteiro e arquivos completos.',
        7 => 'Produção em andamento. Mudanças só por nova revisão.',
    ],

    'tipos_item' => [
        'peca_fabricada' => 'Peça fabricada',
        'montagem' => 'Montagem',
        'comprado' => 'Item comprado',
        'materia_prima' => 'Matéria-prima',
        'consumivel' => 'Consumível genérico',
    ],

    'unidades' => ['un' => 'un', 'kg' => 'kg', 'g' => 'g', 'm' => 'm', 'mm' => 'mm', 'l' => 'l', 'ml' => 'ml', 'm2' => 'm²', 'par' => 'par', 'jogo' => 'jogo'],

    'controles' => ['nenhum' => 'Nenhum', 'lote' => 'Por lote', 'serie' => 'Por número de série'],

    'status_revisao' => [
        'rascunho' => 'Rascunho',
        'em_revisao' => 'Em revisão',
        'liberada' => 'Liberada',
        'obsoleta' => 'Obsoleta',
    ],

    // Lista de verificacao para liberar, por tipo de item (marcada manualmente por enquanto).
    'checklist_por_tipo' => [
        'peca_fabricada' => [
            'desenho' => 'Desenho técnico anexado e conferido',
            'material' => 'Material especificado',
            'tolerancias' => 'Tolerâncias gerais definidas',
            'roteiro' => 'Roteiro de fabricação definido',
        ],
        'montagem' => [
            'estrutura' => 'Estrutura (lista de materiais) completa',
            'instrucao_montagem' => 'Instrução de montagem definida',
            'inspecao' => 'Plano de inspeção definido',
        ],
        'comprado' => [
            'fabricante' => 'Fabricante e código do fabricante informados',
            'aceitacao' => 'Critério de aceitação definido',
        ],
        'materia_prima' => [
            'especificacao' => 'Especificação do material informada',
        ],
        'consumivel' => [
            'especificacao' => 'Descrição do uso informada (ex.: cola instantânea, fita isolante)',
        ],
    ],

    // Dados tecnicos da revisao (campo => rotulo). Entram no hash da liberacao.
    'dados_tecnicos' => [
        'material' => 'Material',
        'massa' => 'Massa',
        'dimensoes' => 'Dimensões',
        'norma_especificacao' => 'Norma ou especificação',
        'tratamento' => 'Tratamento',
        'acabamento' => 'Acabamento',
        'notas' => 'Notas',
    ],
];
