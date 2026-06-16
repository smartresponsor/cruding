<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('cruding_api_tokenized_catch_all', '/api/{crudPath}')
        ->controller('App\Cruding\Controller\Api\Crud\CrudApiTokenizedController')
        ->methods(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])
        ->defaults([
            '_crud_scope' => 'public',
        ])
        ->requirements([
            'crudPath' => '%cruding.resource_requirement%(?:/.*)?',
        ]);

    $routes->add('cruding_tokenized_catch_all', '/{crudPath}')
        ->controller('App\Cruding\Controller\Crud\CrudTokenizedController')
        ->methods(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])
        ->defaults([
            '_crud_scope' => 'public',
        ])
        ->requirements([
            'crudPath' => '%cruding.resource_requirement%(?:/.*)?',
        ]);
};
