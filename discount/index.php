<?php

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!$USER->IsAuthorized()) {
    LocalRedirect('/auth/?backurl=%2Fdiscount%2F');
}

header('Cache-Control: private, no-store');
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

$APPLICATION->SetTitle('Получение скидки');
$APPLICATION->IncludeComponent('office:discount', '', []);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
