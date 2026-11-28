<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class ProductSpec extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['name', 'value'];

    protected $guarded = ['id'];
}
