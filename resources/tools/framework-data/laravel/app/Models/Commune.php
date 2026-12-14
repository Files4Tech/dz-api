<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commune extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id', 'wilaya_code', 'daira_id', 'name_fr', 'name_en', 'name_ar'];

    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class, 'wilaya_code', 'code');
    }

    public function daira(): BelongsTo
    {
        return $this->belongsTo(Daira::class);
    }
}
