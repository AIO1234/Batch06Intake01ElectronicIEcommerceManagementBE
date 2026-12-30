<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Order\Models\Order;
use Tests\TestCase;

class OrderHybridItemsTest extends TestCase
{
    use RefreshDatabase;

    private MenuItem $menuItem;

    protected function setUp(): void
    {
        parent::setUp();

        $category = MenuCategory::create(['name' => 'Test Category']);
        $this->menuItem = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Menu Soup',
            'price' => '12.50',
            'is_available' => true,
        ]);
    }

    public function test_it_creates_an_order_with_menu_and_manual_items_and_server_calculated_totals(): void
    {
        $response = $this->postJson('/api/orders', [
            'table_number' => 'Table 02',
            'note' => 'Less spicy',
            'items' => [
                [
                    'type' => 'menu',
                    'menu_item_id' => $this->menuItem->id,
                    'quantity' => 2,
                ],
                [
                    'type' => 'manual',
                    'item_name' => 'Special Fried Rice',
                    'unit_price' => '1500.00',
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '1525.00')
            ->assertJsonPath('data.items.0.item_name', 'Menu Soup')
            ->assertJsonPath('data.items.0.unit_price', '12.50');

        $orderId = $response->json('data.id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'table_number' => 'Table 02',
            'note' => 'Less spicy',
            'total_amount' => '1525.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'menu_item_id' => $this->menuItem->id,
            'item_name' => 'Menu Soup',
            'unit_price' => '12.50',
            'quantity' => 2,
            'line_total' => '25.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'menu_item_id' => null,
            'item_name' => 'Special Fried Rice',
            'unit_price' => '1500.00',
            'quantity' => 1,
            'line_total' => '1500.00',
        ]);
    }

    public function test_it_updates_order_items_and_recalculates_totals_from_current_menu_prices(): void
    {
        $order = Order::create([
            'table_number' => 'Table 01',
            'status' => 'Pending',
            'total_amount' => '12.50',
        ]);
        $order->items()->create([
            'menu_item_id' => $this->menuItem->id,
            'item_name' => 'Old Menu Name',
            'unit_price' => '10.00',
            'quantity' => 1,
            'line_total' => '10.00',
        ]);

        $this->menuItem->update([
            'name' => 'Current Menu Soup',
            'price' => '14.25',
        ]);

        $response = $this->putJson('/api/orders/' . $order->id, [
            'table_number' => 'Table 03',
            'status' => 'Preparing',
            'note' => 'No garnish',
            'items' => [
                [
                    'type' => 'menu',
                    'menu_item_id' => $this->menuItem->id,
                    'quantity' => 2,
                ],
                [
                    'type' => 'manual',
                    'item_name' => 'Extra Side',
                    'unit_price' => '5.50',
                    'quantity' => 3,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.total_amount', '45.00')
            ->assertJsonPath('data.status', 'Preparing')
            ->assertJsonPath('data.items.0.item_name', 'Current Menu Soup');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'table_number' => 'Table 03',
            'status' => 'Preparing',
            'note' => 'No garnish',
            'total_amount' => '45.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'menu_item_id' => $this->menuItem->id,
            'item_name' => 'Current Menu Soup',
            'unit_price' => '14.25',
            'quantity' => 2,
            'line_total' => '28.50',
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'menu_item_id' => null,
            'item_name' => 'Extra Side',
            'unit_price' => '5.50',
            'quantity' => 3,
            'line_total' => '16.50',
        ]);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_it_rejects_client_prices_for_menu_items_and_missing_manual_prices(): void
    {
        $menuPriceResponse = $this->postJson('/api/orders', [
            'table_number' => 'Table 02',
            'items' => [
                [
                    'type' => 'menu',
                    'menu_item_id' => $this->menuItem->id,
                    'unit_price' => '0.01',
                    'quantity' => 1,
                ],
            ],
        ]);
        $menuPriceResponse->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.unit_price');

        $manualPriceResponse = $this->postJson('/api/orders', [
            'table_number' => 'Table 02',
            'items' => [
                [
                    'type' => 'manual',
                    'item_name' => 'Manual item',
                    'quantity' => 1,
                ],
            ],
        ]);
        $manualPriceResponse->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.unit_price');
    }

    public function test_it_keeps_the_existing_menu_only_order_payload_compatible(): void
    {
        $response = $this->postJson('/api/orders', [
            'table_number' => 'Table 04',
            'items' => [
                [
                    'menu_item_id' => $this->menuItem->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.items.0.menu_item_id', $this->menuItem->id)
            ->assertJsonPath('data.total_amount', '12.50');
    }

    public function test_manual_only_orders_do_not_query_the_menu_items_table(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->postJson('/api/orders', [
            'table_number' => 'Table 05',
            'items' => [
                [
                    'type' => 'manual',
                    'item_name' => 'Manual Special',
                    'unit_price' => '25.00',
                    'quantity' => 2,
                ],
            ],
        ]);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '50.00');
        $this->assertFalse(collect($queries)->contains(
            fn (array $query) => str_contains(strtolower($query['query']), 'menu_items')
        ));
    }
}
