<?php

namespace BarrierConfigurator;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\SystemException;
use Bitrix\Main\Text\Encoding;
use CEvent;
use CFormAnswer;
use CFormField;
use CFormResult;
use Bitrix\Main\Diag\Debug;

class BarrierFormHandler
{
    public const MODULE_ID = 'barrier.configurator';

    public const DEFAULT_FORM_ID = 87;
    public const DEFAULT_EVENT_NAME = 'BARRIER_CONSULTATION';

    public const OPTION_FORM_ID = 'form_id';
    public const OPTION_EVENT_NAME = 'event_name';
    public const OPTION_NAME_FIELD = 'name_field';
    public const OPTION_EMAIL_FIELD = 'email_field';
    public const OPTION_MESSAGE_FIELD = 'message_field';

    /**
     * Основная точка входа: валидация, сохранение и отправка письма.
     *
     * @param array $data    Payload от фронтенда
     * @param array $options Переопределение настроек (formId, eventName, fieldMap)
     */
    public static function process(array $data, array $options = []): array
    {
        $options = self::prepareOptions($options);

        try {
            self::validatePayload($data);

            $name = trim((string)($data['name'] ?? ''));
            $email = trim((string)$data['email']);
            $message = trim((string)$data['message']);
            $barrierParams = $data['barrier_params'] ?? [];

            $fullMessage = self::formatBarrierMessage($message, $barrierParams);

            $resultId = self::saveToBitrixForm(
                $options['formId'],
                $options['fieldMap'],
                $name,
                $email,
                $fullMessage
            );

            if ($options['sendMail'] ?? true) {
                self::sendEvent(
                    $options['eventName'],
                    $name,
                    $email,
                    $fullMessage,
                    $resultId
                );
            }

            return [
                'success' => true,
                'data' => [
                    'result_id' => $resultId,
                    'message' => $fullMessage,
                ],
            ];
        } catch (\Throwable $throwable) {
            return [
                'success' => false,
                'error' => $throwable->getMessage(),
            ];
        }
    }

    /**
     * Возвращает набор опций модуля по умолчанию.
     */
    public static function getDefaultOptions(): array
    {
        return [
            self::OPTION_FORM_ID => self::DEFAULT_FORM_ID,
            self::OPTION_EVENT_NAME => self::DEFAULT_EVENT_NAME,
            self::OPTION_NAME_FIELD => 'form_text_1143',
            self::OPTION_EMAIL_FIELD => 'form_email_1146',
            self::OPTION_MESSAGE_FIELD => 'form_textarea_1146',
        ];
    }

    private static function prepareOptions(array $overrides): array
    {
        $stored = self::getDefaultOptions();

        foreach ($stored as $key => $value) {
            $stored[$key] = Option::get(self::MODULE_ID, $key, (string)$value);
        }

        $fieldMap = [
            'NAME' => $stored[self::OPTION_NAME_FIELD],
            'EMAIL' => $stored[self::OPTION_EMAIL_FIELD],
            'MESSAGE' => $stored[self::OPTION_MESSAGE_FIELD],
        ];

        $overridesFieldMap = $overrides['fieldMap'] ?? [];

        return [
            'formId' => isset($overrides['formId'])
                ? (int)$overrides['formId']
                : (int)$stored[self::OPTION_FORM_ID],
            'eventName' => trim((string)($overrides['eventName'] ?? $stored[self::OPTION_EVENT_NAME])),
            'fieldMap' => array_merge($fieldMap, $overridesFieldMap),
            'sendMail' => array_key_exists('sendMail', $overrides)
                ? (bool)$overrides['sendMail']
                : true,
        ];
    }

