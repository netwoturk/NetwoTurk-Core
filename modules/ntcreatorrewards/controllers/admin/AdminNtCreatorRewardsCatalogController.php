<?php
require_once dirname(__DIR__, 2).'/classes/NtcrAdminController.php';
class AdminNtCreatorRewardsCatalogController extends NtcrAdminController
{
    private function uploadCatalogImage()
    {
        if (empty($_FILES['image']['tmp_name'])) return null;
        $file=$_FILES['image'];
        if (!empty($file['error'])) throw new RuntimeException('Görsel yüklenemedi.');
        if ((int)$file['size']>2097152) throw new RuntimeException('Görsel en fazla 2 MB olabilir.');
        $info=@getimagesize($file['tmp_name']);
        $types=array(IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp');
        if (!$info||!isset($types[$info[2]])) throw new RuntimeException('Yalnızca JPG, PNG veya WebP görsel yükleyin.');
        $dir=_PS_MODULE_DIR_.'ntcreatorrewards/views/img/catalog/';
        if (!is_dir($dir)&&!@mkdir($dir,0755,true)) throw new RuntimeException('Görsel klasörü oluşturulamadı.');
        $name=sha1_file($file['tmp_name']).'-'.time().'.'.$types[$info[2]];
        if (!move_uploaded_file($file['tmp_name'],$dir.$name)) throw new RuntimeException('Görsel kaydedilemedi.');
        return $name;
    }
    public function postProcess()
    {
        NtcrInstaller::ensureCatalogSchema();
        if (Tools::isSubmit('saveNtcrCatalog')) try {
            $type=Tools::getValue('type');
            if (!in_array($type,array('gift','explore'),true)) throw new RuntimeException('Tür geçersiz.');
            $name=trim(Tools::getValue('name'));$points=(int)Tools::getValue('points');
            if ($name===''||$points<1) throw new RuntimeException('Ad ve puan zorunludur.');
            $stock=Tools::getValue('stock');$image=$this->uploadCatalogImage();
            Db::getInstance()->insert('ntcr_catalog',array('id_shop'=>(int)$this->context->shop->id,'type'=>$type,'name'=>pSQL($name),'description'=>pSQL(Tools::getValue('description'),true),'points'=>$points,'coin_amount'=>$type==='gift'?max(0,(int)Tools::getValue('coin_amount')):null,'image'=>$image?pSQL($image):null,'stock'=>$stock===''?null:(int)$stock,'service_scope'=>pSQL(Tools::getValue('service_scope'),true),'min_notice_hours'=>(int)Tools::getValue('min_notice_hours',24),'slot_capacity'=>max(1,(int)Tools::getValue('slot_capacity',1)),'active'=>1,'date_add'=>date('Y-m-d H:i:s'),'date_upd'=>date('Y-m-d H:i:s')));
            $this->confirmations[]='Katalog öğesi eklendi.';
        } catch(Exception $e) {$this->errors[]=$e->getMessage();}
        if (Tools::isSubmit('toggleNtcrCatalog')) {$id=(int)Tools::getValue('id_catalog');Db::getInstance()->execute('UPDATE `'._DB_PREFIX_.'ntcr_catalog` SET active=1-active,date_upd=NOW() WHERE id_catalog='.$id.' AND id_shop='.(int)$this->context->shop->id);$this->confirmations[]='Katalog durumu değiştirildi.';}
        if (Tools::isSubmit('updateNtcrCatalog')) {$id=(int)Tools::getValue('id_catalog');$points=max(1,(int)Tools::getValue('points'));$coin=max(0,(int)Tools::getValue('coin_amount'));Db::getInstance()->update('ntcr_catalog',array('points'=>$points,'coin_amount'=>$coin,'stock'=>Tools::getValue('stock')===''?null:max(0,(int)Tools::getValue('stock')),'date_upd'=>date('Y-m-d H:i:s')),'id_catalog='.$id.' AND id_shop='.(int)$this->context->shop->id);$this->confirmations[]='Ödül bilgileri güncellendi.';}
        parent::postProcess();
    }
    public function initContent()
    {
        parent::initContent();NtcrInstaller::ensureCatalogSchema();NtcrInstaller::seedGiftCatalog((int)$this->context->shop->id);
        $rows=Db::getInstance()->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_catalog` WHERE id_shop='.(int)$this->context->shop->id.' ORDER BY type,position,id_catalog DESC');
        $this->context->smarty->assign(array('ntcr_catalog'=>$rows,'ntcr_catalog_image_base'=>_MODULE_DIR_.'ntcreatorrewards/views/img/catalog/'));
        $this->content=$this->context->smarty->fetch(_PS_MODULE_DIR_.'ntcreatorrewards/views/templates/admin/catalog.tpl');$this->context->smarty->assign('content',$this->content);
    }
}
