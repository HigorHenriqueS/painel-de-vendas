<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'origem',
        'codigo_catalogo',
        'nome',
    ];

    public function itens(): HasMany
    {
        return $this->hasMany(ItemCompra::class, 'produto_id');
    }
}
