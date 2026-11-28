<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['alt'];

    protected $guarded = ['id'];
}
