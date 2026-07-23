<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;

/** @var \Cake\Routing\RouteBuilder $routes */

$routes->plugin('Passbolt/Requests', ['path' => '/requests'], function (RouteBuilder $routes): void {

    $routes->setExtensions(['json']);
    $routes->connect('/', [
            'prefix' => 'Requests',
            'controller' => 'RequestsCreate',
            'action' => 'create',
        ])->setMethods(['POST']);
    $routes->connect('/', [
            'prefix' => 'Requests',
            'controller' => 'RequestsIndex',
            'action' => 'index',
        ])->setMethods(['GET']);
    $routes->connect('/{id}', [
            'prefix' => 'Requests',
            'controller' => 'RequestsView',
            'action' => 'view',
        ])
        ->setMethods(['GET'])
        ->setPass(['id']);

    $routes->connect(
        '/{id}',
        [
            'prefix' => 'Requests',
            'controller' => 'RequestsUpdate',
            'action' => 'update',
        ]
    )
        ->setMethods(['PATCH'])
        ->setPass(['id']);

    $routes->connect(
        '/{id}',
        [
            'prefix' => 'Requests',
            'controller' => 'RequestsDelete',
            'action' => 'delete',
        ]
    )
        ->setMethods(['DELETE'])
        ->setPass(['id']);
});
