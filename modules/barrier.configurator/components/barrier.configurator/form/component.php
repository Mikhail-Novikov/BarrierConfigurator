<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/modules/barrier.configurator/lib/BarrierFormHandler.php';

use BarrierConfigurator\BarrierFormHandler;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Component\ParameterSigner;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\Encoding;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

Loc::loadMessages(__FILE__);

$moduleId = 'barrier.configurator';

if (!Loader::includeModule($moduleId)) {
    ShowError(Loc::getMessage('BARRIER_CONFIG_COMPONENT_MODULE_ERROR'));
    return;
}

class BarrierConfiguratorFormComponent extends CBitrixComponent implements Controllerable
{
    public function onPrepareComponentParams($params)
    {
        $defaults = $this->getModuleDefaults();

        $params['FORM_ID'] = (int)($params['FORM_ID'] ?? $defaults['FORM_ID']);
        $params['EVENT_NAME'] = trim((string)($params['EVENT_NAME'] ?? $defaults['EVENT_NAME']));
        $params['NAME_FIELD_CODE'] = trim((string)($params['NAME_FIELD_CODE'] ?? $defaults['NAME_FIELD_CODE']));
        $params['EMAIL_FIELD_CODE'] = trim((string)($params['EMAIL_FIELD_CODE'] ?? $defaults['EMAIL_FIELD_CODE']));
        $params['MESSAGE_FIELD_CODE'] = trim((string)($params['MESSAGE_FIELD_CODE'] ?? $defaults['MESSAGE_FIELD_CODE']));

        return $params;
    }

    public function executeComponent()
    {
        $this->arResult['COMPONENT_NAME'] = $this->getName();
        $this->arResult['SIGNED_PARAMETERS'] = $this->buildSignedParameters();

        $this->IncludeComponentTemplate();
    }

    public function configureActions(): array
    {
        return [
            'sendConsultation' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
        ];
    }

    public function sendConsultationAction(array $payload = []): array
    {
        if (!Loader::includeModule(BarrierFormHandler::MODULE_ID)) {
            $error = Loc::getMessage('BARRIER_CONFIG_COMPONENT_MODULE_ERROR') ?: 'Module barrier.configurator is not installed';
            $this->addError(new Error($error));

            return [
                'success' => false,
                'error' => $error,
            ];
        }

        $options = [
            'formId' => (int)$this->arParams['FORM_ID'],
            'eventName' => $this->arParams['EVENT_NAME'],
            'fieldMap' => [
                'NAME' => $this->arParams['NAME_FIELD_CODE'],
                'EMAIL' => $this->arParams['EMAIL_FIELD_CODE'],
                'MESSAGE' => $this->arParams['MESSAGE_FIELD_CODE'],
            ],
            'sendMail' => false,
        ];

        $result = BarrierFormHandler::process($payload, $options);

        if ($result['success'] ?? false) {
            $this->sendNotificationEmail($payload, $result);
        }

        if (!($result['success'] ?? false) && isset($result['error'])) {
            $this->addError(new Error($result['error']));
        }


        return $result;
    }

    protected function listKeysSignedParameters()
    {
        return [
            'FORM_ID',
            'EVENT_NAME',
            'NAME_FIELD_CODE',
            'EMAIL_FIELD_CODE',
            'MESSAGE_FIELD_CODE',
        ];
    }

    private function buildSignedParameters(): string
    {
        $signer = new ParameterSigner();

        return $signer->signParameters($this->getName(), $this->arParams);
    }

    private function getModuleDefaults(): array
    {
        $defaults = BarrierFormHandler::getDefaultOptions();

        return [
            'FORM_ID' => (int)Option::get(BarrierFormHandler::MODULE_ID, BarrierFormHandler::OPTION_FORM_ID, $defaults[BarrierFormHandler::OPTION_FORM_ID]),
            'EVENT_NAME' => Option::get(BarrierFormHandler::MODULE_ID, BarrierFormHandler::OPTION_EVENT_NAME, $defaults[BarrierFormHandler::OPTION_EVENT_NAME]),
            'NAME_FIELD_CODE' => Option::get(BarrierFormHandler::MODULE_ID, BarrierFormHandler::OPTION_NAME_FIELD, $defaults[BarrierFormHandler::OPTION_NAME_FIELD]),
            'EMAIL_FIELD_CODE' => Option::get(BarrierFormHandler::MODULE_ID, BarrierFormHandler::OPTION_EMAIL_FIELD, $defaults[BarrierFormHandler::OPTION_EMAIL_FIELD]),
            'MESSAGE_FIELD_CODE' => Option::get(BarrierFormHandler::MODULE_ID, BarrierFormHandler::OPTION_MESSAGE_FIELD, $defaults[BarrierFormHandler::OPTION_MESSAGE_FIELD]),
        ];
    }

    /**
     * Отправляет письмо после успешной отправки заявки.
     */
    private function sendNotificationEmail(array $payload, array $result): void
    {
        $eventName = trim((string)$this->arParams['EVENT_NAME']);
        if ($eventName === '') {
            return;
        }

        $message = (string)($result['data']['message'] ?? $payload['message'] ?? '');
        $fields = [
            'NAME' => trim((string)($payload['name'] ?? '')),
            'EMAIL' => trim((string)($payload['email'] ?? '')),
            'MESSAGE' => Encoding::convertEncodingToCurrent($message),
            'RESULT_ID' => (int)($result['data']['result_id'] ?? 0),
        ];

        \CEvent::SendImmediate(
            $eventName,
            SITE_ID,
            $fields,
            'Y',
        );
    }
}
