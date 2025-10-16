<?php
date_default_timezone_set('Asia/Yekaterinburg');

\CModule::IncludeModule('dev.site');

require_once($_SERVER["DOCUMENT_ROOT"]."/local/modules/dev.site/lib/Handlers/Iblock.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/local/modules/dev.site/lib/Agents/Iblock.php");

AddEventHandler("iblock", "OnAfterIBlockElementAdd", ["Only\\Site\\Handlers\\Iblock", "addLog"]);
AddEventHandler("iblock", "OnAfterIBlockElementUpdate", ["Only\\Site\\Handlers\\Iblock", "addLog"]);