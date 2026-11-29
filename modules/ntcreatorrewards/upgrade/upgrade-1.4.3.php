<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_4_3($module)
{
    $column=Db::getInstance()->executeS("SHOW COLUMNS FROM `"._DB_PREFIX_."ntcr_publisher` LIKE 'is_manager'");
    return $column || Db::getInstance()->execute("ALTER TABLE `"._DB_PREFIX_."ntcr_publisher` ADD `is_manager` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cash_allowed`");
}
