<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_3_0($module)
{
    return Db::getInstance()->execute("CREATE TABLE IF NOT EXISTS `"._DB_PREFIX_."ntcr_incentive_claim` (`id_claim` BIGINT UNSIGNED AUTO_INCREMENT,`id_shop` INT UNSIGNED NOT NULL,`id_publisher` INT UNSIGNED NOT NULL,`reward_key` VARCHAR(32) NOT NULL,`mode` ENUM('performance','points') NOT NULL,`id_request` BIGINT UNSIGNED NOT NULL,`date_add` DATETIME NOT NULL,PRIMARY KEY(`id_claim`),UNIQUE KEY `uq_reward`(`id_publisher`,`reward_key`),UNIQUE KEY `uq_request`(`id_request`),KEY `idx_shop`(`id_shop`,`date_add`)) ENGINE="._MYSQL_ENGINE_." DEFAULT CHARSET=utf8mb4");
}
