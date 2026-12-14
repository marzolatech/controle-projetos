<?php

/*
 * Perfis de requisitos: habilitacoes escolhidas no cadastro do item (docs/05, 3.11).
 * Cada perfil acrescenta itens a lista de verificacao da liberacao. Itens com
 * 'segmento' seguem o modo desse segmento; os demais seguem 'projeto_desenvolvimento'.
 */

return [
    'mecanico' => [
        'nome' => 'Mecânico',
        'checklist' => [
            'acabamento' => 'Acabamento e tratamento definidos',
        ],
    ],
    'eletronico' => [
        'nome' => 'Eletrônico (placa)',
        'checklist' => [
            'esquematico' => ['rotulo' => 'Esquemático revisado', 'segmento' => 'eletronica_ipc'],
            'layout' => ['rotulo' => 'Layout e Gerber conferidos', 'segmento' => 'eletronica_ipc'],
            'bom_eletronica' => ['rotulo' => 'Lista de componentes (BOM) conferida', 'segmento' => 'eletronica_ipc'],
            'teste_placa' => ['rotulo' => 'Procedimento de teste definido', 'segmento' => 'eletronica_ipc'],
        ],
    ],
    'firmware' => [
        'nome' => 'Firmware',
        'checklist' => [
            'versao_firmware' => 'Versão de firmware compatível registrada',
            'gravacao' => 'Procedimento de gravação definido',
        ],
    ],
    'regulado' => [
        'nome' => 'Produto regulado',
        'checklist' => [
            'risco' => 'Análise de risco aplicada',
            'rastreabilidade' => 'Rastreabilidade de lote definida',
        ],
    ],
];
