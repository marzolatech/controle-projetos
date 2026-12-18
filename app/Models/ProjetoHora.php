<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjetoHora extends Model
{
    use PertenceAEmpresa;

    protected $table = 'projeto_horas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'date'];
    }

    public static function formatar(int $minutos): string
    {
        return intdiv($minutos, 60).'h'.str_pad((string) ($minutos % 60), 2, '0', STR_PAD_LEFT);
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
