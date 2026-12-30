<?php

namespace Modules\Menu\Http\Controllers;

use App\Http\Controllers\Controller;
use DomainException;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Modules\Menu\Http\Requests\AddMenuCategoryRequest;
use Modules\Menu\Http\Requests\UpdateMenuCategoryRequest;
use Modules\Menu\Repositaries\MenuCategoryInterface;

// Handles the category requests from the admin page.
// Each method asks the repository to do the work and answers with json:
// 404 when the id doesn't exist, 422 when a rule stops it (the category still has dishes),
// 500 for anything unexpected. Invalid form data is rejected earlier by the request classes (422).
class MenuCategoryController extends Controller
{
    protected $categoryInterface;

    // the repository does the database work
    public function __construct(MenuCategoryInterface $categoryInterface)
    {
        $this->categoryInterface = $categoryInterface;
    }

    // list all categories
    public function index()
    {
        try {
            return response()->json(['data' => $this->categoryInterface->index()], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // get one category
    public function show($id)
    {
        try {
            return response()->json(['data' => $this->categoryInterface->show($id)], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Category not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // create a category, the request class checks the data first
    public function store(AddMenuCategoryRequest $request)
    {
        try {
            $response = $this->categoryInterface->store($request->validated());
            return response()->json(['message' => 'Category created successfully.', 'data' => $response], 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // update a category
    public function update(UpdateMenuCategoryRequest $request, $id)
    {
        try {
            $response = $this->categoryInterface->update($id, $request->validated());
            return response()->json(['message' => 'Category updated successfully.', 'data' => $response], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Category not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // delete a category
    public function destroy($id)
    {
        try {
            $this->categoryInterface->destroy($id);
            return response()->json(['message' => 'Category deleted successfully.'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Category not found.'], 404);
        // category still has items
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
