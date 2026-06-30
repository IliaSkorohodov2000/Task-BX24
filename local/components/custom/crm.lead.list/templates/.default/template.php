<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$this->addExternalCss('/bitrix/css/main/bootstrap.css');
?>
<div class="lead-list" data-signed-params="<?= htmlspecialcharsbx($this->getComponent()->getSignedParameters()) ?>">
    <h3><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_HEADING');?></h3>
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_TITLE');?></th>
                <th><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_DATE');?></th>
                <th><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_SOURCE');?></th>
                <th><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_RESPONSIBLE');?></th>
                <th><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_STATUS');?></th>
                <th><?=GetMessage('CUSTOM_LEAD_LIST_TMPL_CHECKED');?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($arResult['LEADS'] as $lead) { ?>
            <tr>
                <td><?= htmlspecialcharsbx($lead['TITLE']) ?></td>
                <td><?= $lead['DATE_CREATE'] instanceof \Bitrix\Main\Type\DateTime
                    ? $lead['DATE_CREATE']->format('d.m.Y H:i')
                    : '' ?></td>
                <td><?= htmlspecialcharsbx($lead['SOURCE_NAME']) ?></td>
                <td><?= htmlspecialcharsbx($lead['RESPONSIBLE'] ?? '') ?></td>
                <td><?= htmlspecialcharsbx($lead['STATUS_NAME']) ?></td>
                <td>
                    <div class="form-check">
                        <input class="form-check-input js-lead-checkbox" type="checkbox"
                            value="Y"
                            data-lead-id="<?= $lead['ID'] ?>"
                            id="check_<?= $lead['ID'] ?>"
                            <?= $lead['UF_CHECKED'] === "1" ? 'checked' : '' ?>>
                        <label class="form-check-label" for="check_<?= $lead['ID'] ?>"></label>
                    </div>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>