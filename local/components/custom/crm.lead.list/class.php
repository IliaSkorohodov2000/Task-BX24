<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Crm\LeadTable;
use Bitrix\Crm\StatusTable;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Loader;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Error;
use Bitrix\Main\Localization\Loc;

class CustomLeadListComponent extends CBitrixComponent implements Controllerable
{
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['LEADS_COUNT'] = max(1, min(100, (int)($arParams['LEADS_COUNT'] ?? 20)));
        $arParams['UF_CHECKED_CODE'] = $arParams['UF_CHECKED_CODE'] ?: 'UF_CHECKED';
        
        return $arParams;
    }

    public function executeComponent(): void
    {
        $this->includeComponentLang();

        if (!Loader::includeModule('crm')) 
        {
            ShowError(GetMessage('CUSTOM_LEAD_LIST_ERR_MODULE'));
            return;
        }

        if (!CCrmAuthorizationHelper::CheckReadPermission(CCrmOwnerType::Lead, 0))
        {
            ShowError(GetMessage('CUSTOM_LEAD_LIST_ERR_ACCESS'));
            return;
        }

        $this->initResult();
        
        if (count($this->arResult['LEADS']) === 0)
        {
            ShowError(GetMessage('CUSTOM_LEAD_LIST_ERR_NOT_FOUND'));
            return;
        }
        
        $this->includeComponentTemplate();
    }

    public function configureActions(): array
    {
        return [
            'toggleChecked' => [
                'prefilters' => [
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Authentication(),
                    new ActionFilter\Csrf(),
                ],
                'postfilters' => [],
            ],
        ];
    }

    public function toggleCheckedAction(int $leadId, string $value): ?AjaxJson
    {
        Loc::loadMessages(__FILE__);

        if (!Loader::includeModule('crm'))
        {
            return AjaxJson::createError(
                new ErrorCollection([
                    new Error(Loc::getMessage('CUSTOM_LEAD_LIST_ERR_ACCESS')),
                ])
            );
        }

        $ufCode = $this->arParams['UF_CHECKED_CODE'] ?? null;
        if (is_null($ufCode))
        {
            return AjaxJson::createError(
                new ErrorCollection([
                    new Error(Loc::getMessage('CUSTOM_LEAD_LIST_ERR_UF_CODE_EMPTY')),
                ])
            );
        }

        if ($leadId <= 0)
        {
            return AjaxJson::createError(
                new ErrorCollection([
                    new Error(Loc::getMessage('CUSTOM_LEAD_LIST_ERR_INVALID_ID')),
                ])
            );
        }

        if (!CCrmAuthorizationHelper::CheckUpdatePermission(CCrmOwnerType::Lead, $leadId))
        {
            return AjaxJson::createError(
                new ErrorCollection([
                    new Error(Loc::getMessage('CUSTOM_LEAD_LIST_ERR_ACCESS')),
                ])
            );
        }
        
        global $USER_FIELD_MANAGER;

        $ufFields = $USER_FIELD_MANAGER->GetUserFields('CRM_LEAD');

        if (!isset($ufFields[$this->arParams['UF_CHECKED_CODE']]))
        {
            return AjaxJson::createError(
                new ErrorCollection([
                    new Error(str_replace(
                        '#CODE#',
                        $this->arParams['UF_CHECKED_CODE'],
                        Loc::getMessage('CUSTOM_LEAD_LIST_ERR_UF_NOT_FOUND')
                    ))
                ])
            );
        }

        $val = $value === 'Y' ? '1' : '0';
        
        $result = $USER_FIELD_MANAGER->Update('CRM_LEAD', $leadId, [$this->arParams['UF_CHECKED_CODE'] => $val]);
        if ($result === false) 
        {
            return AjaxJson::createError(
                new ErrorCollection([
                    new Error(Loc::getMessage('CUSTOM_LEAD_LIST_ERR_UPDATE'))
                ])
            );
        }

        return AjaxJson::createSuccess([
            'leadId' => $leadId,
            'checked' => $val,
        ]);
    }

    protected function listKeysSignedParameters(): array
    {
        return ['UF_CHECKED_CODE', 'LEADS_COUNT'];
    }

    private function initResult(): void
    {
        global $USER_FIELD_MANAGER;

        $this->arResult['LEADS'] = [];

        $allStatuses = StatusTable::getList([
            'filter' => ['=ENTITY_ID' => ['SOURCE', 'STATUS']],
            'select' => ['ENTITY_ID', 'STATUS_ID', 'NAME'],
        ])->fetchAll();

        $sourceList = [];
        $statusList = [];

        foreach ($allStatuses as $row)
        {
            if ($row['ENTITY_ID'] === 'SOURCE')
            {
                $sourceList[$row['STATUS_ID']] = $row['NAME'];
            } else {
                $statusList[$row['STATUS_ID']] = $row['NAME'];
            }
        }

        $ufCode = $this->arParams['UF_CHECKED_CODE'] ?: 'UF_CHECKED';
        $ufFields = $USER_FIELD_MANAGER->GetUserFields('CRM_LEAD');

        $selectFields = [
            'ID', 'TITLE', 'DATE_CREATE', 'SOURCE_ID', 'STATUS_ID',
            'RESPONSIBLE_NAME' => 'ASSIGNED_BY.NAME',
            'RESPONSIBLE_LAST_NAME' => 'ASSIGNED_BY.LAST_NAME',
        ];

        if (isset($ufFields[$ufCode]))
        {
            $selectFields[] = $ufCode;
        }

        $leadsList = LeadTable::getList([
            'order' => ['ID' => 'DESC'],
            'select' => $selectFields,
            'limit' => $this->arParams['LEADS_COUNT'],
        ]);
        
        while ($lead = $leadsList->fetch()) 
        {
            $lead['SOURCE_NAME'] = $sourceList[$lead['SOURCE_ID']] ?? '';
            $lead['STATUS_NAME'] = $statusList[$lead['STATUS_ID']] ?? '';
            $lead['RESPONSIBLE'] = trim($lead['RESPONSIBLE_NAME'] . ' ' . $lead['RESPONSIBLE_LAST_NAME']);
            $lead['UF_CHECKED'] = $lead[$ufCode] ?? null;

            $this->arResult['LEADS'][] = $lead;
        }
    }
}
?>