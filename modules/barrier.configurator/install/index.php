<?php
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\IO\Directory;

Loc::loadMessages(__FILE__);

class barrier_configurator extends CModule
{
    /**
     * Small helper holding last copy error message for diagnostics
     * @var string|null
     */
    private $lastCopyError = null;
    /** @var string */
    private $debugLog = '';

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';
        
        $this->MODULE_ID = 'barrier.configurator';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('BARRIER_CONFIGURATOR_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('BARRIER_CONFIGURATOR_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('BARRIER_CONFIGURATOR_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('BARRIER_CONFIGURATOR_PARTNER_URI');
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        Loader::includeModule($this->MODULE_ID);

        $this->InstallFiles();
        $this->InstallEvents();
        $this->installOptions();
    }

    public function DoUninstall()
    {
        $this->UnInstallEvents();
        $this->UnInstallFiles();
        $this->uninstallOptions();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function InstallFiles()
    {
        try {
            // file used to log detailed installer copy errors on real servers
            $this->debugLog = sys_get_temp_dir() . '/barrier_installer.log';
            @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "InstallFiles started\n", FILE_APPEND);
            // copy a single named component directory from module -> local components
            $componentName = 'barrier.configurator';
            $sourceComponentDir = __DIR__ . '/../components/' . $componentName;
            $componentsRoot = $_SERVER['DOCUMENT_ROOT'] . '/local/components';
            $targetComponentDir = $componentsRoot . '/' . $componentName;
            
            // Проверяем существование исходного компонента
            if (!is_dir($sourceComponentDir)) {
                $msg = "Исходный компонент не найден: " . $sourceComponentDir;
                $GLOBALS['APPLICATION']->ThrowException($msg);
                @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $msg . "\n", FILE_APPEND);
                return false;
            }

            // Создаем корень local/components если нужно
            if (!is_dir($componentsRoot)) {
                if (!CheckDirPath($componentsRoot)) {
                    $msg = "Не удалось создать директорию компонентов: " . $componentsRoot;
                    $GLOBALS['APPLICATION']->ThrowException($msg);
                    @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $msg . "\n", FILE_APPEND);
                    return false;
                }
            }

            // Проверяем запись в целевой папке
            if (!is_writable($componentsRoot)) {
                $msg = "Нет прав на запись в директорию компонентов: " . $componentsRoot;
                $GLOBALS['APPLICATION']->ThrowException($msg);
                @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $msg . "\n", FILE_APPEND);
                return false;
            }
            
            // Pre-compute list of existing immediate entries in the target component (if any)
            $existing = null;
            if (is_dir($targetComponentDir)) {
                $existing = array_values(array_diff(scandir($targetComponentDir), ['.', '..']));
            }

