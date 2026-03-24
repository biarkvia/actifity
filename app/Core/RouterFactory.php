<?php

namespace App\Core;

use Contributte\ApiRouter\ApiRoute;
use Nette;
use Nette\Application\Routers\RouteList;
use Nette\Routing\Route;

final class RouterFactory
{
    use Nette\StaticClass;

    public static function createRouter(): RouteList
    {
        $router = new RouteList;

        $api = new RouteList('Api');
        $api->add(new ApiRoute('/api/reservations', 'ReservationApi', [
            'methods' => ['GET' => 'readAll'],
        ]));
        $api->add(new ApiRoute('/api/reservations/<id>', 'ReservationApi', [
            'methods' => [
                'GET' => 'read',
                'POST' => 'create',
                'DELETE' => 'delete',
            ],
        ]));
        $api->add(new ApiRoute('/api/events', 'EventApi', [
            'methods' => [
                'GET'  => 'readAll',
                'POST' => 'create',
            ],
        ]));
        $api->add(new ApiRoute('/api/events/<id>', 'EventApi', [
            'methods' => [
                'GET' => 'read',
                'PUT' => 'update',
                'DELETE' => 'delete',
            ],
        ]));
        $api->add(new ApiRoute('/api/account', 'AccountApi', [
            'methods' => [
                'GET' => 'me',
                'PUT' => 'update',
            ],
        ]));
        $api->add(new ApiRoute('/api/auth/login', 'SignApi', [
            'methods' => ['POST' => 'login'],
        ]));
        $api->add(new ApiRoute('/api/auth/logout', 'SignApi', [
            'methods' => ['POST' => 'logout'],
        ]));
        $api->add(new ApiRoute('/api/auth/me', 'SignApi', [
            'methods' => ['GET' => 'me'],
        ]));
        $api->add(new ApiRoute('/api/organizations', 'OrganizationApi', [
            'methods' => [
                'GET' => 'readAll',
                'POST' => 'create',
            ],
        ]));
        $api->add(new ApiRoute('/api/organizations/<id>', 'OrganizationApi', [
            'methods' => [
                'GET' => 'read',
                'PUT' => 'update',
                'DELETE' => 'delete',
            ],
        ]));
        $router->add($api);

        $home = new RouteList('Home');
        $home->addRoute('', 'Home:default');
        $home->addRoute('home', 'Home:default');
        $router->add($home);

        $router->addRoute('<module>/<presenter>/<action>[/<id>]', [
            'module' => [
                Route::FilterIn => fn(string $module) => ucfirst($module),
                Route::FilterOut => fn(string $module) => strtolower($module),
            ],
            'presenter' => [
                Route::FilterIn => fn(string $presenter) => ucfirst($presenter),
                Route::FilterOut => fn(string $presenter) => strtolower($presenter),
            ],
            'action' => [
                Route::FilterIn => fn(string $action) => $action,
                Route::FilterOut => fn(string $action) => $action,
            ],
            'id' => null,
        ]);

        $router->addRoute('<presenter>/<action>[/<id>]');

        $router->addRoute('<__unused .+>', 'Error:default');

        return $router;
    }
}
