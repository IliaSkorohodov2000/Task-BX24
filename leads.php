<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Список лидов');

$APPLICATION->IncludeComponent('custom:crm.lead.list', '', [
    'UF_CHECKED_CODE' => 'UF_CHECKED',
    'LEADS_COUNT' => 20,
]);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';