<?php
require_once dirname(__DIR__, 2).'/classes/NtcrAdminController.php';
class AdminNtCreatorRewardsRequestsController extends NtcrAdminController
{
    public function postProcess(){if(Tools::isSubmit('transitionNtcrRequest'))try{NtcrRequestService::transition((int)Tools::getValue('id_request'),Tools::getValue('to_status'),(int)$this->context->employee->id,(int)$this->context->shop->id,Tools::getValue('public_note'),Tools::getValue('private_note'));$this->confirmations[]='Talep durumu güncellendi.';}catch(Exception $e){$this->errors[]=$e->getMessage();}parent::postProcess();}
    public function initContent()
    {
        parent::initContent();
        $db=Db::getInstance();
        $rows=$db->executeS('SELECT r.*,p.handle,COALESCE(rv.status,\'\') reservation_status FROM `'._DB_PREFIX_.'ntcr_request` r INNER JOIN `'._DB_PREFIX_.'ntcr_publisher` p ON p.id_publisher=r.id_publisher LEFT JOIN `'._DB_PREFIX_.'ntcr_reservation` rv ON rv.id_request=r.id_request WHERE r.id_shop='.(int)$this->context->shop->id.' ORDER BY (r.status=\'pending\') DESC,r.id_request DESC');
        $typeLabels=array('gift'=>'Hediye desteği','explore'=>'Keşfet desteği','cash'=>'Nakit talebi');
        $statusLabels=array('pending'=>'Onay bekliyor','approved'=>'Onaylandı','preparing'=>'Hazırlanıyor','shipped'=>'Gönderildi','delivered'=>'Teslim edildi','scheduled'=>'Planlandı','processing'=>'İşleniyor','completed'=>'Tamamlandı','review'=>'İnceleniyor','failed'=>'Başarısız','payment_pending'=>'Ödeme bekliyor','paid'=>'Ödendi','rejected'=>'Reddedildi','cancelled'=>'İptal edildi');
        $statusClasses=array('pending'=>'warning','approved'=>'success','preparing'=>'info','shipped'=>'info','delivered'=>'success','scheduled'=>'info','processing'=>'info','completed'=>'success','review'=>'warning','failed'=>'danger','payment_pending'=>'warning','paid'=>'success','rejected'=>'danger','cancelled'=>'default');
        $pendingCount=0;$pendingPoints=0;$reservedPoints=0;
        foreach($rows as &$row){
            $snapshot=json_decode($row['snapshot_json'],true);if(!is_array($snapshot))$snapshot=array();
            $row['request_name']=isset($snapshot['name'])&&trim($snapshot['name'])!==''?$snapshot['name']:$typeLabels[$row['type']];
            $row['type_label']=isset($typeLabels[$row['type']])?$typeLabels[$row['type']]:$row['type'];
            $row['status_label']=isset($statusLabels[$row['status']])?$statusLabels[$row['status']]:$row['status'];
            $row['status_class']=isset($statusClasses[$row['status']])?$statusClasses[$row['status']]:'default';
            $row['is_manual']=strpos($row['request_no'],'NTCR-MAN-')===0;
            $row['reservation_label']=$row['reservation_status']==='held'?'Talebe ayrıldı':($row['reservation_status']==='spent'?'Puan kullanıldı':($row['reservation_status']==='released'?'Puan iade edildi':'Puan ayrılmadı'));
            $row['allowed_transitions']=NtcrRequestService::allowedTransitions($row['type'],$row['status']);
            if($row['status']==='pending'){$pendingCount++;$pendingPoints+=(int)$row['points'];}
            if($row['reservation_status']==='held')$reservedPoints+=(int)$row['points'];
        }unset($row);
        $this->context->smarty->assign(array('ntcr_requests'=>$rows,'ntcr_status_labels'=>$statusLabels,'ntcr_pending_count'=>$pendingCount,'ntcr_pending_points'=>$pendingPoints,'ntcr_reserved_points'=>$reservedPoints));
        $this->content=$this->context->smarty->fetch(_PS_MODULE_DIR_.'ntcreatorrewards/views/templates/admin/requests.tpl');
        $this->context->smarty->assign('content',$this->content);
    }
}
