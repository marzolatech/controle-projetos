<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Illuminate\Database\Eloquent\Model;

class ProjetoCampoValor extends Model
{
    use PertenceAEmpresa;

    protected $table = 'projeto_campo_valores';

    protected $guarded = [];
}
