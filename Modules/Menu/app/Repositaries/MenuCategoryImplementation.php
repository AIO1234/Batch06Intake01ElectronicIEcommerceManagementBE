<?php

namespace Modules\Menu\Repositaries;

use DomainException;
use Modules\Menu\Models\MenuCategory;

// Does the real database work for categories (Rice, Burgers, Beverages...).
class MenuCategoryImplementation implements MenuCategoryInterface
{
    // all categories, sorted by display order first and then by name
    // withCount adds items_count, so the admin table can show how many dishes each category has
    public function index()
    {
        return MenuCategory::withCount('items')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();
    }

    // one category with its item count
    // findOrFail throws an error if the id doesn't exist, the controller turns it into a 404
    public function show($id)
    {
        return MenuCategory::withCount('items')->findOrFail($id);
    }

    // create a new category, only the columns listed in $fillable in the model are saved
    public function store(array $data)
    {
        return MenuCategory::create($data);
    }

    // find the category, save the changes, then reload it
    // fresh() reads it again from the database so the response shows the new values
    public function update($id, array $data)
    {
        $category = MenuCategory::findOrFail($id);
        $category->update($data);

        return $category->fresh();
    }

    // delete a category
    public function destroy($id)
    {
        // 404 if the category doesn't exist
        $category = MenuCategory::findOrFail($id);

        // a category that still has dishes can't be deleted, they would be left without a category
        // items() only counts dishes that are not deleted, so a category with only deleted dishes can go
        if ($category->items()->exists()) {
            throw new DomainException('This category still has menu items. Move or delete them first.');
        }

        // soft delete: only deleted_at is filled, the row stays in the table
        $category->delete();

        return true;
    }
}
