<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$arComponentParameters = [
    'GROUPS' => [
        'FORM_SETTINGS' => [
            'NAME' => Loc::getMessage('BARRIER_CONFIG_FORM_SETTINGS'),
        ],
    ],
    'PARAMETERS' => [
        'FORM_ID' => [
            'PARENT' => 'FORM_SETTINGS',
            'NAME' => Loc::getMessage('BARRIER_CONFIG_FORM_ID'),
            'TYPE' => 'STRING',
            'DEFAULT' => '87',
        ],
        'EVENT_NAME' => [
            'PARENT' => 'FORM_SETTINGS',
            'NAME' => Loc::getMessage('BARRIER_CONFIG_EVENT_NAME'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'BARRIER_CONSULTATION',
        ],
        'NAME_FIELD_CODE' => [
            'PARENT' => 'FORM_SETTINGS',
            'NAME' => Loc::getMessage('BARRIER_CONFIG_NAME_FIELD'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'form_text_1143',
        ],
        'EMAIL_FIELD_CODE' => [
            'PARENT' => 'FORM_SETTINGS',
            'NAME' => Loc::getMessage('BARRIER_CONFIG_EMAIL_FIELD'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'form_email_1146',
        ],
        'MESSAGE_FIELD_CODE' => [
            'PARENT' => 'FORM_SETTINGS',
            'NAME' => Loc::getMessage('BARRIER_CONFIG_MESSAGE_FIELD'),
            'TYPE' => 'STRING',
            'DEFAULT' => 'form_textarea_1146',
        ],
        'CACHE_TIME' => [
            'DEFAULT' => 0,
        ],
    ],
];

