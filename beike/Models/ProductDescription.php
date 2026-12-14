<?php

namespace Beike\Models;

use Database\Factories\ProductDescriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductDescription extends Base
{
    use HasFactory;

    protected $fillable = ['locale', 'name', 'content', 'meta_title', 'meta_description', 'meta_keywords'];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): ProductDescriptionFactory
    {
        return ProductDescriptionFactory::new();
    }
}
