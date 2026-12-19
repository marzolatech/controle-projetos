<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\EstruturaLinha;
use App\Models\Item;
use App\Models\ItemRevisao;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Estrutura (BOM) multinivel. Linhas so mudam em rascunho; na liberacao a revisao de cada filho fica fixada.
 */
class EstruturaService
{
    private const PROFUNDIDADE_MAXIMA = 20;

    public static function adicionar(ItemRevisao $pai, Item $filho, ?string $quantidade, ?string $balao, ?string $observacao, User $por): EstruturaLinha
    {
        self::exigirEditavel($pai);

        if ($pai->item->tipo !== 'montagem') {
            self::falhar('Só montagens têm estrutura. Mude o tipo do item para Montagem.');
        }
        if ($filho->id === $pai->item_id) {
            self::falhar('Um item não pode conter a si mesmo.');
        }
        if ($pai->linhas()->where('item_filho_id', $filho->id)->exists()) {
            self::falhar('Este item já está na estrutura. Ajuste a quantidade da linha existente.');
        }
        if (self::contem($filho, $pai->item_id)) {
            self::falhar("Referência circular: {$filho->codigo} já contém {$pai->item->codigo} em sua própria estrutura.");
        }

        $qtd = self::normalizarQuantidade($quantidade, $filho->tipo === 'consumivel');
        $ordem = (int) $pai->linhas()->max('ordem') + 1;

        $linha = new EstruturaLinha(['quantidade' => $qtd, 'balao' => $balao ?: null, 'observacao' => $observacao ?: null, 'ordem' => $ordem]);
        $linha->empresa_id = $pai->empresa_id;
        $linha->revisao_id = $pai->id;
        $linha->item_filho_id = $filho->id;
        $linha->save();

        Auditoria::registrar('estrutura_linha_adicionada', $pai, ['item' => $pai->item->codigo, 'revisao' => $pai->revisao, 'filho' => $filho->codigo, 'quantidade' => $qtd], $pai->empresa_id, $por->id);

        return $linha;
    }

    public static function atualizar(EstruturaLinha $linha, ?string $quantidade, ?string $balao, ?string $observacao, User $por): void
    {
        $pai = $linha->revisao;
        self::exigirEditavel($pai);

        $linha->quantidade = self::normalizarQuantidade($quantidade, $linha->filho->tipo === 'consumivel');
        $linha->balao = $balao ?: null;
        $linha->observacao = $observacao ?: null;
        $linha->save();

        Auditoria::registrar('estrutura_linha_editada', $pai, ['item' => $pai->item->codigo, 'revisao' => $pai->revisao, 'filho' => $linha->filho->codigo, 'quantidade' => $linha->quantidade], $pai->empresa_id, $por->id);
    }

    public static function remover(EstruturaLinha $linha, User $por): void
    {
        $pai = $linha->revisao;
        self::exigirEditavel($pai);
        $codigo = $linha->filho->codigo;
        $linha->delete();

        Auditoria::registrar('estrutura_linha_removida', $pai, ['item' => $pai->item->codigo, 'revisao' => $pai->revisao, 'filho' => $codigo], $pai->empresa_id, $por->id);
    }

    /** Revisao que vale hoje para o item: liberada, senao a em aberto, senao a ultima. */
    public static function revisaoCorrente(Item $item): ?ItemRevisao
    {
        $revisoes = $item->revisoes()->get();

        return $revisoes->firstWhere('status', 'liberada')
            ?? $revisoes->first(fn ($r) => in_array($r->status, ['rascunho', 'em_revisao'], true))
            ?? $revisoes->last();
    }

