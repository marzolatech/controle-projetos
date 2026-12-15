<?php

return [

    // Rotulo do ambiente mostrado no topo (Homologacao, Producao).
    'ambiente' => env('APP_AMBIENTE', 'Homologação'),

    /*
     * Dispositivo confiavel: depois de um 2FA valido, o usuario pode marcar "confiar neste
     * dispositivo" e nao sera desafiado de novo neste navegador por este numero de dias.
     * 0 desliga o recurso. Senha continua obrigatoria; acoes sensiveis seguem pedindo senha.
     */
    'dispositivo_confiavel_dias' => (int) env('DISPOSITIVO_CONFIAVEL_DIAS', 30),

    // Dispositivos confiaveis por usuario; ao passar disso, o mais antigo sai.
    'dispositivos_por_usuario' => 5,
];
