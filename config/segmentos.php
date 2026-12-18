<?php

/*
 * Segmentos normativos que a empresa pode ligar, deixar em aviso ou desligar
 * (docs/05, secao 3.11). Nucleo NAO desligavel: isolamento entre empresas, 2FA,
 * trilha de auditoria e imutabilidade de revisao liberada.
 */

return [

    'modos' => [
        'obrigatorio' => 'Obrigatório (bloqueia)',
        'aviso' => 'Aviso (alerta e deixa seguir)',
        'desligado' => 'Desligado',
    ],

    'segmentos' => [
        'projeto_desenvolvimento' => [
            'nome' => 'Projeto e desenvolvimento',
            'referencia' => 'ISO 9001:2015, 8.3',
            'descricao' => 'Fases com aprovação, análise crítica, verificação e validação com evidências.',
            'padrao' => 'aviso',
        ],
        'controle_mudancas' => [
            'nome' => 'Controle de mudanças',
            'referencia' => 'ISO 9001:2015, 8.5.6 e 8.3.6',
            'descricao' => 'Mudança em item liberado só por nova revisão, com análise de impacto e aprovação.',
            'padrao' => 'aviso',
        ],
        'calibracao' => [
            'nome' => 'Calibração de instrumentos e ferramentas',
            'referencia' => 'ISO 9001:2015, 7.1.5',
            'descricao' => 'Recurso com calibração vencida alerta ou bloqueia o uso em roteiros.',
            'padrao' => 'aviso',
        ],
        'manutencao' => [
            'nome' => 'Manutenção de máquinas',
            'referencia' => 'ISO 9001:2015, 7.1.3',
            'descricao' => 'Máquina parada, em manutenção ou baixada alerta ou bloqueia o uso em roteiros.',
            'padrao' => 'aviso',
        ],
        'separacao_funcoes' => [
            'nome' => 'Separação de funções na liberação',
            'referencia' => 'ISO 9001:2015, 7.5 e 8.3.4',
            'descricao' => 'Quem editou uma revisão não a libera. Só faz sentido com mais de um usuário.',
            'padrao' => 'desligado',
        ],
        'eletronica_ipc' => [
            'nome' => 'Requisitos para eletrônica',
            'referencia' => 'IPC-2221, IPC-A-610, J-STD-001',
            'descricao' => 'Exigências de arquivos e inspeção para placas e montagens eletrônicas.',
            'padrao' => 'desligado',
        ],
    ],
];
