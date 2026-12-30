<?php

namespace Modules\Menu\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuCategory extends Model
{
    // soft delete: the row stays, only deleted_at is filled
    use HasFactory, SoftDeletes;

    protected $table = 'menu_categories';

    protected $primaryKey = 'id';

    // columns that can be saved from the form
    protected $fillable = [
        'name',
        'description',
        'display_order',
    ];

    // one category has many items
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'category_id');
    }
}
