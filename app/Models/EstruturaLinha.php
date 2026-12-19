<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Linha da estrutura (BOM) de uma revisao de montagem. So muda enquanto a revisao e rascunho. */
class EstruturaLinha extends Model
{
    use PertenceAEmpresa;

    protected $table = 'estrutura_linhas';

    protected $fillable = ['quantidade', 'balao', 'observacao', 'ordem'];

    protected static function booted(): void
    {
        $guarda = function (EstruturaLinha $linha) {
            $pai = ItemRevisao::withoutGlobalScopes()->find($linha->revisao_id);
            if ($pai && $pai->status !== 'rascunho') {
                throw new LogicException('A estrutura só muda enquanto a revisão está em rascunho.');
            }
        };
        static::creating($guarda);
        static::updating($guarda);
        static::deleting($guarda);
    }

    public function revisao(): BelongsTo
    {
        return $this->belongsTo(ItemRevisao::class, 'revisao_id');
    }

    public function filho(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_filho_id');
    }
}