            // Prefer native CopyDirFiles (Bitrix) if available — it sometimes handles Bitrix-specific cases.
            // Fall back to the internal recursive copier if CopyDirFiles isn't present or fails.
            if (!is_dir($targetComponentDir)) {
                // target does not exist -> try CopyDirFiles first
                $copied = false;
                if (function_exists('CopyDirFiles')) {
                    $copied = CopyDirFiles($sourceComponentDir, $targetComponentDir, true, true);
                }

                if (!$copied) {
                    // fallback to recursive copier
                    if (!$this->copyDirectoryRecursive($sourceComponentDir, $targetComponentDir)) {
                        $err = $this->lastCopyError ?: 'Не удалось скопировать компонент в ' . $targetComponentDir;
                        // include paths & permissions to aid debugging
                        $err .= '\nSource: ' . $sourceComponentDir . '\nDestination: ' . $targetComponentDir . '\nIs writable(destination parent): ' . (is_writable(dirname($targetComponentDir)) ? 'yes' : 'no');
                        $GLOBALS['APPLICATION']->ThrowException($err);
                        @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $err . "\n", FILE_APPEND);
                        return false;
                    }
                }
            } else {
                // destination exists — selectively copy only entries that already exist in the target (safer)
                if (!empty($existing)) {
                    // try native copy for selected entries when available
                    $selectedOk = true;
                    if (function_exists('CopyDirFiles')) {
                        // CopyDirFiles will copy full tree; to avoid overwriting unrelated entries we copy only per-entry
                        foreach ($existing as $entry) {
                            $s = rtrim($sourceComponentDir, '/') . '/' . $entry;
                            $d = rtrim($targetComponentDir, '/') . '/' . $entry;
                            if (is_dir($s)) {
                                $selectedOk = $selectedOk && CopyDirFiles($s, $d, true, true);
                            } elseif (is_file($s)) {
                                if (!is_dir(dirname($d))) CheckDirPath(dirname($d));
                                $selectedOk = $selectedOk && @copy($s, $d);
                            }
                        }
                    } else {
                        $selectedOk = $this->copySelectedEntries($sourceComponentDir, $targetComponentDir, $existing);
                    }

                    if (!$selectedOk) {
                        // fallback to helper which will set $this->lastCopyError
                        if (!$this->copySelectedEntries($sourceComponentDir, $targetComponentDir, $existing)) {
                            $err = $this->lastCopyError ?: 'Ошибка при обновлении файлов компонента: ' . $targetComponentDir;
                            $err .= '\nSource: ' . $sourceComponentDir . '\nDestination: ' . $targetComponentDir;
                            $GLOBALS['APPLICATION']->ThrowException($err);
                            @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $err . "\n", FILE_APPEND);
                            return false;
                        }
                    }
                } else {
                    // target exists but seems empty -> copy everything
                    // try native CopyDirFiles first
                    $fullOk = true;
                    if (function_exists('CopyDirFiles')) {
                        $fullOk = CopyDirFiles($sourceComponentDir, $targetComponentDir, true, true);
                    }
                    if (!$fullOk) {
                        if (!$this->copyDirectoryRecursive($sourceComponentDir, $targetComponentDir)) {
                            $err = $this->lastCopyError ?: 'Ошибка при обновлении файлов компонента: ' . $targetComponentDir;
                            $err .= '\nSource: ' . $sourceComponentDir . '\nDestination: ' . $targetComponentDir;
                            $GLOBALS['APPLICATION']->ThrowException($err);
                            return false;
                        }
                    }
                }
            }
            
            // Проверяем, что компонент скопировался в local/components
            if (!is_dir($targetComponentDir . '/form')) {
                $msg = "Компонент не был скопирован. Проверьте права доступа.";
                $GLOBALS['APPLICATION']->ThrowException($msg);
                @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $msg . "\n", FILE_APPEND);
                return false;
            }

            // Also try to copy into /bitrix/components for systems that expect components there
            $bitrixRoot = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/components';
            $bitrixTarget = $bitrixRoot . '/' . $componentName;

            // create bitrix/components root if needed
            if (!is_dir($bitrixRoot)) {
                CheckDirPath($bitrixRoot);
            }

            // only copy if source exists and target writable/creatable
            if (is_dir($bitrixRoot) && is_writable(dirname($bitrixTarget))) {
                if (!is_dir($bitrixTarget)) {
                    if (!empty($existing)) {
                        if (!$this->copySelectedEntries($sourceComponentDir, $bitrixTarget, $existing)) {
                            $msg = 'Не удалось скопировать компонент (selective) в ' . $bitrixTarget;
                            $GLOBALS['APPLICATION']->ThrowException($msg);
                            @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "WARNING: " . $msg . "\n", FILE_APPEND);
                        }
                    } else {
                        if (!$this->copyDirectoryRecursive($sourceComponentDir, $bitrixTarget)) {
                            // non-fatal: just warn, don't abort installation
                            $msg = 'Не удалось скопировать компонент в ' . $bitrixTarget;
                            $GLOBALS['APPLICATION']->ThrowException($msg);
                            @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "WARNING: " . $msg . "\n", FILE_APPEND);
                        }
                    }
                } else {
                    // try to overwrite existing
                        if (!empty($existing)) {
                            if (!$this->copySelectedEntries($sourceComponentDir, $bitrixTarget, $existing)) {
                                $msg = 'Ошибка при обновлении файлов компонента в ' . $bitrixTarget;
                                $GLOBALS['APPLICATION']->ThrowException($msg);
                                @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $msg . "\n", FILE_APPEND);
                            }
                        } else {
                            if (!$this->copyDirectoryRecursive($sourceComponentDir, $bitrixTarget)) {
                                $msg = 'Ошибка при обновлении файлов компонента в ' . $bitrixTarget;
                                $GLOBALS['APPLICATION']->ThrowException($msg);
                                @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "ERROR: " . $msg . "\n", FILE_APPEND);
                            }
                    }
                }
            } else {
                // if bitrix/components isn't writable we just warn; don't fail install
                if (!is_dir($bitrixRoot)) {
                    // best-effort attempt was made above; no-op
                }
            }
            
            return true;
        } catch (Exception $e) {
            $msg = "Исключение при установке файлов: " . $e->getMessage();
            $GLOBALS['APPLICATION']->ThrowException($msg);
            @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "EXCEPTION: " . $msg . "\n", FILE_APPEND);
            return false;
        }
    }
    
    /**
     * Рекурсивное копирование директории
     */
    private function copyDirectoryRecursive($source, $destination)
    {
        // create destination path
        if (!is_dir($destination)) {
            if (!CheckDirPath($destination)) {
                return false;
            }
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $subPathName = $iterator->getSubPathName();
            $targetPath = rtrim($destination, '/') . '/' . $subPathName;

            if ($item->isDir()) {
                if (!is_dir($targetPath)) {
                    if (!CheckDirPath($targetPath)) {
                        return false;
                    }
                }
            } else {
                // ensure parent directory exists
                $parent = dirname($targetPath);
                if (!is_dir($parent)) {
                    if (!CheckDirPath($parent)) {
                        $this->lastCopyError = 'Не удалось создать директорию: ' . $parent;
                        @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "mkdir fail: " . $this->lastCopyError . "\n", FILE_APPEND);
                        return false;
                    }
                }

                if (!@copy($item->getRealPath(), $targetPath)) {
                    $msgErr = error_get_last()['message'] ?? 'unknown';
                    $this->lastCopyError = 'Не удалось скопировать файл: ' . $item->getRealPath() . ' -> ' . $targetPath . ' (' . $msgErr . ')';
                    @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "copy fail: " . $this->lastCopyError . "\n", FILE_APPEND);
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Copy only selected entries (files/directories) from source component into destination component.
     * Returns true if all requested copies succeeded, false otherwise (and $this->lastCopyError will contain message).
     *
     * @param string $source
     * @param string $destination
     * @param array $entries immediate child names to copy
     * @return bool
     */
    private function copySelectedEntries(string $source, string $destination, array $entries): bool
    {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') continue;

            $srcPath = rtrim($source, '/') . '/' . $entry;
            $dstPath = rtrim($destination, '/') . '/' . $entry;

            if (!file_exists($srcPath)) {
                // nothing to copy from module; skip
                continue;
            }

            if (is_dir($srcPath)) {
                if (!$this->copyDirectoryRecursive($srcPath, $dstPath)) {
                    $this->lastCopyError = 'Не удалось скопировать директорию: ' . $srcPath . ' -> ' . $dstPath;
                    @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "dir copy fail: " . $this->lastCopyError . "\n", FILE_APPEND);
                    return false;
                }
            } else {
                $parent = dirname($dstPath);
                if (!is_dir($parent)) {
                    if (!CheckDirPath($parent)) {
                        $this->lastCopyError = 'Не удалось создать директорию: ' . $parent;
                        @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "mkdir fail: " . $this->lastCopyError . "\n", FILE_APPEND);
                        return false;
                    }
                }
                if (!@copy($srcPath, $dstPath)) {
                    $msgErr = error_get_last()['message'] ?? 'unknown';
                    $this->lastCopyError = 'Не удалось скопировать файл: ' . $srcPath . ' -> ' . $dstPath . ' (' . $msgErr . ')';
                    @file_put_contents($this->debugLog, date('[Y-m-d H:i:s] ') . "copy fail: " . $this->lastCopyError . "\n", FILE_APPEND);
                    return false;
                }
            }
        }

        return true;
    }

    public function UnInstallFiles()
    {
        $componentPath = '/local/components/barrier.configurator';
        $absolutePath = $_SERVER['DOCUMENT_ROOT'] . $componentPath;
        
        if (Directory::isDirectoryExists($absolutePath)) {
            try {
                Directory::deleteDirectory($absolutePath);
            } catch (\Exception $e) {
                // Fallback: используем DeleteDirFilesEx если Directory::deleteDirectory не сработал
                DeleteDirFilesEx($componentPath . '/');
            }
        }

        // Also attempt to remove from /bitrix/components (best-effort)
        $bitrixComponentPath = '/bitrix/components/barrier.configurator';
        $absoluteBitrix = $_SERVER['DOCUMENT_ROOT'] . $bitrixComponentPath;
        if (Directory::isDirectoryExists($absoluteBitrix)) {
            try {
                Directory::deleteDirectory($absoluteBitrix);
            } catch (\Exception $e) {
                DeleteDirFilesEx($bitrixComponentPath . '/');
            }
        }
        
        return true;
    }

    public function InstallEvents()
    {
        $eventType = new CEventType;
        $eventType->Add([
            'LID' => 'ru',
            'EVENT_NAME' => 'BARRIER_CONSULTATION',
            'NAME' => 'Заявка на консультацию по шлагбауму',
            'DESCRIPTION' => '#NAME# - Имя
#EMAIL# - Email
#MESSAGE# - Сообщение
#RESULT_ID# - ID результата формы'
        ]);

        $eventMessage = new CEventMessage;
        $eventMessage->Add([
            'ACTIVE' => 'Y',
            'EVENT_NAME' => 'BARRIER_CONSULTATION',
            'LID' => SITE_ID,
            'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
            'EMAIL_TO' => '#DEFAULT_EMAIL_FROM#',
            'SUBJECT' => 'Заявка на консультацию по шлагбауму',
            'MESSAGE' => 'Новая заявка на консультацию

Имя: #NAME#
Email: #EMAIL#
ID результата: #RESULT_ID#

Сообщение:
#MESSAGE#',
            'BODY_TYPE' => 'text'
        ]);
    }

    public function UnInstallEvents()
    {
        $dbEventMessages = CEventMessage::GetList('', '', ['EVENT_NAME' => 'BARRIER_CONSULTATION']);
        while ($arEventMessage = $dbEventMessages->Fetch()) {
            CEventMessage::Delete($arEventMessage['ID']);
        }

        CEventType::Delete('BARRIER_CONSULTATION');
    }

    private function installOptions(): void
    {
        if (!Loader::includeModule($this->MODULE_ID) || !class_exists(\BarrierConfigurator\BarrierFormHandler::class)) {
            return;
        }

        foreach (\BarrierConfigurator\BarrierFormHandler::getDefaultOptions() as $key => $value) {
            Option::set($this->MODULE_ID, $key, (string)$value);
        }
    }

    private function uninstallOptions(): void
    {
        Option::delete($this->MODULE_ID);
    }
}
