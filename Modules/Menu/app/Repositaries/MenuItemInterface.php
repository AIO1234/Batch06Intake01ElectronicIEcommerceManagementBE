<?php

namespace Modules\Menu\Repositaries;

// The controller only talks to this interface and never to the database directly.
// MenuServiceProvider decides which class does the real work (MenuItemImplementation).
interface MenuItemInterface
{
    // dishes for the admin table, $filters can hold search, category_id and available
    public function index(array $filters = []);

    // one dish by id, an error is thrown if it doesn't exist
    public function show($id);

    // create a dish from the data that already passed validation
    public function store(array $data);

    // change an existing dish and return it with the new values
    public function update($id, array $data);

    // delete a dish (soft delete, so old orders can still point to it)
    public function destroy($id);

    // the whole menu for customers: categories, each with its dishes
    public function customerMenu();
}
