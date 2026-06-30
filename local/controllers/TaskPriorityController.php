<?php

namespace Custom\TaskPriority;

use Bitrix\Main\Loader;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Tasks\Internals\TaskTable;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Context;
use Bitrix\Tasks\Access\TaskAccessController;
use Bitrix\Tasks\Access\ActionDictionary;
use Bitrix\Main\Engine\CurrentUser;

class TaskPriorityController
{
    public static function change(): array
    {
        global $USER_FIELD_MANAGER;

        $request = Context::getCurrent()->getRequest();
        $taskId = (int)$request->getPost('taskId');
        $direction = $request->getPost('direction');
        $ufCode = $request->getPost('ufCode') ?: 'UF_PRIORITY';
        $hlblockId = (int)($request->getPost('hlblockId') ?: 0);
        $tasksLimit = max(1, min(100, (int)($request->getPost('tasksLimit') ?: 20)));
        $historyLimit = max(1, min(100, (int)($request->getPost('historyLimit') ?: 10)));

        if (!Loader::includeModule('tasks'))
        {
            return self::error('Модуль tasks не установлен');
        }

        if (!in_array($direction, ['up', 'down'], true))
        {
            return self::error('Некорректное направление');
        }

        if (!TaskAccessController::can(
            (int)CurrentUser::get()->getId(),
            ActionDictionary::ACTION_TASK_EDIT,
            $taskId
        )) 
        {
            return self::error('Доступ запрещён');
        }

        $ufFields = $USER_FIELD_MANAGER->GetUserFields('TASKS_TASK');

        $select = ['ID'];
        if (isset($ufFields[$ufCode])) {
            $select[] = $ufCode;
        }

        $task = TaskTable::getList([
            'select' => $select,
            'filter' => ['=ID' => $taskId],
        ])->fetch();

        if (is_null($task))
        {
            return self::error('Задача не найдена');
        }

        $currentPriority = (int)($task[$ufCode] ?? 0);
        $newPriority = ($direction === 'up') ? $currentPriority + 1 : max(0, $currentPriority - 1);

        $result = $USER_FIELD_MANAGER->Update('TASKS_TASK', $taskId, [
            $ufCode => $newPriority,
        ]);

        if ($result === false)
        {
            return self::error('Не удалось обновить приоритет');
        }

        if ($hlblockId > 0)
        {
            self::logHistory($hlblockId, $taskId, $currentPriority, $newPriority);
        }

        return [
            'status' => 'success',
            'data' => [
                'newPriority' => $newPriority,
                'tasks' => self::getTasks($ufCode, $tasksLimit),
                'history' => $hlblockId > 0 ? self::getHistory($hlblockId, $historyLimit) : [],
            ],
        ];
    }

    public static function getTasks(string $ufCode, int $limit): array
    {
        $tasks = TaskTable::getList([
            'select' => [
                'ID', 'TITLE', 'CREATED_DATE', 'RESPONSIBLE_ID',
                'CREATED_BY', $ufCode,
                'RESPONSIBLE_NAME' => 'RESPONSIBLE.NAME',
                'RESPONSIBLE_LAST_NAME' => 'RESPONSIBLE.LAST_NAME',
                'CREATOR_NAME' => 'CREATOR.NAME',
                'CREATOR_LAST_NAME' => 'CREATOR.LAST_NAME',
            ],
            'order' => [$ufCode => 'DESC', 'ID' => 'DESC'],
            'filter' => ['!@STATUS' => [\CTasks::STATE_COMPLETED, \CTasks::STATE_DECLINED]],
            'limit' => $limit,
            'runtime' => [
                new ReferenceField(
                    'RESPONSIBLE',
                    '\Bitrix\Main\UserTable',
                    ['=this.RESPONSIBLE_ID' => 'ref.ID']
                ),
                new ReferenceField(
                    'CREATOR',
                    '\Bitrix\Main\UserTable',
                    ['=this.CREATED_BY' => 'ref.ID']
                ),
            ],
        ])->fetchAll();

        foreach ($tasks as $key => $task)
        {
            if ($task['CREATED_DATE'] instanceof \Bitrix\Main\Type\DateTime) {
                $tasks[$key]['CREATED_DATE'] = $task['CREATED_DATE']->format('d.m.Y H:i');
            }
            $tasks[$key]['RESPONSIBLE_FULL'] = trim(
                $task['RESPONSIBLE_NAME'] . ' ' . $task['RESPONSIBLE_LAST_NAME']
            );
            $tasks[$key]['CREATOR_FULL'] = trim(
                $task['CREATOR_NAME'] . ' ' . $task['CREATOR_LAST_NAME']
            );
            $tasks[$key]['UF_PRIORITY'] = (int)($task[$ufCode] ?? 0);
        }

        return $tasks;
    }

