<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_2_1($module)
{
    return Db::getInstance()->execute("UPDATE `"._DB_PREFIX_."ntcr_catalog` SET type='explore',points=100000,min_notice_hours=24,date_upd=NOW() WHERE LOWER(name)='keşfet desteği'");
}
