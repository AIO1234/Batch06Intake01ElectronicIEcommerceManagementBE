<?php

namespace Modules\Menu\Repositaries;

// The controller only talks to this interface and never to the database directly.
// MenuServiceProvider decides which class does the real work (MenuCategoryImplementation),
// so the database code can change later without touching the controller.
interface MenuCategoryInterface
{
    // all categories, in the order they appear on the menu
    public function index();

    // one category by id, an error is thrown if it doesn't exist
    public function show($id);

    // create a category from the data that already passed validation
    public function store(array $data);

    // change an existing category and return it with the new values
    public function update($id, array $data);

    // delete a category, only allowed when it has no dishes
    public function destroy($id);
}
