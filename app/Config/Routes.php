<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

if (ENVIRONMENT === 'development') {
    $routes->get('demo/ocr', 'DemoOcr::index');
}
