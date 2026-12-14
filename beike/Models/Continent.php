<?php

namespace Beike\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Continent extends Base
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'sort_order', 'active'];
}
