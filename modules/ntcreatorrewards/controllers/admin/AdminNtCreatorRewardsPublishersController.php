<?php
class AdminNtCreatorRewardsPublishersController extends ModuleAdminController
{
    public function __construct(){parent::__construct();$this->bootstrap=true;}
    public function postProcess()
    {
        if(Tools::isSubmit('verifyPublisher')){$id=(int)Tools::getValue('id_publisher');$shop=(int)$this->context->shop->id;$p=Db::getInstance()->getRow('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.$id.' AND id_shop='.$shop);if(!$p||!$p['pending_handle'])$this->errors[]='Doğrulanacak kayıt bulunamadı.';else try{$creator=trim((string)Tools::getValue('creator_id'));if(!Db::getInstance()->update('ntcr_publisher',array('handle'=>pSQL($p['pending_handle']),'pending_handle'=>null,'creator_id'=>$creator===''?null:pSQL($creator),'status'=>'verified','date_upd'=>date('Y-m-d H:i:s')),'id_publisher='.$id))throw new RuntimeException('Yayıncı doğrulanamadı.');$this->showClaimResult(NtcrService::claimHistoricalRows($id,$shop,(int)$this->context->employee->id),'Yayıncı doğrulandı; ');}catch(Exception $e){$this->errors[]=$e->getMessage();}}
        if(Tools::isSubmit('claimPublisher'))try{$this->showClaimResult(NtcrService::claimHistoricalRows((int)Tools::getValue('id_publisher'),(int)$this->context->shop->id,(int)$this->context->employee->id),'');}catch(Exception $e){$this->errors[]=$e->getMessage();}
        if(Tools::isSubmit('toggleCashAllowed')){$id=(int)Tools::getValue('id_publisher');Db::getInstance()->execute('UPDATE `'._DB_PREFIX_.'ntcr_publisher` SET cash_allowed=1-cash_allowed,date_upd=NOW() WHERE id_publisher='.$id.' AND id_shop='.(int)$this->context->shop->id);$this->confirmations[]='Nakit çekim izni değiştirildi.';}
        parent::postProcess();
    }
    private function showClaimResult($result,$prefix){$this->confirmations[]=$prefix.$result['linked'].' rapor satırı bağlandı, '.$result['activated'].' dönem puanı aktifleştirildi, '.$result['pending'].' dönem rapor onayı bekliyor.';}
    public function initContent(){parent::initContent();$rows=Db::getInstance()->executeS('SELECT p.*,c.firstname,c.lastname,c.email FROM `'._DB_PREFIX_.'ntcr_publisher` p LEFT JOIN `'._DB_PREFIX_.'customer` c ON c.id_customer=p.id_customer WHERE p.id_shop='.(int)$this->context->shop->id.' ORDER BY p.id_publisher DESC');$this->context->smarty->assign('ntcr_publishers',$rows);$this->content=$this->context->smarty->fetch(_PS_MODULE_DIR_.'ntcreatorrewards/views/templates/admin/publishers.tpl');$this->context->smarty->assign('content',$this->content);}
}