    public static function getHistory(int $hlblockId, int $limit): array
    {
        $hlblock = HighloadBlockTable::getById($hlblockId)->fetch();
        if (!$hlblock)
        {
            return [];
        }

        $entity = HighloadBlockTable::compileEntity($hlblock);
        $dataClass = $entity->getDataClass();

        $history = $dataClass::query()
            ->setSelect([
                '*',
                'TASK_TITLE' => 'TASK.TITLE',
                'USER_NAME' => 'USER.NAME',
                'USER_LAST_NAME' => 'USER.LAST_NAME',
                'USER_LOGIN' => 'USER.LOGIN',
            ])
            ->registerRuntimeField(new ReferenceField(
                'TASK',
                '\Bitrix\Tasks\Internals\TaskTable',
                ['=this.UF_TASK_ID' => 'ref.ID']
            ))
            ->registerRuntimeField(new ReferenceField(
                'USER',
                '\Bitrix\Main\UserTable',
                ['=this.UF_USER_ID' => 'ref.ID']
            ))
            ->setOrder(['ID' => 'DESC'])
            ->setLimit($limit)
            ->fetchAll();

        foreach ($history as $key => $h) {
            if ($h['UF_CREATED_AT'] instanceof \Bitrix\Main\Type\DateTime) {
                $history[$key]['UF_CREATED_AT'] = $h['UF_CREATED_AT']->format('d.m.Y H:i');
            }
        }

        return $history;
    }

    public static function checkHlBlockStructure(int $hlblockId): int
    {
        global $USER_FIELD_MANAGER;

        if (!Loader::includeModule('highloadblock'))
        {
            return 0;
        }

        $hlblock = HighloadBlockTable::getById($hlblockId)->fetch();
        if (is_null($hlblock))
        {
            return 0;
        }

        $ufFields = $USER_FIELD_MANAGER->GetUserFields("HLBLOCK_{$hlblockId}");

        $required = ['UF_TASK_ID', 'UF_USER_ID', 'UF_OLD_VALUE',
                      'UF_NEW_VALUE', 'UF_DIRECTION', 'UF_CREATED_AT'];

        foreach ($required as $fieldName)
        {
            if (!isset($ufFields[$fieldName]))
            {
                return 0;
            }
        }

        return $hlblockId;
    }

    public static function logHistory(int $hlblockId, int $taskId, int $oldVal, int $newVal): void
    {
        $hlblock = HighloadBlockTable::getById($hlblockId)->fetch();
        if (is_null($hlblock))
        {
            return;
        }

        $entity = HighloadBlockTable::compileEntity($hlblock);
        $dataClass = $entity->getDataClass();

        $dataClass::add([
            'UF_TASK_ID' => $taskId,
            'UF_USER_ID' => CurrentUser::get()->getId(),
            'UF_OLD_VALUE' => $oldVal,
            'UF_NEW_VALUE' => $newVal,
            'UF_DIRECTION' => $newVal > $oldVal ? 'up' : 'down',
            'UF_CREATED_AT' => new \Bitrix\Main\Type\DateTime(),
        ]);
    }

    private static function error(string $message): array
    {
        return [
            'status' => 'error',
            'message' => $message
        ];
    }
}