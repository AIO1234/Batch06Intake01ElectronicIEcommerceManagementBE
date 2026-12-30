<?php

namespace Modules\Order\Repositaries;

// The controller only talks to this interface, OrderImplementation does the database work.
interface OrderInterface
{
    /** List orders, optionally filtered by status and table number. */
    public function index(array $filters = []);

    public function show($id);

    public function place(array $data);

    /** Update order details and replace its validated item rows. */
    public function update($id, array $data);

    /** Delete an order by ID. */
    public function destroy($id);
}
