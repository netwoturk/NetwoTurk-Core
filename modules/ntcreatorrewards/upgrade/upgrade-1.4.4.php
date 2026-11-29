<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_4_4($module)
{
    $column=Db::getInstance()->executeS("SHOW COLUMNS FROM `"._DB_PREFIX_."ntcr_publisher` LIKE 'rewards_active'");
    return $column || Db::getInstance()->execute("ALTER TABLE `"._DB_PREFIX_."ntcr_publisher` ADD `rewards_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_manager`");
}
