<?php

declare(strict_types=1);

namespace OfficeMag\Service;

use Bitrix\Main\SystemException;
use Bitrix\Main\UserTable;
use OfficeMag\Orm\Tables\DiscountTable;

final class DiscountService
{
    private const REUSE_SECONDS = 3600;
    private const VALID_SECONDS = 10800;

    /** @return array{CODE: string, PERCENT_VALUE: int} */
    public function issue(int $userId): array
    {
        $connection = DiscountTable::getEntity()->getConnection();
        $lockName = 'office_discount_user_' . $userId;
        if (!$connection->lock($lockName, 5)) {
            throw new SystemException('Could not lock discount issuance');
        }

        try {
            $user = UserTable::getByPrimary($userId, ['select' => ['ID']])->fetch();
            if (!$user) {
                throw new SystemException('Discount owner no longer exists');
            }

            $now = time();
            $discount = DiscountTable::getRow([
                'select' => ['CODE', 'PERCENT_VALUE'],
                'filter' => ['=USER_ID' => $userId, '>=ISSUED_AT' => $now - self::REUSE_SECONDS],
                'order' => ['ISSUED_AT' => 'DESC', 'ID' => 'DESC'],
            ]);

            if ($discount) {
                return ['CODE' => $discount['CODE'], 'PERCENT_VALUE' => (int) $discount['PERCENT_VALUE']];
            }

            $code = strtoupper(bin2hex(random_bytes(16)));
            $percent = random_int(1, 50);
            $result = DiscountTable::add([
                'USER_ID' => $userId,
                'CODE' => $code,
                'PERCENT_VALUE' => $percent,
                'ISSUED_AT' => $now,
            ]);
            if (!$result->isSuccess()) {
                throw new SystemException(implode('; ', $result->getErrorMessages()));
            }

            return ['CODE' => $code, 'PERCENT_VALUE' => $percent];
        } finally {
            $connection->unlock($lockName);
        }
    }

    public function check(int $userId, string $code): ?int
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/\A[0-9A-F]{32}\z/', $code)) {
            return null;
        }

        $discount = DiscountTable::getRow([
            'select' => ['PERCENT_VALUE'],
            'filter' => [
                '=USER_ID' => $userId,
                '=CODE' => $code,
                '>=ISSUED_AT' => time() - self::VALID_SECONDS,
            ],
        ]);

        return $discount ? (int) $discount['PERCENT_VALUE'] : null;
    }
}
