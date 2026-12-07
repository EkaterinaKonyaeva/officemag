<?php

\Bitrix\Main\Loader::registerAutoLoadClasses('office.discount', [
    \OfficeMag\Service\DiscountService::class => 'lib/Service/DiscountService.php',
    \OfficeMag\Orm\Tables\DiscountTable::class => 'lib/Orm/Tables/DiscountTable.php',
]);
