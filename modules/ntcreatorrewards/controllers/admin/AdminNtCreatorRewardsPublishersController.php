<?php
require_once dirname(__DIR__, 2).'/classes/NtcrAdminController.php';
class AdminNtCreatorRewardsPublishersController extends NtcrAdminController
{
    public function postProcess()
    {
        NtcrInstaller::ensurePublisherFlags();NtcrInstaller::ensureActivitySchema();
        if(Tools::isSubmit('verifyPublisher')){$id=(int)(Tools::getValue('verifyPublisher')?:Tools::getValue('id_publisher'));$shop=(int)$this->context->shop->id;$p=Db::getInstance()->getRow('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.$id.' AND id_shop='.$shop);if(!$p||!$p['pending_handle'])$this->errors[]='Doğrulanacak kayıt bulunamadı.';else try{$creator=trim((string)Tools::getValue('creator_id'));if(!Db::getInstance()->update('ntcr_publisher',array('handle'=>pSQL($p['pending_handle']),'pending_handle'=>null,'creator_id'=>$creator===''?null:pSQL($creator),'status'=>'verified','date_upd'=>date('Y-m-d H:i:s')),'id_publisher='.$id))throw new RuntimeException('Yayıncı doğrulanamadı.');$this->showClaimResult(NtcrService::claimHistoricalRows($id,$shop,(int)$this->context->employee->id),'Yayıncı doğrulandı; ');}catch(Exception $e){$this->errors[]=$e->getMessage();}}
        if(Tools::isSubmit('claimPublisher'))try{$this->showClaimResult(NtcrService::claimHistoricalRows((int)(Tools::getValue('claimPublisher')?:Tools::getValue('id_publisher')),(int)$this->context->shop->id,(int)$this->context->employee->id),'');}catch(Exception $e){$this->errors[]=$e->getMessage();}
        if(Tools::isSubmit('bindSourceIdentity'))try{$this->showClaimResult(NtcrService::bindSourceIdentity((int)Tools::getValue('id_publisher'),(int)Tools::getValue('id_batch'),(int)Tools::getValue('source_row_no'),(int)$this->context->shop->id,(int)$this->context->employee->id),'Rapor kimliği kaydedildi; ');}catch(Exception $e){$this->errors[]=$e->getMessage();}
        if(Tools::isSubmit('toggleCashAllowed')){$id=(int)Tools::getValue('id_publisher');Db::getInstance()->execute('UPDATE `'._DB_PREFIX_.'ntcr_publisher` SET cash_allowed=1-cash_allowed,date_upd=NOW() WHERE id_publisher='.$id.' AND id_shop='.(int)$this->context->shop->id);$this->confirmations[]='Nakit çekim izni değiştirildi.';}
        if(Tools::isSubmit('setManualIncentive'))try{$claimed=(int)Tools::getValue('claimed')===1;NtcrIncentiveService::setManualClaim((int)Tools::getValue('id_publisher'),(string)Tools::getValue('reward_key'),$claimed,(int)$this->context->shop->id,(int)$this->context->employee->id);$this->confirmations[]=$claimed?'Hediye geçmişte verildi olarak işaretlendi.':'Manuel teslimat işareti kaldırıldı; hediye yeniden açıldı.';}catch(Exception $e){$this->errors[]=$e->getMessage();}
        if(Tools::isSubmit('setPeriodCovered'))try{$covered=(int)Tools::getValue('covered')===1;NtcrService::setPeriodCovered((int)Tools::getValue('id_publisher'),trim((string)Tools::getValue('period')),$covered,(int)$this->context->shop->id,(int)$this->context->employee->id);$this->confirmations[]=$covered?'Dönem zorunlu hediyeyle karşılandı; bu dönemin puanı kapatıldı.':'Dönem kapatma kaydı kaldırıldı; onaylı rapor varsa puan yeniden hesaplandı.';}catch(Exception $e){$this->errors[]=$e->getMessage();}
        if(Tools::isSubmit('adjustPublisherPoints'))try{$this->adjustPublisherPoints();}catch(Exception $e){$this->errors[]=$e->getMessage();}
        if(Tools::isSubmit('toggleManager')){
            $id=(int)Tools::getValue('id_publisher');$shop=(int)$this->context->shop->id;$db=Db::getInstance();$db->execute('START TRANSACTION');
            try{
                // getRow()/getValue() append LIMIT 1 after the query and would
                // produce the invalid MySQL sequence "FOR UPDATE LIMIT 1".
                $publisherRows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.$id.' AND id_shop='.$shop.' LIMIT 1 FOR UPDATE');
                $p=$publisherRows?$publisherRows[0]:false;
                if(!$p)throw new RuntimeException('Yayıncı bulunamadı.');
                $manager=empty($p['is_manager']);
                $walletRows=$db->executeS('SELECT available_points,reserved_points FROM `'._DB_PREFIX_.'ntcr_wallet` WHERE id_publisher='.$id.' LIMIT 1 FOR UPDATE');
                $wallet=$walletRows?$walletRows[0]:array('available_points'=>0,'reserved_points'=>0);
                $reserved=(int)$wallet['reserved_points'];
                $bonusRows=$db->executeS('SELECT reserved_points FROM `'._DB_PREFIX_.'ntcr_activity_bonus` WHERE id_publisher='.$id.' FOR UPDATE');
                foreach($bonusRows as $bonusRow)$reserved+=(int)$bonusRow['reserved_points'];
                if($manager&&$reserved>0)throw new RuntimeException('Açık bir ödül talebi bulunduğu için önce talebi sonuçlandırın.');
                $available=(int)$wallet['available_points'];
                if($manager&&$available!==0)$db->insert('ntcr_ledger',array('id_shop'=>$shop,'id_publisher'=>$id,'type'=>'manager_lock','points'=>-$available,'idempotency_key'=>'manager-lock:'.$id.':'.time(),'description'=>'Menajer hesabı puan kapatma','id_employee'=>(int)$this->context->employee->id,'date_add'=>date('Y-m-d H:i:s')));
                $db->update('ntcr_publisher',array('is_manager'=>$manager?1:0,'cash_allowed'=>$manager?0:(int)$p['cash_allowed'],'date_upd'=>date('Y-m-d H:i:s')),'id_publisher='.$id);
                if($manager){
                    $db->execute('UPDATE `'._DB_PREFIX_.'ntcr_wallet` SET available_points=0,reserved_points=0,date_upd=NOW() WHERE id_publisher='.$id);
                    $db->execute('UPDATE `'._DB_PREFIX_.'ntcr_activity_bonus` SET available_points=0,reserved_points=0,date_upd=NOW() WHERE id_publisher='.$id);
                    $db->execute('UPDATE `'._DB_PREFIX_.'ntcr_period_entitlement` SET net_points=0,date_upd=NOW() WHERE id_publisher='.$id);
                    $db->execute("UPDATE `"._DB_PREFIX_."ntcr_source_row` SET validation_status='manager',validation_message='Menajer hesabı; puan hesaplaması kapalı.',target_points=0 WHERE id_publisher=".$id);
                }else{
                    $db->execute("UPDATE `"._DB_PREFIX_."ntcr_source_row` SET validation_status='ready',validation_message='' WHERE id_publisher=".$id." AND validation_status='manager'");
                }
                $db->execute('COMMIT');$this->confirmations[]=$manager?'Yayıncı menajer olarak işaretlendi; puan kullanımı kapatıldı.':'Menajer işareti kaldırıldı.';
            }catch(Exception $e){$db->execute('ROLLBACK');$this->errors[]=$e->getMessage();}
        }
        parent::postProcess();
    }
    private function adjustPublisherPoints()
    {
        $publisher=(int)Tools::getValue('id_publisher');$points=(int)Tools::getValue('points_delta');$reason=trim((string)Tools::getValue('points_reason'));$shop=(int)$this->context->shop->id;$employee=(int)$this->context->employee->id;
        if($points===0)throw new RuntimeException('Eklenecek veya düşülecek puan sıfır olamaz.');
        if(abs($points)>100000000)throw new RuntimeException('Tek işlemde en fazla 100.000.000 puan düzeltilebilir.');
        if(Tools::strlen($reason)<5)throw new RuntimeException('Puan düzeltmesi için en az 5 karakterlik açıklama yazın.');
        $db=Db::getInstance();$db->execute('START TRANSACTION');
        try{
            $publisherRows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.$publisher.' AND id_shop='.$shop.' LIMIT 1 FOR UPDATE');$row=$publisherRows?$publisherRows[0]:false;
            if(!$row)throw new RuntimeException('Yayıncı bulunamadı.');
            if(!empty($row['is_manager']))throw new RuntimeException('Menajer hesaplarında puan kullanımı kapalıdır.');
            if(empty($row['rewards_active']))throw new RuntimeException('Ödül erişimi kapalı yayıncıya puan eklenemez.');
            $db->execute('INSERT IGNORE INTO `'._DB_PREFIX_.'ntcr_wallet` (id_publisher,available_points,reserved_points,debt_points,date_upd) VALUES ('.$publisher.',0,0,0,NOW())');
            $walletRows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_wallet` WHERE id_publisher='.$publisher.' LIMIT 1 FOR UPDATE');$wallet=$walletRows?$walletRows[0]:false;$before=(int)$wallet['available_points'];$after=$before+$points;
            if($after<0)throw new RuntimeException('Bu işlem kullanılabilir puanı sıfırın altına düşürür.');
            if(!$db->execute('UPDATE `'._DB_PREFIX_.'ntcr_wallet` SET available_points='.$after.',date_upd=NOW() WHERE id_publisher='.$publisher))throw new RuntimeException('Yayıncı bakiyesi güncellenemedi.');
            $description=Tools::substr('Manuel puan düzeltmesi: '.$reason,0,255);$key='manual-points:'.$shop.':'.$publisher.':'.$employee.':'.bin2hex(random_bytes(8));
            if(!$db->insert('ntcr_ledger',array('id_shop'=>$shop,'id_publisher'=>$publisher,'type'=>'manual_adjustment','points'=>$points,'idempotency_key'=>pSQL($key),'reference_type'=>'admin','reference_id'=>$employee,'description'=>pSQL($description),'id_employee'=>$employee,'date_add'=>date('Y-m-d H:i:s'))))throw new RuntimeException('Puan hareketi kaydedilemedi.');
            if(!$db->insert('ntcr_audit',array('id_shop'=>$shop,'actor_type'=>'employee','actor_id'=>$employee,'action'=>'manual_points_adjusted','entity_type'=>'publisher','entity_id'=>$publisher,'payload_json'=>json_encode(array('points'=>$points,'before'=>$before,'after'=>$after,'reason'=>$reason),JSON_UNESCAPED_UNICODE),'date_add'=>date('Y-m-d H:i:s'))))throw new RuntimeException('Yönetici işlem kaydı oluşturulamadı.');
            $db->execute('COMMIT');$this->confirmations[]='Manuel puan düzeltmesi kaydedildi. Yeni kullanılabilir bakiye: '.number_format($after,0,',','.').' puan.';
        }catch(Exception $e){$db->execute('ROLLBACK');throw $e;}
    }
    private function showClaimResult($result,$prefix){$this->confirmations[]=$prefix.$result['linked'].' rapor satırı bağlandı, '.$result['activated'].' dönem puanı aktifleştirildi, '.$result['pending'].' dönem rapor onayı bekliyor.';}
    public function initContent(){NtcrInstaller::ensurePublisherFlags();NtcrInstaller::ensurePublisherAliasSchema();NtcrInstaller::ensureActivitySchema();NtcrInstaller::ensurePeriodOverrideSchema();NtcrIncentiveService::ensureSchema();parent::initContent();$db=Db::getInstance();$shop=(int)$this->context->shop->id;$rows=$db->executeS('SELECT p.*,c.firstname,c.lastname,c.email,COALESCE(w.available_points,0) available_points,COALESCE(w.reserved_points,0) reserved_points FROM `'._DB_PREFIX_.'ntcr_publisher` p LEFT JOIN `'._DB_PREFIX_.'customer` c ON c.id_customer=p.id_customer LEFT JOIN `'._DB_PREFIX_.'ntcr_wallet` w ON w.id_publisher=p.id_publisher WHERE p.id_shop='.$shop.' ORDER BY p.id_publisher DESC');$claimRows=$db->executeS('SELECT id_publisher,reward_key,mode FROM `'._DB_PREFIX_.'ntcr_incentive_claim` WHERE id_shop='.$shop);$claims=array();foreach($claimRows as $claim)$claims[(int)$claim['id_publisher']][$claim['reward_key']]=$claim['mode'];$overrideRows=$db->executeS('SELECT id_publisher,period FROM `'._DB_PREFIX_.'ntcr_period_override` WHERE id_shop='.$shop.' ORDER BY period DESC');$overrides=array();foreach($overrideRows as $override)$overrides[(int)$override['id_publisher']][]=$override['period'];$latest=(int)$db->getValue('SELECT MAX(id_batch) FROM `'._DB_PREFIX_.'ntcr_batch` WHERE id_shop='.$shop);$unmatched=$latest?$db->executeS('SELECT r.*,r.id_batch AS form_batch_id,r.source_row_no AS form_source_row_no FROM `'._DB_PREFIX_.'ntcr_source_row` r LEFT JOIN `'._DB_PREFIX_.'ntcr_publisher` p ON p.id_publisher=r.id_publisher AND p.id_shop='.$shop." AND p.status='verified' WHERE r.id_batch=".$latest.' AND (r.id_publisher IS NULL OR p.id_publisher IS NULL) ORDER BY r.nickname,r.handle LIMIT 250'):array();$this->context->smarty->assign(array('ntcr_publishers'=>$rows,'ntcr_unmatched_rows'=>$unmatched,'ntcr_latest_batch'=>$latest,'ntcr_incentive_defs'=>NtcrIncentiveService::definitions(),'ntcr_incentive_claims'=>$claims,'ntcr_period_overrides'=>$overrides));$template=_PS_MODULE_DIR_.'ntcreatorrewards/views/templates/admin/publishers.tpl';if(method_exists($this->context->smarty,'clearCompiledTemplate'))$this->context->smarty->clearCompiledTemplate($template);$this->content=$this->context->smarty->fetch($template);$this->context->smarty->assign('content',$this->content);}
}