    /** O item contem (em qualquer nivel) o item alvo? Usado contra referencia circular. */
    public static function contem(Item $item, int $alvoId, int $nivel = 0, array $visitados = []): bool
    {
        if ($item->id === $alvoId) {
            return true;
        }
        if ($nivel > self::PROFUNDIDADE_MAXIMA || isset($visitados[$item->id])) {
            return false;
        }
        $visitados[$item->id] = true;

        $revisao = self::revisaoCorrente($item);
        if (! $revisao) {
            return false;
        }
        foreach ($revisao->linhas()->with('filho')->get() as $linha) {
            if (self::contem($linha->filho, $alvoId, $nivel + 1, $visitados)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Arvore explodida: cada no traz item, revisao usada, quantidade por unidade do pai e a quantidade acumulada.
     *
     * @return list<array<string, mixed>>
     */
    public static function arvore(ItemRevisao $raiz, float $multiplicador = 1.0, int $nivel = 1): array
    {
        if ($nivel > self::PROFUNDIDADE_MAXIMA) {
            return [];
        }

        $nos = [];
        foreach ($raiz->linhas()->with('filho')->get() as $linha) {
            $filho = $linha->filho;
            $revisaoFilha = $linha->revisao_filha
                ? $filho->revisoes()->where('revisao', $linha->revisao_filha)->first()
                : self::revisaoCorrente($filho);
            $qtd = $linha->quantidade === null ? null : (float) $linha->quantidade;

            $nos[] = [
                'nivel' => $nivel,
                'linha' => $linha,
                'item' => $filho,
                'revisao' => $revisaoFilha,
                'fixada' => $linha->revisao_filha !== null,
                'quantidade' => $qtd,
                'acumulada' => $qtd === null ? null : $qtd * $multiplicador,
                'filhos' => ($revisaoFilha && $filho->tipo === 'montagem')
                    ? self::arvore($revisaoFilha, ($qtd ?? 1.0) * $multiplicador, $nivel + 1)
                    : [],
            ];
        }

        return $nos;
    }

    /**
     * Lista consolidada: so folhas (nao-montagens) somadas por item. Consumiveis sem quantidade vao a parte.
     *
     * @return array{itens: list<array{item: Item, quantidade: float}>, consumiveis: list<Item>}
     */
    public static function consolidada(ItemRevisao $raiz): array
    {
        $soma = [];
        $consumiveis = [];
        $percorrer = function (array $nos) use (&$percorrer, &$soma, &$consumiveis) {
            foreach ($nos as $no) {
                if ($no['filhos'] !== [] || $no['item']->tipo === 'montagem') {
                    $percorrer($no['filhos']);

                    continue;
                }
                if ($no['acumulada'] === null) {
                    $consumiveis[$no['item']->id] = $no['item'];

                    continue;
                }
                $id = $no['item']->id;
                $soma[$id] = ['item' => $no['item'], 'quantidade' => ($soma[$id]['quantidade'] ?? 0.0) + $no['acumulada']];
            }
        };
        $percorrer(self::arvore($raiz));

        usort($soma, fn ($a, $b) => strcmp($a['item']->codigo, $b['item']->codigo));

        return ['itens' => array_values($soma), 'consumiveis' => array_values($consumiveis)];
    }

    /** Onde o item e usado: linhas de outras revisoes que o contem. */
    public static function ondeUsado(Item $item)
    {
        return EstruturaLinha::where('item_filho_id', $item->id)
            ->with('revisao.item')
            ->get()
            ->sortBy(fn ($l) => $l->revisao->item->codigo.$l->revisao->revisao)
            ->values();
    }

    /**
     * Verificacao de liberacao: avisos/bloqueios (mensagens) e fixacao das revisoes dos filhos.
     *
     * @return list<string> problemas encontrados
     */
    public static function problemasParaLiberar(ItemRevisao $revisao): array
    {
        if ($revisao->item->tipo !== 'montagem') {
            return [];
        }
        $linhas = $revisao->linhas()->with('filho')->get();
        if ($linhas->isEmpty()) {
            return ['Estrutura vazia: adicione os componentes da montagem.'];
        }

        $problemas = [];
        foreach ($linhas as $linha) {
            if (! $linha->filho->revisoes()->where('status', 'liberada')->exists()) {
                $problemas[] = "Componente {$linha->filho->codigo} não tem revisão liberada.";
            }
        }

        return $problemas;
    }

    /** Fixa a revisao liberada de cada filho (sem passar pela guarda de rascunho, pois a liberacao esta em curso). */
    public static function fixarRevisoes(ItemRevisao $revisao): void
    {
        foreach ($revisao->linhas()->get() as $linha) {
            $letra = $linha->filho->revisoes()->where('status', 'liberada')->value('revisao');
            EstruturaLinha::withoutGlobalScopes()->whereKey($linha->id)->toBase()->update(['revisao_filha' => $letra]);
        }
    }

    private static function normalizarQuantidade(?string $quantidade, bool $consumivel): ?string
    {
        $texto = trim((string) $quantidade);
        if ($texto === '') {
            if ($consumivel) {
                return null;
            }
            self::falhar('Informe a quantidade.');
        }
        $numero = str_replace(',', '.', $texto);
        if (! is_numeric($numero) || (float) $numero <= 0 || (float) $numero > 999999999) {
            self::falhar('A quantidade deve ser um número maior que zero.');
        }

        return (string) round((float) $numero, 4);
    }

    private static function exigirEditavel(ItemRevisao $pai): void
    {
        if (! $pai->editavel()) {
            self::falhar('A estrutura só pode ser alterada enquanto a revisão é rascunho.');
        }
    }

    private static function falhar(string $mensagem): never
    {
        throw ValidationException::withMessages(['estrutura' => $mensagem]);
    }
}
