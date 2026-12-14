<?php

namespace App\Models\Concerns;

use App\Models\Empresa;
use App\Models\Scopes\EscopoEmpresa;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait PertenceAEmpresa
{
    public static function bootPertenceAEmpresa(): void
    {
        static::addGlobalScope(new EscopoEmpresa);

        static::creating(function ($modelo) {
            $modelo->empresa_id ??= auth()->user()?->empresa_id;
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
