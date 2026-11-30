<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_5_13($module)
{
    NtcrIncentiveService::ensureSchema();
    return true;
}