    private static function validatePayload(array $data): void
    {
        $email = trim((string)($data['email'] ?? ''));
        $message = trim((string)($data['message'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new SystemException('Некорректный email');
        }

        if (!self::isLatinEmail($email)) {
            throw new SystemException('Email должен содержать только латинские символы');
        }

        if ($message === '') {
            throw new SystemException('Сообщение обязательно для заполнения');
        }
    }

    private static function isLatinEmail(string $email): bool
    {
        return (bool)preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $email);
    }

    private static function formatBarrierMessage(string $userMessage, array $params): string
    {
        $details = [];

        if (!empty($params['design'])) {
            $designLabel = $params['design'] === 'standard' ? 'Стандарт' : 'Премиум';
            $details[] = 'Дизайн: ' . $designLabel;
        }

        if (!empty($params['length'])) {
            $details[] = 'Длина шлагбаума: ' . $params['length'] . ' м';
        }

        if (!empty($params['width'])) {
            $details[] = 'Ширина проезда: ' . $params['width'] . ' м';
        }

        if (!empty($params['conditions']) && is_array($params['conditions'])) {
            $details[] = 'Особые условия: ' . implode(', ', $params['conditions']);
        }

        if (!empty($params['boom_type'])) {
            $details[] = 'Тип стрелы: ' . $params['boom_type'];
        }

        $messageParts = [];
        if ($userMessage !== '') {
            $messageParts[] = 'Сообщение от пользователя: ' . $userMessage;
        }

        if (!empty($details)) {
            $messageParts[] = $details ? implode(', ', $details) : '';
        }

        return implode(', ', array_filter($messageParts, static function($item) { return $item !== null && $item !== ''; }));
    }

    private static function saveToBitrixForm(int $formId, array $fieldMap, string $name, string $email, string $message): int
    {
        if (!Loader::includeModule('form')) {
            throw new SystemException('Модуль form не установлен');
        }

        global $APPLICATION;
        if ($APPLICATION) {
            $APPLICATION->ResetException();
        }

        $fields = self::buildFieldValues($formId, $fieldMap, $name, $email, $message);
        $resultId = CFormResult::Add($formId, $fields, 'N', 'Y');
        Debug::dumpToFile($fields, "fields", "custom_log.txt");
        Debug::dumpToFile($formId, "formId", "custom_log.txt");

        if (!$resultId) {
            $errorMessage = 'Не удалось сохранить результат формы';
            if ($APPLICATION) {
                $exception = $APPLICATION->GetException();
                if ($exception) {
                    $errorMessage .= ': ' . $exception->GetString();
                } elseif (!empty($APPLICATION->LAST_ERROR)) {
                    $errorMessage .= ': ' . $APPLICATION->LAST_ERROR;
                }
            }

            error_log('BarrierFormHandler: ' . $errorMessage);
            error_log('BarrierFormHandler: formId=' . $formId);
            error_log('BarrierFormHandler: fields=' . print_r($fields, true));

            throw new SystemException($errorMessage);
        }

        return (int)$resultId;
    }

    private static function buildFieldValues(int $formId, array $fieldMap, string $name, string $email, string $message): array
    {
        $structure = self::getFormStructure($formId);
        $fields = [];

        $nameCode = self::resolveFieldCode($fieldMap['NAME'] ?? null, $structure, 'text');
        $emailCode = self::resolveFieldCode($fieldMap['EMAIL'] ?? null, $structure, 'text');
        $messageCode = self::resolveFieldCode($fieldMap['MESSAGE'] ?? null, $structure, 'textarea');

        if ($nameCode) {
            $fields[$nameCode] = $name;
        }

        if ($emailCode) {
            $fields[$emailCode] = $email;
        }

        if ($messageCode) {
            $fields[$messageCode] = $message;
        }

        if (empty($fields)) {
            throw new SystemException('Не удалось определить поля формы для сохранения данных');
        }

        return $fields;
    }

    private static function getFormStructure(int $formId): array
    {
        static $cache = [];

        if (isset($cache[$formId])) {
            return $cache[$formId];
        }

        $structure = [
            'answers' => [],
            'bySid' => [],
            'fallback' => [
                'text' => null,
                'textarea' => null,
            ],
        ];

        $rsFields = CFormField::GetList($formId, 'ALL', ['SORT' => 'ASC'], ['ACTIVE' => 'Y'], []);
        while ($field = $rsFields->Fetch()) {
            $structure['bySid'][$field['SID']] = $structure['bySid'][$field['SID']] ?? [];

            $rsAnswers = CFormAnswer::GetList(
                $field['ID'],
                'ASC',
                [],
                ['ACTIVE' => 'Y'],
                false
            );

            while ($answer = $rsAnswers->Fetch()) {
                $code = self::buildAnswerCode($answer);
                $structure['answers'][$answer['ID']] = [
                    'CODE' => $code,
                    'TYPE' => strtolower($answer['FIELD_TYPE']),
                    'SID' => $field['SID'],
                ];
                $structure['bySid'][$field['SID']][] = $code;

                $type = strtolower($answer['FIELD_TYPE']);
                if ($type === 'text' && !$structure['fallback']['text']) {
                    $structure['fallback']['text'] = $code;
                }
                if ($type === 'textarea' && !$structure['fallback']['textarea']) {
                    $structure['fallback']['textarea'] = $code;
                }
            }
        }

        return $cache[$formId] = $structure;
    }

    private static function resolveFieldCode($identifier, array $structure, string $fallbackType): ?string
    {
        if (is_string($identifier) && strpos($identifier, 'form_') === 0) {
            return $identifier;
        }

        if (is_numeric($identifier)) {
            return $structure['answers'][(int)$identifier]['CODE'] ?? null;
        }

        if (is_string($identifier) && $identifier !== '') {
            return $structure['bySid'][$identifier][0] ?? null;
        }

        return $structure['fallback'][$fallbackType] ?? null;
    }

    private static function buildAnswerCode(array $answer): string
    {
        $type = strtolower($answer['FIELD_TYPE']) ?: 'text';

        return 'form_' . $type . '_' . (int)$answer['ID'];
    }

    private static function sendEvent(string $eventName, string $name, string $email, string $message, int $resultId): void
    {
        if ($eventName === '') {
            return;
        }

        CEvent::Send(
            $eventName,
            SITE_ID,
            [
                'NAME' => $name,
                'EMAIL' => $email,
                'MESSAGE' => Encoding::convertEncodingToCurrent($message),
                'RESULT_ID' => $resultId,
            ]
        );
    }

    public static function getFormFieldsInfo(int $formId): string
    {
        if (!Loader::includeModule('form')) {
            return '';
        }

        $rsFields = CFormField::GetList($formId, 'ALL', ['SORT' => 'ASC'], [], []);
        $fields = [];
        while ($field = $rsFields->Fetch()) {
            $fields[] = $field['SID'] . ' (' . $field['FIELD_TYPE'] . ')';
        }

        return implode(', ', $fields);
    }
}
