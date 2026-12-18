<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjetoComentario extends Model
{
    use PertenceAEmpresa;

    protected $table = 'projeto_comentarios';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['mencionados' => 'array'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class, 'projeto_id');
    }

    public function tarefa(): BelongsTo
    {
        return $this->belongsTo(ProjetoTarefa::class, 'tarefa_id');
    }
}
