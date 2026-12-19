<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Item;
use App\Models\ItemRevisao;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fluxo da revisao: rascunho -> em revisao -> liberada -> obsoleta (docs/06).
 * Regras que dependem de norma seguem o modo do segmento da empresa (obrigatorio, aviso, desligado).
 */
class RevisaoService
{
    public static function criarPrimeira(Item $item, User $por): ItemRevisao
    {
        $revisao = new ItemRevisao(['descricao_mudanca' => 'Primeira revisão']);
        $revisao->empresa_id = $item->empresa_id;
        $revisao->item_id = $item->id;
        $revisao->revisao = 'A';
        $revisao->status = 'rascunho';
        $revisao->dados_tecnicos = [];
        $revisao->criado_por = $por->id;
        $revisao->ultimo_editor_id = $por->id;
        $revisao->save();

        Auditoria::registrar('revisao_criada', $revisao, ['item' => $item->codigo, 'revisao' => 'A'], $item->empresa_id, $por->id);

        return $revisao;
    }

    public static function novaRevisao(Item $item, User $por, string $descricaoMudanca): ItemRevisao
    {
        return DB::transaction(function () use ($item, $por, $descricaoMudanca) {
            if ($item->revisaoEmAberto()) {
                self::falhar('Já existe uma revisão em aberto para este item. Conclua ou apague o rascunho antes.');
            }

            $ultima = $item->revisoes()->orderByDesc('id')->first();
            if (! $ultima) {
                self::falhar('O item não tem revisões.');
            }

            $letra = self::proximaLetra($ultima->revisao);
            if ($letra === null) {
                self::falhar('Limite de revisões (A a Z) atingido para este item.');
            }

            $revisao = new ItemRevisao(['descricao_mudanca' => $descricaoMudanca]);
            $revisao->empresa_id = $item->empresa_id;
            $revisao->item_id = $item->id;
            $revisao->revisao = $letra;
            $revisao->status = 'rascunho';
            $revisao->dados_tecnicos = $ultima->dados_tecnicos ?? [];
            $revisao->criado_por = $por->id;
            $revisao->ultimo_editor_id = $por->id;
            $revisao->save();

            Auditoria::registrar('revisao_criada', $revisao, ['item' => $item->codigo, 'revisao' => $letra, 'a_partir_de' => $ultima->revisao], $item->empresa_id, $por->id);

            return $revisao;
        });
    }

    /** @param  array<string, mixed>  $dadosTecnicos */
    public static function atualizarDados(ItemRevisao $revisao, User $por, array $dadosTecnicos, ?string $descricaoMudanca): ItemRevisao
    {
        if (! $revisao->editavel()) {
            self::falhar('Só rascunhos podem ser editados. Revisões em análise voltam para rascunho por quem libera.');
        }

        $revisao->dados_tecnicos = array_filter($dadosTecnicos, fn ($v) => $v !== null && $v !== '');
        $revisao->descricao_mudanca = $descricaoMudanca;
        $revisao->ultimo_editor_id = $por->id;
        $revisao->save();

        Auditoria::registrar('revisao_editada', $revisao, ['item' => $revisao->item->codigo, 'revisao' => $revisao->revisao], $revisao->empresa_id, $por->id);

        return $revisao;
    }

    public static function enviarParaRevisao(ItemRevisao $revisao, User $por): void
    {
        if ($revisao->status !== 'rascunho') {
            self::falhar('Só um rascunho pode ser enviado para revisão.');
        }

        $revisao->forceFill(['status' => 'em_revisao', 'enviado_por' => $por->id, 'enviado_em' => now()])->save();
        Auditoria::registrar('revisao_enviada', $revisao, ['item' => $revisao->item->codigo, 'revisao' => $revisao->revisao], $revisao->empresa_id, $por->id);
    }

    public static function devolver(ItemRevisao $revisao, User $por, string $parecer): void
    {
        if ($revisao->status !== 'em_revisao') {
            self::falhar('Só uma revisão em análise pode ser devolvida.');
        }

        $revisao->forceFill(['status' => 'rascunho', 'enviado_por' => null, 'enviado_em' => null])->save();
        Auditoria::registrar('revisao_devolvida', $revisao, ['item' => $revisao->item->codigo, 'revisao' => $revisao->revisao, 'parecer' => $parecer], $revisao->empresa_id, $por->id);
    }

