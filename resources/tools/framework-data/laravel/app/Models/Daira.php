<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Daira extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id', 'wilaya_code', 'name_fr', 'name_en', 'name_ar'];

    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class, 'wilaya_code', 'code');
    }

    public function communes(): HasMany
    {
        return $this->hasMany(Commune::class);
    }
}
