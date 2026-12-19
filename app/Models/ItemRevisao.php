<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Revisao de um item. Depois de liberada, o conteudo e imutavel: o unico caminho e
 * liberada -> obsoleta. Qualquer mudanca vira a proxima revisao (D26).
 */
class ItemRevisao extends Model
{
    use PertenceAEmpresa;

    protected $table = 'item_revisoes';

    protected $fillable = ['descricao_mudanca'];

    protected function casts(): array
    {
        return [
            'dados_tecnicos' => 'array',
            'controles_vigentes' => 'array',
            'enviado_em' => 'datetime',
            'liberado_em' => 'datetime',
            'obsoletada_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (ItemRevisao $revisao) {
            $original = $revisao->getOriginal('status');

            if ($original === 'obsoleta') {
                throw new LogicException('Revisão obsoleta não pode ser alterada.');
            }

            if ($original === 'liberada') {
                $permitidos = ['status', 'obsoletada_em', 'updated_at'];
                if ($revisao->status !== 'obsoleta' || array_diff(array_keys($revisao->getDirty()), $permitidos) !== []) {
                    throw new LogicException('Revisão liberada é imutável: crie a próxima revisão.');
                }
            }
        });

        static::deleting(function (ItemRevisao $revisao) {
            if ($revisao->status !== 'rascunho') {
                throw new LogicException('Só rascunhos podem ser apagados.');
            }
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function liberadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'liberado_por');
    }

    public function criadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    public function editavel(): bool
    {
        return $this->status === 'rascunho';
    }

    public function nomeDoStatus(): string
    {
        return config('engenharia.status_revisao')[$this->status] ?? $this->status;
    }

    /** Conteudo que o hash protege. Cresce quando estrutura, roteiro e arquivos entrarem. */
    public function conteudoParaHash(): array
    {
        $item = $this->item;
        $dados = $this->dados_tecnicos ?? [];
        ksort($dados);

        $conteudo = [
            'item' => $item->codigo,
            'tipo' => $item->tipo,
            'unidade' => $item->unidade,
            'perfis' => $item->perfisValidos(),
            'revisao' => $this->revisao,
            'descricao_mudanca' => $this->descricao_mudanca,
            'dados_tecnicos' => $dados,
        ];

        // So entra no hash quando ha estrutura: revisoes antigas mantem o hash que ja tinham.
        $linhas = $this->linhas()->with('filho')->get();
        if ($linhas->isNotEmpty()) {
            $conteudo['estrutura'] = $linhas->map(fn ($l) => [
                'filho' => $l->filho->codigo,
                'revisao' => $l->revisao_filha,
                'quantidade' => $l->quantidade === null ? null : (string) (float) $l->quantidade,
                'balao' => $l->balao,
            ])->all();
        }

        return $conteudo;
    }

    public function linhas(): HasMany
    {
        return $this->hasMany(EstruturaLinha::class, 'revisao_id')->orderBy('ordem')->orderBy('id');
    }

    public function calcularHash(): string
    {
        return hash('sha256', json_encode($this->conteudoParaHash(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** Revisao liberada cujo conteudo nao bate mais com o hash da liberacao. */
    public function integridadeOk(): bool
    {
        return $this->hash_conteudo === null || hash_equals($this->hash_conteudo, $this->calcularHash());
    }

    /**
     * Lista de verificacao da liberacao: base do tipo + perfis do item.
     *
     * @return array<string, array{rotulo: string, segmento: string}> id => dados
     */
    public function checklist(): array
    {
        $lista = [];
        foreach (config('engenharia.checklist_por_tipo')[$this->item->tipo] ?? [] as $id => $rotulo) {
            $lista[$id] = ['rotulo' => $rotulo, 'segmento' => 'projeto_desenvolvimento'];
        }
        foreach ($this->item->perfisValidos() as $perfil) {
            foreach (config("perfis.{$perfil}.checklist") as $id => $dados) {
                $lista["{$perfil}.{$id}"] = is_array($dados)
                    ? ['rotulo' => $dados['rotulo'], 'segmento' => $dados['segmento'] ?? 'projeto_desenvolvimento']
                    : ['rotulo' => $dados, 'segmento' => 'projeto_desenvolvimento'];
            }
        }

        return $lista;
    }
}