    /**
     * @param  list<string>  $marcados  ids do checklist marcados pelo usuario
     * @return list<string> avisos (controles em modo "aviso" que nao foram cumpridos)
     *
     * @throws ValidationException
     */
    public static function liberar(ItemRevisao $revisao, User $por, array $marcados): array
    {
        return DB::transaction(function () use ($revisao, $por, $marcados) {
            $revisao = ItemRevisao::whereKey($revisao->id)->lockForUpdate()->firstOrFail();

            if (! in_array($revisao->status, ['rascunho', 'em_revisao'], true)) {
                self::falhar('Esta revisão não está em condições de ser liberada.');
            }

            $empresa = Empresa::findOrFail($revisao->empresa_id);
            $bloqueios = [];
            $avisos = [];
            $registrar = function (string $segmento, string $mensagem) use ($empresa, &$bloqueios, &$avisos) {
                match ($empresa->modoDoSegmento($segmento)) {
                    'obrigatorio' => $bloqueios[] = $mensagem,
                    'aviso' => $avisos[] = $mensagem,
                    default => null,
                };
            };

            // Lista de verificacao (base do tipo + perfis), cada item no modo do seu segmento.
            $checklist = [];
            foreach ($revisao->checklist() as $id => $dados) {
                $feito = in_array($id, $marcados, true);
                $checklist[$id] = $feito;
                if (! $feito) {
                    $registrar($dados['segmento'], 'Lista de verificação: '.$dados['rotulo']);
                }
            }

            // Estrutura: montagem precisa de componentes liberados (seguem o modo de projeto e desenvolvimento).
            foreach (EstruturaService::problemasParaLiberar($revisao) as $problema) {
                $registrar('projeto_desenvolvimento', $problema);
            }

            // Controle de mudancas: a partir da revisao B, descrever o que mudou.
            if ($revisao->revisao !== 'A' && trim((string) $revisao->descricao_mudanca) === '') {
                $registrar('controle_mudancas', 'Descreva a mudança desta revisão.');
            }

            // Separacao de funcoes: quem editou nao libera (so faz sentido com mais de um usuario ativo).
            $editores = array_filter([$revisao->criado_por, $revisao->ultimo_editor_id]);
            $semSeparacao = in_array($por->id, $editores, true);
            $outrosAtivos = User::where('empresa_id', $revisao->empresa_id)->where('ativo', true)->where('id', '!=', $por->id)->exists();
            if ($semSeparacao && $outrosAtivos) {
                $registrar('separacao_funcoes', 'Separação de funções: quem editou a revisão não deveria liberá-la.');
            }

            if ($bloqueios) {
                throw ValidationException::withMessages(['liberacao' => $bloqueios]);
            }

            // Libera: a anterior vigente fica obsoleta.
            $anterior = ItemRevisao::where('item_id', $revisao->item_id)->where('status', 'liberada')->first();
            $anterior?->forceFill(['status' => 'obsoleta', 'obsoletada_em' => now()])->save();

            $segmentos = [];
            foreach (array_keys(config('segmentos.segmentos')) as $id) {
                $segmentos[$id] = $empresa->modoDoSegmento($id);
            }

            EstruturaService::fixarRevisoes($revisao);

            $revisao->liberado_por = $por->id;
            $revisao->liberado_em = now();
            $revisao->status = 'liberada';
            $revisao->hash_conteudo = $revisao->calcularHash();
            $revisao->controles_vigentes = [
                'segmentos' => $segmentos,
                'checklist' => $checklist,
                'avisos' => $avisos,
                'sem_separacao_de_funcoes' => $semSeparacao,
            ];
            $revisao->save();

            Auditoria::registrar('revisao_liberada', $revisao, [
                'item' => $revisao->item->codigo,
                'revisao' => $revisao->revisao,
                'hash' => $revisao->hash_conteudo,
                'avisos' => $avisos,
                'sem_separacao_de_funcoes' => $semSeparacao,
                'substituiu' => $anterior?->revisao,
            ], $revisao->empresa_id, $por->id);

            return $avisos;
        });
    }

    public static function obsoletar(ItemRevisao $revisao, User $por, string $motivo): void
    {
        if ($revisao->status !== 'liberada') {
            self::falhar('Só uma revisão liberada pode ser marcada como obsoleta.');
        }

        $revisao->forceFill(['status' => 'obsoleta', 'obsoletada_em' => now()])->save();
        Auditoria::registrar('revisao_obsoletada', $revisao, ['item' => $revisao->item->codigo, 'revisao' => $revisao->revisao, 'motivo' => $motivo], $revisao->empresa_id, $por->id);
    }

    public static function apagarRascunho(ItemRevisao $revisao, User $por): void
    {
        if ($revisao->status !== 'rascunho') {
            self::falhar('Só rascunhos podem ser apagados.');
        }
        if ($revisao->item->revisoes()->count() === 1) {
            self::falhar('A primeira revisão não pode ser apagada.');
        }

        Auditoria::registrar('revisao_rascunho_apagado', $revisao, ['item' => $revisao->item->codigo, 'revisao' => $revisao->revisao], $revisao->empresa_id, $por->id);
        $revisao->delete();
    }

    private static function proximaLetra(string $atual): ?string
    {
        if (strlen($atual) !== 1 || $atual === 'Z') {
            return null;
        }

        return chr(ord($atual) + 1);
    }

    private static function falhar(string $mensagem): never
    {
        throw ValidationException::withMessages(['revisao' => $mensagem]);
    }
}
