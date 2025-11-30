<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/modules/barrier.configurator/lib/BarrierFormHandler.php';

use BarrierConfigurator\BarrierFormHandler;
use Bitrix\Main\Config\Option;
use Bitrix\Main\HttpApplication;
use Bitrix\Main\Localization\Loc;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

Loc::loadMessages(__FILE__);

$moduleId = 'barrier.configurator';
$request = HttpApplication::getInstance()->getContext()->getRequest();

if ($request->isPost() && check_bitrix_sessid()) {
    $data = [
        BarrierFormHandler::OPTION_FORM_ID => (int)$request->getPost('FORM_ID') ?: BarrierFormHandler::DEFAULT_FORM_ID,
        BarrierFormHandler::OPTION_EVENT_NAME => trim((string)$request->getPost('EVENT_NAME')) ?: BarrierFormHandler::DEFAULT_EVENT_NAME,
        BarrierFormHandler::OPTION_NAME_FIELD => trim((string)$request->getPost('NAME_FIELD_CODE')) ?: BarrierFormHandler::getDefaultOptions()[BarrierFormHandler::OPTION_NAME_FIELD],
        BarrierFormHandler::OPTION_EMAIL_FIELD => trim((string)$request->getPost('EMAIL_FIELD_CODE')) ?: BarrierFormHandler::getDefaultOptions()[BarrierFormHandler::OPTION_EMAIL_FIELD],
        BarrierFormHandler::OPTION_MESSAGE_FIELD => trim((string)$request->getPost('MESSAGE_FIELD_CODE')) ?: BarrierFormHandler::getDefaultOptions()[BarrierFormHandler::OPTION_MESSAGE_FIELD],
    ];

    foreach ($data as $key => $value) {
        Option::set($moduleId, $key, (string)$value);
    }
}

$defaults = BarrierFormHandler::getDefaultOptions();
$values = [
    'FORM_ID' => Option::get($moduleId, BarrierFormHandler::OPTION_FORM_ID, $defaults[BarrierFormHandler::OPTION_FORM_ID]),
    'EVENT_NAME' => Option::get($moduleId, BarrierFormHandler::OPTION_EVENT_NAME, $defaults[BarrierFormHandler::OPTION_EVENT_NAME]),
    'NAME_FIELD_CODE' => Option::get($moduleId, BarrierFormHandler::OPTION_NAME_FIELD, $defaults[BarrierFormHandler::OPTION_NAME_FIELD]),
    'EMAIL_FIELD_CODE' => Option::get($moduleId, BarrierFormHandler::OPTION_EMAIL_FIELD, $defaults[BarrierFormHandler::OPTION_EMAIL_FIELD]),
    'MESSAGE_FIELD_CODE' => Option::get($moduleId, BarrierFormHandler::OPTION_MESSAGE_FIELD, $defaults[BarrierFormHandler::OPTION_MESSAGE_FIELD]),
];

$tabs = [
    [
        'DIV' => 'barrier_configurator_settings',
        'TAB' => Loc::getMessage('BARRIER_CONFIG_OPTIONS_TAB_MAIN'),
        'TITLE' => Loc::getMessage('BARRIER_CONFIG_OPTIONS_TAB_MAIN'),
    ],
];

$tabControl = new CAdminTabControl('barrier_configurator_tab_control', $tabs);

?>
<form method="post" action="<?= htmlspecialcharsbx($request->getRequestedPage()) ?>">
    <?php
    echo bitrix_sessid_post();
    $tabControl->Begin();
    $tabControl->BeginNextTab();
    ?>
    <tr>
        <td width="40%"><?= Loc::getMessage('BARRIER_CONFIG_OPTIONS_FORM_ID') ?>:</td>
        <td width="60%">
            <input type="number" name="FORM_ID" value="<?= htmlspecialcharsbx($values['FORM_ID']) ?>" />
        </td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('BARRIER_CONFIG_OPTIONS_EVENT_NAME') ?>:</td>
        <td>
            <input type="text" name="EVENT_NAME" value="<?= htmlspecialcharsbx($values['EVENT_NAME']) ?>" />
        </td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('BARRIER_CONFIG_OPTIONS_NAME_FIELD') ?>:</td>
        <td>
            <input type="text" name="NAME_FIELD_CODE" value="<?= htmlspecialcharsbx($values['NAME_FIELD_CODE']) ?>" />
        </td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('BARRIER_CONFIG_OPTIONS_EMAIL_FIELD') ?>:</td>
        <td>
            <input type="text" name="EMAIL_FIELD_CODE" value="<?= htmlspecialcharsbx($values['EMAIL_FIELD_CODE']) ?>" />
        </td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('BARRIER_CONFIG_OPTIONS_MESSAGE_FIELD') ?>:</td>
        <td>
            <input type="text" name="MESSAGE_FIELD_CODE" value="<?= htmlspecialcharsbx($values['MESSAGE_FIELD_CODE']) ?>" />
        </td>
    </tr>
    <?php
    $tabControl->Buttons([
        'btnSave' => true,
        'btnApply' => false,
        'btnCancel' => true,
    ]);
    $tabControl->End();
    ?>
</form>

