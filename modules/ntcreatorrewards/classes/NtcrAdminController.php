<?php
abstract class NtcrAdminController extends ModuleAdminController
{
    public function __construct(){parent::__construct();$this->bootstrap=true;}
    public function setMedia($isNewTheme=false){parent::setMedia($isNewTheme);$this->addJS(_MODULE_DIR_.'ntcreatorrewards/views/js/admin.js');}
    public function initContent()
    {
        parent::initContent();
        $items=array(
            'AdminNtCreatorRewards'=>'Gösterge Paneli',
            'AdminNtCreatorRewardsImport'=>'Rapor Aktarımı',
            'AdminNtCreatorRewardsPublishers'=>'Yayıncılar',
            'AdminNtCreatorRewardsCatalog'=>'Ödül Kataloğu',
            'AdminNtCreatorRewardsRequests'=>'Talepler',
            'AdminNtCreatorRewardsReports'=>'PDF Raporları',
            'AdminNtCreatorRewardsLicense'=>'Lisans',
        );
        $nav=array();$current=get_class($this);
        foreach($items as $controller=>$label)$nav[]=array('label'=>$label,'url'=>$this->context->link->getAdminLink($controller),'active'=>$controller===$current);
        $this->context->smarty->assign('ntcr_admin_nav',$nav);
    }
}
