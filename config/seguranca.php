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

    /*
     * E-mail de convite e de recuperacao de acesso. Desligado, o convite mostra o link uma vez
     * na tela (como antes) e a recuperacao por e-mail nao e oferecida. Ligue so depois de
     * configurar MAIL_* no .env do servidor.
     */
    'email_ativo' => (bool) env('EMAIL_ATIVO', false),

    // Dispositivos confiaveis por usuario; ao passar disso, o mais antigo sai.
    'dispositivos_por_usuario' => 5,
];
