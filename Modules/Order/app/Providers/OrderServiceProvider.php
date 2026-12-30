<?php

namespace Modules\Order\Providers;

use Modules\Order\Repositaries\OrderImplementation;
use Modules\Order\Repositaries\OrderInterface;
use Nwidart\Modules\Support\ModuleServiceProvider;

class OrderServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Order';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'order';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        // tell laravel which class to use for the interface
        $this->app->bind(OrderInterface::class, OrderImplementation::class);
    }
}
