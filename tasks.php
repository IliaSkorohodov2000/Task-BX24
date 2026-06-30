<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Приоритет задач");

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;
use Custom\TaskPriority\TaskPriorityController;
use Bitrix\Main\UI\Extension;

Loader::includeModule('tasks');
Loader::includeModule('highloadblock');

$APPLICATION->SetAdditionalCSS('/bitrix/css/main/bootstrap.css');

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/controllers/TaskPriorityController.php';

$apiUrl = '/api/task/priority/change/';
$hlBlockId = TaskPriorityController::checkHlBlockStructure(2);
$ufField = 'UF_PRIORITY';
$taskLimit = 20;
$historyLimit = 10;

$tasks = Json::encode(TaskPriorityController::getTasks($ufField, $taskLimit));
$history = Json::encode(TaskPriorityController::getHistory($hlBlockId, $historyLimit));
Extension::load("local.taskpriority");
?>
<div id="task-priority-app"></div>
<script>
    BX.ready(function() {
        BX.Vue3.BitrixVue.createApp({
            components: {
                TaskPriorityComponent: BX.TaskPriorityComponent
            },
            template: '<TaskPriorityComponent :init-tasks="tasks" :init-history="history" api-url="<?=$apiUrl?>" uf-code="<?=$ufField?>" :hlblock-id="<?=$hlBlockId?>" :tasks-limit="<?=$taskLimit?>" :history-limit="<?=$historyLimit?>" />',
            data() {
                return {
                    tasks: <?=$tasks?>,
                    history: <?=$history?>,
                }
            },
        }).mount('#task-priority-app');
    });
</script>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>