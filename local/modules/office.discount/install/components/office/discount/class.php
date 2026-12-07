<?php

declare(strict_types=1);

use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlException;
use Bitrix\Main\Loader;
use Bitrix\Main\SystemException;
use Bitrix\Main\Web\Json;
use OfficeMag\Service\DiscountService;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

final class OfficeDiscountComponent extends CBitrixComponent
{
    private const SESSION_KEY = 'office_discount_results';

    public function executeComponent()
    {
        global $APPLICATION, $USER;

        if (!$USER->IsAuthorized()) {
            LocalRedirect('/auth/?backurl=%2Fdiscount%2F');
        }

        if (!Loader::includeModule('office.discount')) {
            ShowError('Установите модуль «Скидки для интернет-магазина» в административной панели.');
            return;
        }

        $application = Application::getInstance();
        $request = $application->getContext()->getRequest();
        $isAjax = $request->isPost() && $request->getHeader('X-Requested-With') === 'XMLHttpRequest';
        $session = $application->getSession();
        $userId = (int) $USER->GetID();
        $result = null;
        $issuedCode = null;
        $inputCode = '';
        $pendingResults = $session->get(self::SESSION_KEY) ?? [];

        if ($request->isPost()) {
            $action = $request->getPost('discount_action');
            $postedCode = $request->getPost('discount_code');
            $inputCode = is_string($postedCode) ? substr(trim($postedCode), 0, 32) : '';

            $sessionToken = $request->getPost('sessid');
            if (!is_string($sessionToken) || !hash_equals(bitrix_sessid(), $sessionToken)) {
                http_response_code(403);
                $result = 'Сессия истекла. Повторите действие.';
            } else {
                $service = new DiscountService();

                try {
                    if ($action === 'issue') {
                        $discount = $service->issue($userId);
                        $issuedCode = $discount['CODE'];
                        $result = 'Ваша скидка — ' . $discount['PERCENT_VALUE'] . '%';
                    } elseif ($action === 'check') {
                        $percent = $service->check($userId, is_string($postedCode) ? $postedCode : '');
                        $result = $percent === null ? 'Скидка недоступна' : "Ваша скидка — {$percent}%";
                    }

                    if ($result !== null && !$isAjax) {
                        $resultId = bin2hex(random_bytes(16));
                        $pendingResults[$resultId] = [$userId, $result, $issuedCode, $inputCode];
                        $session->set(self::SESSION_KEY, array_slice($pendingResults, -8, null, true));
                        LocalRedirect('/discount/?result=' . $resultId, false, '303 See Other');
                    }
                } catch (SqlException | SystemException $error) {
                    error_log('OfficeMag discount database error: ' . $error::class);
                    http_response_code(503);
                    $result = 'Сервис скидок временно недоступен. Попробуйте позже.';
                }
            }
        } elseif ($request->getRequestMethod() === 'GET') {
            $resultId = $request->getQuery('result');
            if (is_string($resultId) && isset($pendingResults[$resultId])) {
                [$ownerId, $message, $code, $input] = $pendingResults[$resultId];
                unset($pendingResults[$resultId]);
                $session->set(self::SESSION_KEY, $pendingResults);
                if ($ownerId === $userId) {
                    [$result, $issuedCode, $inputCode] = [$message, $code, $input];
                }
            }
        }

        if ($isAjax) {
            $APPLICATION->RestartBuffer();
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: private, no-store');
            echo Json::encode(['message' => $result, 'code' => $issuedCode]);
            exit;
        }

        $this->arResult = [
            'MESSAGE' => $result,
            'ISSUED_CODE' => $issuedCode,
            'INPUT_CODE' => $inputCode,
        ];
        $this->IncludeComponentTemplate();
    }
}
