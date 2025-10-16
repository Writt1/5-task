<?php

namespace Only\Site\Handlers;

use CIBlock;
use CIBlockElement;
use CIBlockSection;


class Iblock
{
    public static function addLog(&$arFields)
    {
        $iblockCode = 'LOG';

        $res = CIBlock::GetList([], ['CODE' => $iblockCode])->Fetch();
        if (!$res || empty($res['ID'])) return;
        $iblockId = (int)$res['ID'];

        if ((int)$arFields['IBLOCK_ID'] === $iblockId) return;

        $elExist = CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, 'NAME' => $arFields['ID']],
            false
        )->Fetch();

        if (!$elExist) {
            $srcIblockId = (int)$arFields['IBLOCK_ID'];
            $srcIblock = CIBlock::GetByID($srcIblockId)->Fetch();

            $sectionName = $srcIblock['NAME'] ?: 'unknown';

            $sectionCode = !empty($srcIblock['CODE']) ? $srcIblock['CODE'] : 'iblock_'.$srcIblockId;

            $sectExist = CIBlockSection::GetList(
                [],
                ['IBLOCK_ID' => $iblockId, 'CODE' => $sectionCode],
                false
            )->Fetch();

            if (!$sectExist) {
                $bs = new CIBlockSection;

                $sectId = $bs->Add([
                    "ACTIVE" => 'Y',
                    "IBLOCK_ID" => $iblockId,
                    "NAME" => $sectionName,
                    "CODE" => $sectionCode
                ]);
            } else {
                $sectId = $sectExist['ID'];
            }

            if (!empty($arFields['IBLOCK_SECTION'])) {
                $sectionPath = [];
                $sectionId = is_array($arFields['IBLOCK_SECTION']) ? $arFields['IBLOCK_SECTION'][0] : $arFields['IBLOCK_SECTION'];

                $path = [];
                while ($sectionId) {
                    $section = CIBlockSection::GetByID($sectionId)->Fetch();
                    if (!$section) break;
                    array_unshift($path, $section['NAME']);
                    $sectionId = (int)$section['IBLOCK_SECTION_ID'];
                }

                $previewText = $srcIblock['NAME'] . ' -> ' . implode(' -> ', $path) . ' -> ' . $arFields['NAME'];
            } else {
                $previewText = $srcIblock['NAME'] . ' -> ' . $arFields['NAME'];
            }

            $newEl = new CIBlockElement;

            $newEl->Add([
                "IBLOCK_SECTION_ID" => $sectId,
                "IBLOCK_ID" => $iblockId,
                "NAME" => $arFields['ID'],
                "DATE_ACTIVE_FROM" => ConvertTimeStamp(time(), "FULL"),
                "PREVIEW_TEXT" => $previewText
            ]);
        } else {
            $el = CIBlockElement::GetList(
                [],
                ['IBLOCK_ID' => $iblockId, 'NAME' => $arFields['ID']],
                false
            )->Fetch();

            $elUpd = new CIBlockElement;
            $elUpd->Update($el['ID'], [
                "DATE_ACTIVE_FROM" => ConvertTimeStamp(time(), "FULL")
            ]);
        }
    }

    function OnBeforeIBlockElementAddHandler(&$arFields)
    {
        $iQuality = 95;
        $iWidth = 1000;
        $iHeight = 1000;
        /*
         * Получаем пользовательские свойства
         */
        $dbIblockProps = \Bitrix\Iblock\PropertyTable::getList(array(
            'select' => array('*'),
            'filter' => array('IBLOCK_ID' => $arFields['IBLOCK_ID'])
        ));
        /*
         * Выбираем только свойства типа ФАЙЛ (F)
         */
        $arUserFields = [];
        while ($arIblockProps = $dbIblockProps->Fetch()) {
            if ($arIblockProps['PROPERTY_TYPE'] == 'F') {
                $arUserFields[] = $arIblockProps['ID'];
            }
        }
        /*
         * Перебираем и масштабируем изображения
         */
        foreach ($arUserFields as $iFieldId) {
            foreach ($arFields['PROPERTY_VALUES'][$iFieldId] as &$file) {
                if (!empty($file['VALUE']['tmp_name'])) {
                    $sTempName = $file['VALUE']['tmp_name'] . '_temp';
                    $res = \CAllFile::ResizeImageFile(
                        $file['VALUE']['tmp_name'],
                        $sTempName,
                        array("width" => $iWidth, "height" => $iHeight),
                        BX_RESIZE_IMAGE_PROPORTIONAL_ALT,
                        false,
                        $iQuality);
                    if ($res) {
                        rename($sTempName, $file['VALUE']['tmp_name']);
                    }
                }
            }
        }

        if ($arFields['CODE'] == 'brochures') {
            $RU_IBLOCK_ID = \Only\Site\Helpers\IBlock::getIblockID('DOCUMENTS', 'CONTENT_RU');
            $EN_IBLOCK_ID = \Only\Site\Helpers\IBlock::getIblockID('DOCUMENTS', 'CONTENT_EN');
            if ($arFields['IBLOCK_ID'] == $RU_IBLOCK_ID || $arFields['IBLOCK_ID'] == $EN_IBLOCK_ID) {
                \CModule::IncludeModule('iblock');
                $arFiles = [];
                foreach ($arFields['PROPERTY_VALUES'] as $id => &$arValues) {
                    $arProp = \CIBlockProperty::GetByID($id, $arFields['IBLOCK_ID'])->Fetch();
                    if ($arProp['PROPERTY_TYPE'] == 'F' && $arProp['CODE'] == 'FILE') {
                        $key_index = 0;
                        while (isset($arValues['n' . $key_index])) {
                            $arFiles[] = $arValues['n' . $key_index++];
                        }
                    } elseif ($arProp['PROPERTY_TYPE'] == 'L' && $arProp['CODE'] == 'OTHER_LANG' && $arValues[0]['VALUE']) {
                        $arValues[0]['VALUE'] = null;
                        if (!empty($arFiles)) {
                            $OTHER_IBLOCK_ID = $RU_IBLOCK_ID == $arFields['IBLOCK_ID'] ? $EN_IBLOCK_ID : $RU_IBLOCK_ID;
                            $arOtherElement = \CIBlockElement::GetList([],
                                [
                                    'IBLOCK_ID' => $OTHER_IBLOCK_ID,
                                    'CODE' => $arFields['CODE']
                                ], false, false, ['ID'])
                                ->Fetch();
                            if ($arOtherElement) {
                                /** @noinspection PhpDynamicAsStaticMethodCallInspection */
                                \CIBlockElement::SetPropertyValues($arOtherElement['ID'], $OTHER_IBLOCK_ID, $arFiles, 'FILE');
                            }
                        }
                    } elseif ($arProp['PROPERTY_TYPE'] == 'E') {
                        $elementIds = [];
                        foreach ($arValues as &$arValue) {
                            if ($arValue['VALUE']) {
                                $elementIds[] = $arValue['VALUE'];
                                $arValue['VALUE'] = null;
                            }
                        }
                        if (!empty($arFiles && !empty($elementIds))) {
                            $rsElement = \CIBlockElement::GetList([],
                                [
                                    'IBLOCK_ID' => \Only\Site\Helpers\IBlock::getIblockID('PRODUCTS', 'CATALOG_' . $RU_IBLOCK_ID == $arFields['IBLOCK_ID'] ? '_RU' : '_EN'),
                                    'ID' => $elementIds
                                ], false, false, ['ID', 'IBLOCK_ID', 'NAME']);
                            while ($arElement = $rsElement->Fetch()) {
                                /** @noinspection PhpDynamicAsStaticMethodCallInspection */
                                \CIBlockElement::SetPropertyValues($arElement['ID'], $arElement['IBLOCK_ID'], $arFiles, 'FILE');
                            }
                        }
                    }
                }
            }
        }
    }

}