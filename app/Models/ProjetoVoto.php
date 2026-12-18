<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjetoVoto extends Model
{
    use PertenceAEmpresa;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $table = 'projeto_votos';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['criado_em' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
