<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_5_21($module){return $module->registerHook('displayBackOfficeHeader')&&$module->registerHook('actionAdminControllerSetMedia');}
