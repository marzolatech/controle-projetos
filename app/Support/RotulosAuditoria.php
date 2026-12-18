<?php

namespace App\Support;

/** Texto amigavel para as acoes da trilha de auditoria (so para exibir). */
class RotulosAuditoria
{
    private const ROTULOS = [
        'login' => 'Entrou no sistema',
        'logout' => 'Saiu do sistema',
        'projeto_criado' => 'Projeto criado',
        'projeto_editado' => 'Projeto editado',
        'portao_decidido' => 'Aprovação de fase do projeto decidida',
        'projeto_item_vinculado' => 'Item vinculado a projeto',
        'projeto_item_desvinculado' => 'Item removido de projeto',
        'item_criado' => 'Item criado',
        'item_editado' => 'Item editado',
        'revisao_criada' => 'Revisão criada',
        'revisao_editada' => 'Revisão editada',
        'revisao_enviada' => 'Revisão enviada para análise',
        'revisao_devolvida' => 'Revisão devolvida',
        'revisao_liberada' => 'Revisão liberada',
        'revisao_obsoletada' => 'Revisão obsoleta',
        'revisao_rascunho_apagado' => 'Rascunho apagado',
        'perfil_atualizado' => 'Perfil atualizado',
        'logo_alterado' => 'Logo da empresa alterado',
        'logo_removido' => 'Logo da empresa removido',
        'dispositivo_confiavel_criado' => 'Dispositivo confiável adicionado',
        'dispositivo_confiavel_revogado' => 'Dispositivo confiável removido',
        'login_dispositivo_confiavel' => 'Entrou por dispositivo confiável',
        '2fa_ativado' => '2FA ativado',
        '2fa_desativado' => '2FA desativado',
    ];

    public static function de(string $acao): string
    {
        return self::ROTULOS[$acao] ?? ucfirst(str_replace('_', ' ', $acao));
    }
}
