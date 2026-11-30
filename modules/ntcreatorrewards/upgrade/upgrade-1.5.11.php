<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_5_11($module)
{
    if (!NtcrInstaller::ensurePeriodOverrideSchema()) return false;
    NtcrIncentiveService::ensureSchema();
    if (!Db::getInstance()->execute("UPDATE `"._DB_PREFIX_."ntcr_catalog` SET stock=NULL,date_upd=NOW() WHERE type='gift' AND description='Canlı yayın jeton desteği' AND stock=0")) return false;
    foreach (Shop::getShops(true, null, true) as $idShop) {
        if (!NtcrInstaller::seedGiftCatalog((int)$idShop)) return false;
    }
    return true;
}
