<?php

namespace Modules\Menu\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    // soft delete: the row stays, only deleted_at is filled
    use HasFactory, SoftDeletes;

    protected $table = 'menu_items';

    protected $primaryKey = 'id';

    // columns that can be saved from the form
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'is_available',
    ];

    // price with 2 decimals, is_available as true or false
    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    // each item belongs to one category
    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }
}
