<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED!==true) die();

use Bitrix\Main\Loader;

$ufFields = [];
if (Loader::includeModule('crm')) 
{
    global $USER_FIELD_MANAGER;
    $fields = $USER_FIELD_MANAGER->GetUserFields('CRM_LEAD');
    foreach ($fields as $code => $field) 
    {
        if ($field['USER_TYPE_ID'] === 'boolean') 
        {
            $ufFields[$code] = $code;
        }
    }
}

$arComponentParameters = [
    'GROUPS' => [],
    'PARAMETERS' => [
        'UF_CHECKED_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('CUSTOM_LEAD_LIST_PARAM_UF_CHECKED'),
            'TYPE' => $ufFields ? 'LIST' : 'STRING',
            'VALUES' => $ufFields,
            'DEFAULT' => 'UF_CHECKED',
        ],
        'LEADS_COUNT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('CUSTOM_LEAD_LIST_PARAM_LEADS_COUNT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '20',
        ],
    ],
];
?>