<?php
if (!defined('_PS_VERSION_')) { exit; }

require_once __DIR__.'/classes/NtcrInstaller.php';
require_once __DIR__.'/classes/NtcrHandle.php';
require_once __DIR__.'/classes/NtcrDecimal.php';
require_once __DIR__.'/classes/NtcrXlsxReader.php';
require_once __DIR__.'/classes/NtcrService.php';
require_once __DIR__.'/classes/NtcrRequestService.php';
require_once __DIR__.'/classes/NtcrIncentiveService.php';
require_once __DIR__.'/classes/NtcrLicenseClient.php';
require_once __DIR__.'/classes/NtcrAdminController.php';

class NtCreatorRewards extends Module
{
    const VERSION = '1.5.22';
    public function __construct()
    {
        $this->name='ntcreatorrewards'; $this->tab='administration'; $this->version=self::VERSION;
        $this->author='NetwoTürk'; $this->bootstrap=true; $this->need_instance=0;
        $this->controllers=array('rewards');
        parent::__construct();
        if(Module::isInstalled($this->name)&&method_exists($this,'isRegisteredInHook')){
            if(!$this->isRegisteredInHook('displayBackOfficeHeader'))$this->registerHook('displayBackOfficeHeader');
            if(!$this->isRegisteredInHook('actionAdminControllerSetMedia'))$this->registerHook('actionAdminControllerSetMedia');
        }
        $this->displayName='Influencer Ajans – Yayıncı Ödül Sistemi';
        $this->description='TikTok aylık performans raporlarını puana dönüştürür ve yayıncı ödül taleplerini yönetir.';
        $this->ps_versions_compliancy=array('min'=>'8.2.0','max'=>'8.99.99');
    }
    public function install()
    {
        return parent::install() && NtcrInstaller::install($this)
            && $this->registerHook('displayCustomerAccount')
            && $this->registerHook('displayMyAccountBlock')
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('displayBackOfficeHeader')
            && $this->registerHook('actionAdminControllerSetMedia');
    }
    public function uninstall() { return NtcrInstaller::uninstall($this) && parent::uninstall(); }
    public function getContent()
    {
        $this->registerHook('displayBackOfficeHeader');
        $this->registerHook('actionAdminControllerSetMedia');
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminNtCreatorRewards'));
    }
    public function hookDisplayCustomerAccount()
    {
        if($this->context->customer->isLogged()){$p=NtcrService::publisherForCustomer((int)$this->context->customer->id,(int)$this->context->shop->id);if($p&&isset($p['rewards_active'])&&!$p['rewards_active'])return '';}
        $this->context->smarty->assign('ntcr_url',$this->context->link->getModuleLink($this->name,'rewards'));
        return $this->display(__FILE__,'views/templates/hook/account-link.tpl');
    }
    public function hookDisplayMyAccountBlock($p) { return $this->hookDisplayCustomerAccount($p); }
    public function hookActionFrontControllerSetMedia()
    {
        if ($this->context->controller instanceof NtcreatorrewardsRewardsModuleFrontController) {
            // Use a neutral asset name: some browser filters block paths containing "rewards" + "front.css".
            $this->context->controller->registerStylesheet('ntcr-ui','modules/'.$this->name.'/views/css/ui.css',array('version'=>$this->version));
            $this->context->controller->registerJavascript('ntcr-front','modules/'.$this->name.'/views/js/front.js',array('position'=>'bottom','version'=>$this->version));
        }
    }
    public function hookDisplayBackOfficeHeader()
    {
        if(!$this->context->employee||!(int)$this->context->employee->id)return '';
        $this->context->smarty->assign(array('ntcr_admin_requests_url'=>$this->context->link->getAdminLink('AdminNtCreatorRewardsRequests'),'ntcr_admin_asset_base'=>$this->_path));
        return $this->display(__FILE__,'views/templates/hook/admin-notification-link.tpl');
    }
    public function hookActionAdminControllerSetMedia()
    {
        if(!$this->context->employee||!(int)$this->context->employee->id)return;
        $this->context->controller->addJS($this->_path.'views/js/admin-notification-link.js?v='.$this->version);
        Media::addJsDef(array('ntcrAdminRequestsUrl'=>$this->context->link->getAdminLink('AdminNtCreatorRewardsRequests')));
    }
}
