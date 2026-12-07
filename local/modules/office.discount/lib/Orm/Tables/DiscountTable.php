<?php

declare(strict_types=1);

namespace OfficeMag\Orm\Tables;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\Validators\RangeValidator;
use Bitrix\Main\ORM\Fields\Validators\RegExpValidator;

final class DiscountTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'office_mag_discount';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))->configurePrimary()->configureAutocomplete(),
            (new IntegerField('USER_ID'))->configureRequired(),
            (new StringField('CODE'))->configureRequired()
                ->addValidator(new RegExpValidator('/\A[0-9A-F]{32}\z/')),
            (new IntegerField('PERCENT_VALUE'))->configureRequired()
                ->addValidator(new RangeValidator(1, 50)),
            (new IntegerField('ISSUED_AT'))->configureRequired(),
        ];
    }
}
