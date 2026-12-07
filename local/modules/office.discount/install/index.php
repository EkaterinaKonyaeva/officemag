<?php

use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlException;
use Bitrix\Main\ModuleManager;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

class office_discount extends CModule
{
    public $MODULE_ID = 'office.discount';
    public $MODULE_NAME = 'Скидки для интернет-магазина';
    public $MODULE_DESCRIPTION = 'Выдача и проверка персональных кодов скидки';
    public $PARTNER_NAME = 'Office-Mag';

    public function __construct()
    {
        require __DIR__ . '/version.php';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
    }

    public function DoInstall()
    {
        global $APPLICATION;

        if (!$this->InstallDB()) {
            $APPLICATION->ThrowException('Не удалось создать таблицу скидок. Проверьте права пользователя MySQL и журнал ошибок.');
            return false;
        }

        if (!$this->InstallFiles()) {
            $APPLICATION->ThrowException('Не удалось установить компонент office:discount. Проверьте права на запись в local/components.');
            return false;
        }

        if (!ModuleManager::isModuleInstalled($this->MODULE_ID)) {
            ModuleManager::registerModule($this->MODULE_ID);
        }
        return true;
    }

    public function InstallDB()
    {
        try {
            Application::getConnection()->queryExecute(<<<'SQL'
                CREATE TABLE IF NOT EXISTS office_mag_discount (
                    ID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    USER_ID INT UNSIGNED NOT NULL,
                    CODE CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                    PERCENT_VALUE TINYINT UNSIGNED NOT NULL,
                    ISSUED_AT BIGINT UNSIGNED NOT NULL,
                    PRIMARY KEY (ID),
                    UNIQUE KEY uq_discount_code (CODE),
                    KEY ix_discount_user_issued (USER_ID, ISSUED_AT, ID),
                    CONSTRAINT chk_discount_percent CHECK (PERCENT_VALUE BETWEEN 1 AND 50)
                ) ENGINE=InnoDB
                SQL);
        } catch (SqlException $error) {
            error_log('OfficeMag discount: ' . $error->getMessage());
            return false;
        }

        return true;
    }

    public function InstallFiles()
    {
        return CopyDirFiles(
            __DIR__ . '/components/office/discount',
            Application::getDocumentRoot() . '/local/components/office/discount',
            true,
            true
        );
    }

    public function DoUninstall()
    {
        global $APPLICATION;

        if (!$this->UnInstallDB()) {
            $APPLICATION->ThrowException('Не удалось удалить таблицу скидок. Проверьте права пользователя MySQL и журнал ошибок.');
            return false;
        }

        ModuleManager::unRegisterModule($this->MODULE_ID);
        return true;
    }

    public function UnInstallDB()
    {
        try {
            Application::getConnection()->queryExecute('DROP TABLE IF EXISTS office_mag_discount');
        } catch (SqlException $error) {
            error_log('OfficeMag discount: ' . $error->getMessage());
            return false;
        }

        return true;
    }
}
