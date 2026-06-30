<?php

use Bitrix\Main\Routing\RoutingConfigurator;

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/controllers/TaskPriorityController.php';

return function (RoutingConfigurator $routes) {
    $routes->post('/api/task/priority/change/', function() {
        return \Custom\TaskPriority\TaskPriorityController::change();
    });
};
