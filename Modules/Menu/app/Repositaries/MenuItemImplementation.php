<?php

namespace Modules\Menu\Repositaries;

use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;

// Does the real database work for dishes (Chicken Fried Rice, Iced Coffee...).
class MenuItemImplementation implements MenuItemInterface
{
    // dishes for the admin table
    // $filters can come from the url: ?search=rice&category_id=2&available=1
    public function index(array $filters = [])
    {
        // with('category') loads the categories of all dishes together in one extra query,
        // so the table can show the category name without a separate query for every dish
        $query = MenuItem::with('category');

        // search by name, like '%rice%' matches any part of the name
        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        // filter by category
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // filter by available / sold out
        // filter_var turns the text from the url (1, 0, true, false) into a real true / false
        if (isset($filters['available']) && $filters['available'] !== '') {
            $query->where('is_available', filter_var($filters['available'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->orderBy('name')->get();
    }

    // one dish with its category
    // findOrFail throws an error if the id doesn't exist, the controller turns it into a 404
    public function show($id)
    {
        return MenuItem::with('category')->findOrFail($id);
    }

    // create a dish, only the columns listed in $fillable in the model are saved
    // load('category') adds the category to the response
    public function store(array $data)
    {
        $item = MenuItem::create($data);

        return $item->load('category');
    }

    // find the dish, save the changes, then reload it with its category
    // this is also what the Available / Sold out switch uses, it only sends is_available
    public function update($id, array $data)
    {
        $item = MenuItem::findOrFail($id);
        $item->update($data);

        return $item->fresh('category');
    }

    // soft delete: only deleted_at is filled, the row stays in the table
    // the dish disappears from the lists, but old orders can still point to it
    public function destroy($id)
    {
        MenuItem::findOrFail($id)->delete();

        return true;
    }

    // the menu customers see: categories in display order, each with its dishes
    // dishes are sorted by name, and sold out dishes are included on purpose
    // so the page can show them greyed out with a "Sold out" tag
    public function customerMenu()
    {
        return MenuCategory::with(['items' => function ($query) {
            $query->orderBy('name');
        }])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();
    }
}
