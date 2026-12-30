<?php

namespace Modules\Menu\Providers;

use Modules\Menu\Repositaries\MenuCategoryImplementation;
use Modules\Menu\Repositaries\MenuCategoryInterface;
use Modules\Menu\Repositaries\MenuItemImplementation;
use Modules\Menu\Repositaries\MenuItemInterface;
use Nwidart\Modules\Support\ModuleServiceProvider;

class MenuServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Menu';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'menu';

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

        // tell laravel which class to use for each interface
        $this->app->bind(MenuCategoryInterface::class, MenuCategoryImplementation::class);
        $this->app->bind(MenuItemInterface::class, MenuItemImplementation::class);
    }
}
