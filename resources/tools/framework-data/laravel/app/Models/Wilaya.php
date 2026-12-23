<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilaya extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    protected $fillable = ['code', 'name_fr', 'name_en', 'name_ar'];

    public function dairas(): HasMany
    {
        return $this->hasMany(Daira::class, 'wilaya_code', 'code');
    }

    public function communes(): HasMany
    {
        return $this->hasMany(Commune::class, 'wilaya_code', 'code');
    }
}
