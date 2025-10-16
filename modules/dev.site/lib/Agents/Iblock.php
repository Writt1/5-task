<?php

namespace Only\Site\Agents;

use CIBlock;
use CIBlockElement;


class Iblock
{
    public static function clearOldLogs()
    {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return '\\Only\\Site\\Agents\\Iblock::clearOldLogs();';
        }

        $iblockCode = 'LOG';

        $getId = CIBlock::GetList([], ['CODE' => $iblockCode, 'CHECK_PERMISSIONS' => 'N'])->Fetch();
        if (!$getId || empty($getId['ID'])) return '\\Only\\Site\\Agents\\Iblock::clearOldLogs();';

        $iblockId = (int)$getId['ID'];

        $listEl = CIBlockElement::GetList(
            ['DATE_ACTIVE_FROM' => 'DESC'],
            ['IBLOCK_ID' => $iblockId],
            false,
            false,
            ['ID']
        );

        $keep = 10;
        $count = 0;

        while ($el = $listEl->Fetch()) {
            $count++;
            if ($count > $keep) {
                CIBlockElement::Delete($el['ID']);
            }
        }

        return '\\Only\\Site\\Agents\\Iblock::clearOldLogs();';
    }

    public static function example()
    {
        global $DB;
        if (\Bitrix\Main\Loader::includeModule('iblock')) {
            $iblockId = \Only\Site\Helpers\IBlock::getIblockID('QUARRIES_SEARCH', 'SYSTEM');
            $format = $DB->DateFormatToPHP(\CLang::GetDateFormat('SHORT'));
            $rsLogs = \CIBlockElement::GetList(['TIMESTAMP_X' => 'ASC'], [
                'IBLOCK_ID' => $iblockId,
                '<TIMESTAMP_X' => date($format, strtotime('-1 months')),
            ], false, false, ['ID', 'IBLOCK_ID']);
            while ($arLog = $rsLogs->Fetch()) {
                \CIBlockElement::Delete($arLog['ID']);
            }
        }
        return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
    }
}