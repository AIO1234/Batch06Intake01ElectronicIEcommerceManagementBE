<?php

namespace Modules\Menu\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Modules\Menu\Http\Requests\AddMenuItemRequest;
use Modules\Menu\Http\Requests\UpdateMenuItemRequest;
use Modules\Menu\Repositaries\MenuItemInterface;

// Handles the dish requests from the admin page, plus the customer menu.
// Each method asks the repository to do the work and answers with json:
// 404 when the id doesn't exist, 500 for anything unexpected.
// Invalid form data is rejected earlier by the request classes (422).
class MenuItemController extends Controller
{
    protected $itemInterface;

    // the repository does the database work
    public function __construct(MenuItemInterface $itemInterface)
    {
        $this->itemInterface = $itemInterface;
    }

    // list items, can filter with ?search= ?category_id= ?available=
    public function index(Request $request)
    {
        try {
            $filters = $request->only(['search', 'category_id', 'available']);
            return response()->json(['data' => $this->itemInterface->index($filters)], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // get one item
    public function show($id)
    {
        try {
            return response()->json(['data' => $this->itemInterface->show($id)], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Menu item not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // create an item, the request class checks the data first
    public function store(AddMenuItemRequest $request)
    {
        try {
            $response = $this->itemInterface->store($request->validated());
            return response()->json(['message' => 'Menu item created successfully.', 'data' => $response], 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // update an item
    public function update(UpdateMenuItemRequest $request, $id)
    {
        try {
            $response = $this->itemInterface->update($id, $request->validated());
            return response()->json(['message' => 'Menu item updated successfully.', 'data' => $response], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Menu item not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // delete an item (soft delete, the row stays in the table)
    public function destroy($id)
    {
        try {
            $this->itemInterface->destroy($id);
            return response()->json(['message' => 'Menu item deleted successfully.'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Menu item not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // customer menu: categories with their items, sold out items are included but marked
    public function customerMenu()
    {
        try {
            return response()->json(['data' => $this->itemInterface->customerMenu()], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
