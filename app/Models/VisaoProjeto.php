<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;

class VisaoProjeto extends Model
{
    use PertenceAEmpresa;

    protected $table = 'visoes_projeto';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['filtros' => 'array', 'compartilhada' => 'boolean'];
    }
}
