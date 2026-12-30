<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use DomainException;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Modules\Order\Http\Requests\PlaceOrderRequest;
use Modules\Order\Repositaries\OrderInterface;

// Handles the order requests: placing an order (customers) and listing / showing orders (staff).
// Each method asks the repository to do the work and answers with json:
// 404 when the order doesn't exist, 422 when a rule stops the order (for example a dish is sold out),
// 500 for anything unexpected. Invalid data is rejected earlier by PlaceOrderRequest (422).
class OrderController extends Controller
{
    protected $orderInterface;

    // Keep persistence and order-item rules in the Order repository.
    public function __construct(OrderInterface $orderInterface)
    {
        $this->orderInterface = $orderInterface;
    }

    // Return newest-first orders, optionally filtered by status or table number.
    public function index(Request $request)
    {
        try {
            $filters = $request->only(['status', 'table_number']);
            return response()->json(['data' => $this->orderInterface->index($filters)], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Return a single order with its item snapshots, or 404 when it does not exist.
    public function show($id)
    {
        try {
            return response()->json(['data' => $this->orderInterface->show($id)], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Order not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Validate input before persistence and translate business-rule failures into 422 responses.
    public function store(PlaceOrderRequest $request)
    {
        try {
            $response = $this->orderInterface->place($request->validated());
            return response()->json(['message' => 'Order placed successfully.', 'data' => $response], 201);
        } catch (DomainException $e) {
            // e.g. a dish is sold out
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Update order details and replace its item set using the same validation as creation.
    public function update(PlaceOrderRequest $request, $id)
    {
        try {
            $response = $this->orderInterface->update($id, $request->validated());
            return response()->json(['message' => 'Order updated successfully.', 'data' => $response], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Order not found.'], 404);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Remove the selected order; missing IDs are reported as 404 responses.
    public function destroy($id)
    {
        try {
            $this->orderInterface->destroy($id);
            return response()->json(['message' => 'Order deleted successfully.'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Order not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
