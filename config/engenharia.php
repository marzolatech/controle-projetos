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

    'tipos_item' => [
        'peca_fabricada' => 'Peça fabricada',
        'montagem' => 'Montagem',
        'comprado' => 'Item comprado',
        'materia_prima' => 'Matéria-prima',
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
