<?php
class NtcrService
{
    public static function publisherForCustomer($idCustomer,$idShop)
    { NtcrInstaller::ensurePublisherFlags();return Db::getInstance()->getRow('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_customer='.(int)$idCustomer.' AND id_shop='.(int)$idShop); }
    public static function requestHandle($idCustomer,$idShop,$input)
    {
        $h=NtcrHandle::normalize($input);$now=date('Y-m-d H:i:s');$db=Db::getInstance();$row=self::publisherForCustomer($idCustomer,$idShop);
        $conflict=(int)$db->getValue("SELECT COUNT(*) FROM `"._DB_PREFIX_."ntcr_publisher` WHERE id_shop=".(int)$idShop." AND handle='".pSQL($h)."' AND (id_customer IS NULL OR id_customer<>".(int)$idCustomer.")");
        if($conflict)throw new RuntimeException('Bu kullanıcı adı başka bir eşleştirmede bulundu. Ajans incelemesi gerekiyor.');
        if($row)$ok=$db->update('ntcr_publisher',array('pending_handle'=>pSQL($h),'status'=>$row['handle']===$h?'verified':'pending','date_upd'=>$now),'id_publisher='.(int)$row['id_publisher']);
        else $ok=$db->insert('ntcr_publisher',array('id_shop'=>(int)$idShop,'id_customer'=>(int)$idCustomer,'pending_handle'=>pSQL($h),'status'=>'pending','date_add'=>$now,'date_upd'=>$now));
        if(!$ok)throw new RuntimeException('Eşleştirme talebi kaydedilemedi.'); return $h;
    }
    public static function import($path,$name,$idShop,$idEmployee)
    {
        $rows=(new NtcrXlsxReader())->read($path);if(!$rows)throw new RuntimeException('Aktarılabilir kayıt bulunamadı.');
        $periods=array_unique(array_column($rows,'Data Month'));if(count($periods)!==1)throw new RuntimeException('Bu sürümde her aktarım tek dönem içermelidir. Dönemleri ayrı yükleyin.');$period=reset($periods);
        $hash=hash('sha256',hash_file('sha256',$path).'|two-bonus-v1');$db=Db::getInstance();$total='0.00000000';foreach($rows as $r){$incremental=$r['Estimated bonus - Incremental revenue incentive']===''?'0':NtcrDecimal::normalize($r['Estimated bonus - Incremental revenue incentive'],8);$activeness=$r['Estimated bonus - Activeness incentive']===''?'0':NtcrDecimal::normalize($r['Estimated bonus - Activeness incentive'],8);$total=self::addDecimal($total,self::addDecimal($incremental,$activeness));}
        if(!$db->insert('ntcr_batch',array('id_shop'=>$idShop,'period'=>$period,'file_hash'=>$hash,'source_name'=>pSQL($name),'row_count'=>count($rows),'source_total_usd'=>$total,'share_rate'=>Configuration::get('NTCR_RATE')?:'0.02000000','status'=>'draft','id_employee'=>$idEmployee,'date_add'=>date('Y-m-d H:i:s'))))throw new RuntimeException('Bu rapor daha önce aktarılmış olabilir.');
        $idBatch=(int)$db->Insert_ID();foreach($rows as $r)self::insertRow($db,$idBatch,$idShop,$r,$idEmployee);return $idBatch;
    }
    private static function insertRow($db,$batch,$shop,$r,$employee)
    {
        $creator=trim($r['Creator ID']);$creator=($creator===''||$creator==='0')?null:$creator;$handle=null;try{if($r['Handle']!=='')$handle=NtcrHandle::normalize($r['Handle']);}catch(Exception $e){}
        list($pub,$status,$msg)=self::matchPublisher($db,$shop,$creator,$handle,$employee);
        if($r['Estimated bonus - Incremental revenue incentive']===''&&$r['Estimated bonus - Activeness incentive']===''){$status='invalid';$msg='Artan gelir ve aktiflik teşviki boş.';}
        $incremental=$r['Estimated bonus - Incremental revenue incentive']===''?'0':NtcrDecimal::normalize($r['Estimated bonus - Incremental revenue incentive'],8);$activeness=$r['Estimated bonus - Activeness incentive']===''?'0':NtcrDecimal::normalize($r['Estimated bonus - Activeness incentive'],8);$incentive=self::addDecimal($incremental,$activeness);
        $db->insert('ntcr_source_row',array('id_batch'=>$batch,'source_row_no'=>(int)$r['_source_row'],'period'=>$r['Data Month'],'creator_id'=>$creator===null?null:pSQL($creator),'handle'=>$handle===null?null:pSQL($handle),'nickname'=>pSQL($r['Creator nickname']),'diamonds'=>$r['Diamonds']===''?null:NtcrDecimal::normalize($r['Diamonds'],4),'valid_days'=>$r['Valid days(d)']===''?null:NtcrDecimal::normalize($r['Valid days(d)'],4),'live_hours'=>$r['LIVE duration(h)']===''?null:NtcrDecimal::normalize($r['LIVE duration(h)'],6),'incentive_usd'=>$incentive,'id_publisher'=>$pub?(int)$pub['id_publisher']:null,'validation_status'=>$status,'validation_message'=>pSQL($msg)));
    }
    private static function matchPublisher($db,$shop,$creator,$handle,$employee)
    {
        $matches=array();
        if($creator!==null)$matches=$db->executeS("SELECT * FROM `"._DB_PREFIX_."ntcr_publisher` WHERE id_shop=".(int)$shop." AND creator_id='".pSQL($creator)."' LIMIT 2");
        if(!$matches&&$handle)$matches=$db->executeS("SELECT * FROM `"._DB_PREFIX_."ntcr_publisher` WHERE id_shop=".(int)$shop." AND status='verified' AND handle='".pSQL($handle)."' LIMIT 2");
        if(count($matches)>1)return array(null,'conflict','Birden fazla yayıncı eşleşti; yönetici incelemesi gerekiyor.');
        if(count($matches)===1)return !empty($matches[0]['is_manager'])?array($matches[0],'manager','Menajer hesabı; puan hesaplaması kapalı.'):array($matches[0],'ready','');
        if($handle){$pending=$db->executeS("SELECT id_publisher FROM `"._DB_PREFIX_."ntcr_publisher` WHERE id_shop=".(int)$shop." AND status='pending' AND pending_handle='".pSQL($handle)."' LIMIT 2");if(count($pending)>1)return array(null,'conflict','Aynı kullanıcı adı için birden fazla bekleyen kayıt var.');if(count($pending)===1)return array(null,'unmatched','Yayıncı başvurusu yönetici onayı bekliyor.');}
        return array(null,'unmatched','Kayıtlı müşteri eşleşmesi bulunamadı.');
    }
    public static function rematchDraftRows($shop,$employee)
    {
        $db=Db::getInstance();$rows=$db->executeS('SELECT r.* FROM `'._DB_PREFIX_.'ntcr_source_row` r INNER JOIN `'._DB_PREFIX_.'ntcr_batch` b ON b.id_batch=r.id_batch WHERE b.id_shop='.(int)$shop." AND b.status='draft'");$ready=0;$unmatched=0;$conflicts=0;
        foreach($rows as $r){if($r['incentive_usd']===null)continue;list($pub,$status,$msg)=self::matchPublisher($db,$shop,$r['creator_id']?:null,$r['handle']?:null,$employee);$db->update('ntcr_source_row',array('id_publisher'=>$pub?(int)$pub['id_publisher']:null,'validation_status'=>pSQL($status),'validation_message'=>pSQL($msg)),'id_source_row='.(int)$r['id_source_row']);if($status==='ready')$ready++;elseif($status==='conflict')$conflicts++;else$unmatched++;}
        return array('ready'=>$ready,'unmatched'=>$unmatched,'conflicts'=>$conflicts);
    }
    public static function approve($batch,$fx,$employee,$shop)
    {
        NtcrInstaller::ensurePublisherFlags();NtcrInstaller::ensureActivitySchema();
        $fx=NtcrDecimal::normalize($fx,8);$db=Db::getInstance();$db->execute('START TRANSACTION');try{$locked=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_batch` WHERE id_batch='.(int)$batch.' AND id_shop='.(int)$shop.' LIMIT 1 FOR UPDATE');$b=$locked?$locked[0]:false;if(!$b||$b['status']==='approved')throw new RuntimeException('Parti bulunamadı veya zaten onaylandı.');
            $rows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_source_row` WHERE id_batch='.(int)$batch." AND validation_status='ready' FOR UPDATE");
            foreach($rows as $r){$mode=self::activityBonusMode($r['live_hours'],$r['valid_days'],$r['incentive_usd']);$target=NtcrDecimal::points($r['incentive_usd'],$b['share_rate'],$fx)+($mode==='general'?100000:0);self::syncActivityBonus($db,$shop,(int)$r['id_publisher'],$b['period'],$mode==='explore'?100000:0,$batch);$entitlement=$db->executeS('SELECT net_points FROM `'._DB_PREFIX_.'ntcr_period_entitlement` WHERE id_shop='.(int)$shop.' AND id_publisher='.(int)$r['id_publisher']." AND period='".pSQL($b['period'])."' LIMIT 1 FOR UPDATE");$old=$entitlement?(int)$entitlement[0]['net_points']:0;$diff=$target-$old;
                if($diff!==0){$key='period:'.$shop.':'.$r['id_publisher'].':'.$b['period'].':target:'.$target;$db->insert('ntcr_ledger',array('id_shop'=>$shop,'id_publisher'=>(int)$r['id_publisher'],'period'=>$b['period'],'type'=>$diff>0?'earning':'correction','points'=>$diff,'idempotency_key'=>pSQL($key),'reference_type'=>'batch','reference_id'=>$batch,'description'=>pSQL($b['period'].' dönemi onaylı puan farkı'),'id_employee'=>$employee,'date_add'=>date('Y-m-d H:i:s')));$db->execute('INSERT INTO `'._DB_PREFIX_.'ntcr_wallet` (id_publisher,available_points,reserved_points,debt_points,date_upd) VALUES ('.(int)$r['id_publisher'].','.(int)$diff.',0,0,NOW()) ON DUPLICATE KEY UPDATE available_points=available_points+'.(int)$diff.',date_upd=NOW()');}
                $db->execute('INSERT INTO `'._DB_PREFIX_.'ntcr_period_entitlement` (id_shop,id_publisher,period,net_points,last_batch_id,date_upd) VALUES ('.(int)$shop.','.(int)$r['id_publisher'].',\''.pSQL($b['period']).'\','.(int)$target.','.(int)$batch.',NOW()) ON DUPLICATE KEY UPDATE net_points='.(int)$target.',last_batch_id='.(int)$batch.',date_upd=NOW()');$db->update('ntcr_source_row',array('target_points'=>$target),'id_source_row='.(int)$r['id_source_row']);}
            self::syncRewardMembership($db,$batch,$b['period'],$shop,$employee);$db->update('ntcr_batch',array('fx_rate'=>$fx,'status'=>'approved','date_approved'=>date('Y-m-d H:i:s')),'id_batch='.(int)$batch);$db->execute('COMMIT');return count($rows);
        }catch(Exception $e){$db->execute('ROLLBACK');throw $e;}
    }
    public static function claimHistoricalRows($publisher,$shop,$employee)
    {
        NtcrInstaller::ensureActivitySchema();$db=Db::getInstance();$db->execute('START TRANSACTION');
        try{
            $locked=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.(int)$publisher.' AND id_shop='.(int)$shop." AND status='verified' LIMIT 1 FOR UPDATE");$p=$locked?$locked[0]:false;
            if(!$p||(!$p['handle']&&!$p['creator_id']))throw new RuntimeException('Doğrulanmış yayıncı kimliği bulunamadı.');if(!empty($p['is_manager']))throw new RuntimeException('Menajer hesabında puan aktarımı kapalıdır.');
            $identity=array();if($p['creator_id'])$identity[]="r.creator_id='".pSQL($p['creator_id'])."'";if($p['handle'])$identity[]="r.handle='".pSQL($p['handle'])."'";
            $rows=$db->executeS('SELECT r.*,b.status batch_status,b.fx_rate,b.share_rate FROM `'._DB_PREFIX_.'ntcr_source_row` r INNER JOIN `'._DB_PREFIX_.'ntcr_batch` b ON b.id_batch=r.id_batch WHERE b.id_shop='.(int)$shop.' AND r.id_publisher IS NULL AND r.incentive_usd IS NOT NULL AND ('.implode(' OR ',$identity).') FOR UPDATE');
            $linked=0;$activated=0;$pending=0;
            foreach($rows as $r){$target=null;if($r['batch_status']==='approved'){if($r['fx_rate']===null)throw new RuntimeException('Onaylı raporun dönem kuru bulunamadı.');$mode=self::activityBonusMode($r['live_hours'],$r['valid_days'],$r['incentive_usd']);$target=NtcrDecimal::points($r['incentive_usd'],$r['share_rate'],$r['fx_rate'])+($mode==='general'?100000:0);self::syncActivityBonus($db,$shop,(int)$p['id_publisher'],$r['period'],$mode==='explore'?100000:0,(int)$r['id_batch']);self::applyApprovedEntitlement($db,$r,$p,$target,$shop,$employee);$activated++;}else{$pending++;}$db->update('ntcr_source_row',array('id_publisher'=>(int)$p['id_publisher'],'validation_status'=>'ready','validation_message'=>'','target_points'=>$target),'id_source_row='.(int)$r['id_source_row']);$linked++;}
            $db->execute('COMMIT');return array('linked'=>$linked,'activated'=>$activated,'pending'=>$pending);
        }catch(Exception $e){$db->execute('ROLLBACK');throw $e;}
    }
    private static function applyApprovedEntitlement($db,$row,$publisher,$target,$shop,$employee)
    {
        $entitlement=$db->executeS('SELECT net_points FROM `'._DB_PREFIX_.'ntcr_period_entitlement` WHERE id_shop='.(int)$shop.' AND id_publisher='.(int)$publisher['id_publisher']." AND period='".pSQL($row['period'])."' LIMIT 1 FOR UPDATE");$old=$entitlement?(int)$entitlement[0]['net_points']:0;$diff=(int)$target-$old;
        if($diff!==0){$key='period:'.$shop.':'.$publisher['id_publisher'].':'.$row['period'].':target:'.$target;$ok=$db->insert('ntcr_ledger',array('id_shop'=>$shop,'id_publisher'=>(int)$publisher['id_publisher'],'period'=>$row['period'],'type'=>$diff>0?'earning':'correction','points'=>$diff,'idempotency_key'=>pSQL($key),'reference_type'=>'late_claim','reference_id'=>(int)$row['id_source_row'],'description'=>pSQL($row['period'].' dönemi geç eşleştirme puanı'),'id_employee'=>$employee,'date_add'=>date('Y-m-d H:i:s')));if(!$ok)throw new RuntimeException('Geçmiş dönem puan hareketi kaydedilemedi.');$db->execute('INSERT INTO `'._DB_PREFIX_.'ntcr_wallet` (id_publisher,available_points,reserved_points,debt_points,date_upd) VALUES ('.(int)$publisher['id_publisher'].','.(int)$diff.',0,0,NOW()) ON DUPLICATE KEY UPDATE available_points=available_points+'.(int)$diff.',date_upd=NOW()');}
        $db->execute('INSERT INTO `'._DB_PREFIX_.'ntcr_period_entitlement` (id_shop,id_publisher,period,net_points,last_batch_id,date_upd) VALUES ('.(int)$shop.','.(int)$publisher['id_publisher'].',\''.pSQL($row['period']).'\','.(int)$target.','.(int)$row['id_batch'].',NOW()) ON DUPLICATE KEY UPDATE net_points='.(int)$target.',last_batch_id='.(int)$row['id_batch'].',date_upd=NOW()');
    }
    private static function syncRewardMembership($db,$batch,$period,$shop,$employee)
    {
        $present=$db->executeS('SELECT DISTINCT id_publisher FROM `'._DB_PREFIX_.'ntcr_source_row` WHERE id_batch='.(int)$batch.' AND id_publisher IS NOT NULL');$ids=array();foreach($present as $row)$ids[]=(int)$row['id_publisher'];if($ids)$db->execute('UPDATE `'._DB_PREFIX_.'ntcr_publisher` SET rewards_active=1,date_upd=NOW() WHERE id_shop='.(int)$shop.' AND id_publisher IN ('.implode(',',$ids).')');
        $missing=$db->executeS('SELECT p.id_publisher FROM `'._DB_PREFIX_.'ntcr_publisher` p WHERE p.id_shop='.(int)$shop." AND p.status='verified' AND p.is_manager=0 AND p.rewards_active=1 AND EXISTS (SELECT 1 FROM `"._DB_PREFIX_."ntcr_source_row` oldr INNER JOIN `"._DB_PREFIX_."ntcr_batch` oldb ON oldb.id_batch=oldr.id_batch WHERE oldr.id_publisher=p.id_publisher AND oldb.status='approved' AND oldb.period<'".pSQL($period)."') AND NOT EXISTS (SELECT 1 FROM `"._DB_PREFIX_."ntcr_source_row` currentr WHERE currentr.id_batch=".(int)$batch.' AND currentr.id_publisher=p.id_publisher) FOR UPDATE');
        foreach($missing as $row){$id=(int)$row['id_publisher'];$wallet=$db->getRow('SELECT * FROM `'._DB_PREFIX_.'ntcr_wallet` WHERE id_publisher='.$id.' FOR UPDATE');$removed=$wallet?(int)$wallet['available_points']+(int)$wallet['reserved_points']:0;if($removed>0)$db->insert('ntcr_ledger',array('id_shop'=>$shop,'id_publisher'=>$id,'period'=>pSQL($period),'type'=>'agency_exit','points'=>-$removed,'idempotency_key'=>'agency-exit:'.$shop.':'.$id.':'.pSQL($period),'description'=>'Güncel ajans raporunda bulunmadığı için ödül erişimi kapatıldı','id_employee'=>$employee,'date_add'=>date('Y-m-d H:i:s')));$requests=$db->executeS("SELECT id_request FROM `"._DB_PREFIX_."ntcr_request` WHERE id_publisher=".$id." AND status IN ('pending','approved','preparing','scheduled','processing','review','payment_pending') FOR UPDATE");foreach($requests as $request){$rid=(int)$request['id_request'];$db->update('ntcr_request',array('status'=>'cancelled','public_note'=>'Ajans üyeliği sona erdiği için talep kapatıldı.','date_upd'=>date('Y-m-d H:i:s')),'id_request='.$rid);$db->update('ntcr_reservation',array('status'=>'released','date_upd'=>date('Y-m-d H:i:s')),"id_request=".$rid." AND status='held'");}$db->execute('UPDATE `'._DB_PREFIX_.'ntcr_wallet` SET available_points=0,reserved_points=0,date_upd=NOW() WHERE id_publisher='.$id);$db->execute('UPDATE `'._DB_PREFIX_.'ntcr_activity_bonus` SET available_points=0,reserved_points=0,date_upd=NOW() WHERE id_publisher='.$id);$db->execute('UPDATE `'._DB_PREFIX_.'ntcr_period_entitlement` SET net_points=0,date_upd=NOW() WHERE id_publisher='.$id);$db->update('ntcr_publisher',array('rewards_active'=>0,'cash_allowed'=>0,'date_upd'=>date('Y-m-d H:i:s')),'id_publisher='.$id);}
    }
    public static function activityBonusMode($hours,$validDays,$incentiveUsd){if((float)$hours<80||(float)$validDays<1)return 'none';return (float)$incentiveUsd>=20?'general':'explore';}
    public static function activityBonusPoints($hours,$validDays,$incentiveUsd='20'){return self::activityBonusMode($hours,$validDays,$incentiveUsd)==='none'?0:100000;}
    public static function activityBalance($publisher,$shop)
    {
        self::expireActivityBonuses($publisher,$shop);$db=Db::getInstance();$row=$db->getRow('SELECT COALESCE(SUM(available_points),0) available_points,MIN(CASE WHEN available_points>0 THEN expires_at END) expires_at FROM `'._DB_PREFIX_.'ntcr_activity_bonus` WHERE id_publisher='.(int)$publisher.' AND id_shop='.(int)$shop.' AND expires_at>=NOW()');return array('available_points'=>(int)($row['available_points']??0),'expires_at'=>$row['expires_at']??null);
    }
    public static function expireActivityBonuses($publisher,$shop){NtcrInstaller::ensureActivitySchema();return Db::getInstance()->execute('UPDATE `'._DB_PREFIX_.'ntcr_activity_bonus` SET available_points=0,date_upd=NOW() WHERE id_publisher='.(int)$publisher.' AND id_shop='.(int)$shop.' AND expires_at<NOW() AND available_points>0');}
    private static function syncActivityBonus($db,$shop,$publisher,$period,$target,$batch)
    {
        NtcrInstaller::ensureActivitySchema();$rows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_activity_bonus` WHERE id_shop='.(int)$shop.' AND id_publisher='.(int)$publisher." AND period='".pSQL($period)."' LIMIT 1 FOR UPDATE");$row=$rows?$rows[0]:null;$reserved=$row?(int)$row['reserved_points']:0;$spent=$row?(int)$row['spent_points']:0;$available=max(0,(int)$target-$reserved-$spent);$expiry=$row?$row['expires_at']:(new DateTimeImmutable('last day of next month 23:59:59'))->format('Y-m-d H:i:s');
        $sql='INSERT INTO `'._DB_PREFIX_.'ntcr_activity_bonus` (id_shop,id_publisher,period,granted_points,available_points,reserved_points,spent_points,expires_at,last_batch_id,date_upd) VALUES ('.(int)$shop.','.(int)$publisher.',\''.pSQL($period).'\','.(int)$target.','.(int)$available.','.(int)$reserved.','.(int)$spent.',\''.pSQL($expiry).'\','.(int)$batch.',NOW()) ON DUPLICATE KEY UPDATE granted_points='.(int)$target.',available_points='.(int)$available.',expires_at=\''.pSQL($expiry).'\',last_batch_id='.(int)$batch.',date_upd=NOW()';if(!$db->execute($sql))throw new RuntimeException('Aktiflik bonusu güncellenemedi.');
    }
    private static function addDecimal($a,$b){if(function_exists('bcadd'))return bcadd($a,$b,8);return number_format((float)$a+(float)$b,8,'.','');}
}
