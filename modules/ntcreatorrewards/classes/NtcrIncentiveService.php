<?php
class NtcrIncentiveService
{
    public static function definitions()
    {
        return array(
            'tripod'=>array('name'=>'Işıklı tripod','monthly_target'=>100000,'alt_points'=>1300000,'rule'=>'İlk 3 ay içinde tek bir ayda 100K'),
            'sound_card'=>array('name'=>'Ses kartı','monthly_target'=>150000,'alt_points'=>12000000,'rule'=>'İlk 3 ay içinde tek bir ayda 150K'),
            'chair'=>array('name'=>'Yayıncı koltuğu','monthly_target'=>400000,'alt_points'=>13000000,'rule'=>'İlk 3 ay içinde tek bir ayda 400K'),
            'tablet'=>array('name'=>'Tablet','monthly_target'=>750000,'alt_points'=>36000000,'rule'=>'3 ay arka arkaya, her ay en az 750K'),
        );
    }
    public static function states($publisher,$performance,$claims=array())
    {
        $defs=self::definitions();$by=array();
        foreach($performance as $r){if(($r['batch_status']??'')!=='approved')continue;$period=(string)$r['period'];$by[$period]=max((float)($r['diamonds']??0),(float)($by[$period]??0));}
        ksort($by);$join=date('Ym',strtotime($publisher['date_add']));$first=array();
        foreach($by as $period=>$diamonds){$diff=((int)substr($period,0,4)-(int)substr($join,0,4))*12+(int)substr($period,4,2)-(int)substr($join,4,2);if($diff>=0&&$diff<=2)$first[$period]=$diamonds;}
        $max=$first?max($first):0;$free=null;if($max>=400000)$free='chair';elseif($max>=150000)$free='sound_card';elseif($max>=100000)$free='tripod';
        $periods=array_keys($by);$tablet=false;$tabletPeriods=array();
        for($i=0;$i<count($periods);$i++){if($by[$periods[$i]]<750000)continue;$run=array((string)$periods[$i]);for($j=$i+1;$j<count($periods)&&count($run)<3;$j++){if(self::nextPeriod(end($run))!==(string)$periods[$j]||$by[$periods[$j]]<750000)break;$run[]=(string)$periods[$j];}if(count($run)===3){$tablet=true;$tabletPeriods=$run;break;}}
        $out=array();foreach($defs as $key=>$def){$eligible=$key==='tablet'?$tablet:$key===$free;$def['key']=$key;$def['eligible']=$eligible;$def['claimed']=isset($claims[$key]);$def['qualifying_periods']=$key==='tablet'?$tabletPeriods:($eligible?array_keys($first):array());$out[]=$def;}return $out;
    }
    public static function claimsForPublisher($publisher)
    {
        self::ensureSchema();
        $rows=Db::getInstance()->executeS('SELECT reward_key,id_request,mode FROM `'._DB_PREFIX_.'ntcr_incentive_claim` WHERE id_publisher='.(int)$publisher);$out=array();foreach($rows as $r)$out[$r['reward_key']]=$r;return $out;
    }
    public static function create($publisher,$key,$mode,$shop)
    {
        self::ensureSchema();
        $defs=self::definitions();if(!isset($defs[$key])||!in_array($mode,array('performance','points'),true))throw new InvalidArgumentException('Geçersiz teşvik hediyesi.');$db=Db::getInstance();$db->execute('START TRANSACTION');
        try{
            $rows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.(int)$publisher.' AND id_shop='.(int)$shop." AND status='verified' LIMIT 1 FOR UPDATE");$p=$rows?$rows[0]:false;if(!$p)throw new RuntimeException('Doğrulanmış yayıncı bulunamadı.');if(isset($p['rewards_active'])&&!$p['rewards_active'])throw new RuntimeException('Ajans ödül erişiminiz aktif değildir.');if(!empty($p['is_manager']))throw new RuntimeException('Bu hesapta puan ve ödül kullanımı kapalıdır.');
            if($db->getValue("SELECT id_claim FROM `"._DB_PREFIX_."ntcr_incentive_claim` WHERE id_publisher=".(int)$publisher." AND reward_key='".pSQL($key)."'"))throw new RuntimeException('Bu teşvik hediyesi daha önce talep edildi.');
            $perf=$db->executeS('SELECT r.period,r.diamonds,b.status batch_status FROM `'._DB_PREFIX_.'ntcr_source_row` r INNER JOIN `'._DB_PREFIX_.'ntcr_batch` b ON b.id_batch=r.id_batch WHERE r.id_publisher='.(int)$publisher.' ORDER BY r.period');$states=self::states($p,$perf);$state=null;foreach($states as $candidate)if($candidate['key']===$key)$state=$candidate;
            $points=$mode==='points'?(int)$defs[$key]['alt_points']:0;if($mode==='performance'&&!$state['eligible'])throw new RuntimeException('Bu hediyenin performans kilidi henüz açılmadı.');
            if($points>0){$rows=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_wallet` WHERE id_publisher='.(int)$publisher.' LIMIT 1 FOR UPDATE');$wallet=$rows?$rows[0]:false;if(!$wallet||(int)$wallet['available_points']<$points)throw new RuntimeException('Kullanılabilir puan yetersiz.');}
            $now=date('Y-m-d H:i:s');$no='NTCR-'.date('Ym').'-'.strtoupper(substr(bin2hex(random_bytes(5)),0,10));$snap=array('incentive'=>true,'reward_key'=>$key,'name'=>$defs[$key]['name'],'mode'=>$mode,'rule'=>$defs[$key]['rule'],'points'=>$points,'delivery'=>'Kayıtlı müşteri hesabı iletişim bilgileri');
            if(!$db->insert('ntcr_request',array('request_no'=>$no,'id_shop'=>$shop,'id_publisher'=>$publisher,'type'=>'gift','status'=>'pending','points'=>$points,'snapshot_json'=>json_encode($snap,JSON_UNESCAPED_UNICODE),'date_add'=>$now,'date_upd'=>$now)))throw new RuntimeException('Teşvik talebi oluşturulamadı.');$id=(int)$db->Insert_ID();
            if(!$db->insert('ntcr_incentive_claim',array('id_shop'=>$shop,'id_publisher'=>$publisher,'reward_key'=>pSQL($key),'mode'=>pSQL($mode),'id_request'=>$id,'date_add'=>$now)))throw new RuntimeException('Teşvik hakkı kaydedilemedi.');
            $db->insert('ntcr_reservation',array('id_request'=>$id,'id_publisher'=>$publisher,'points'=>$points,'status'=>'held','idempotency_key'=>'reserve:'.$id,'date_add'=>$now,'date_upd'=>$now));
            if($points>0)$db->execute('UPDATE `'._DB_PREFIX_.'ntcr_wallet` SET available_points=available_points-'.$points.',reserved_points=reserved_points+'.$points.',date_upd=NOW() WHERE id_publisher='.(int)$publisher);
            $db->insert('ntcr_request_event',array('id_request'=>$id,'to_status'=>'pending','date_add'=>$now));$db->insert('ntcr_outbox',array('event_key'=>'request-created:'.$id,'type'=>'request_created','recipient'=>pSQL(Configuration::get('NTCR_NOTIFY_EMAIL')),'payload_json'=>json_encode(array('request_no'=>$no,'type'=>'incentive','reward'=>$defs[$key]['name'],'mode'=>$mode,'publisher'=>$p['handle'],'points'=>$points),JSON_UNESCAPED_UNICODE),'next_attempt_at'=>$now,'date_add'=>$now));NtcrRequestService::notifyAdmin($db,$shop,$id,$no,$p['handle'],$defs[$key]['name'],$points,$now);$db->execute('COMMIT');return $no;
        }catch(Exception $e){$db->execute('ROLLBACK');throw $e;}
    }
    public static function setManualClaim($publisher,$key,$claimed,$shop,$employee)
    {
        self::ensureSchema();$defs=self::definitions();if(!isset($defs[$key]))throw new InvalidArgumentException('Geçersiz teşvik hediyesi.');$db=Db::getInstance();$db->execute('START TRANSACTION');
        try{
            $locked=$db->executeS('SELECT * FROM `'._DB_PREFIX_.'ntcr_publisher` WHERE id_publisher='.(int)$publisher.' AND id_shop='.(int)$shop.' LIMIT 1 FOR UPDATE');$p=$locked?$locked[0]:false;if(!$p)throw new RuntimeException('Yayıncı bulunamadı.');
            $locked=$db->executeS("SELECT * FROM `"._DB_PREFIX_."ntcr_incentive_claim` WHERE id_publisher=".(int)$publisher." AND reward_key='".pSQL($key)."' LIMIT 1 FOR UPDATE");$claim=$locked?$locked[0]:false;
            if($claimed){
                if($claim)throw new RuntimeException('Bu hediye zaten verildi olarak işaretli.');$now=date('Y-m-d H:i:s');$no='NTCR-MAN-'.date('Ym').'-'.strtoupper(substr(bin2hex(random_bytes(5)),0,10));$snap=array('incentive'=>true,'manual_history'=>true,'reward_key'=>$key,'name'=>$defs[$key]['name'],'mode'=>'manual','points'=>0,'marked_by'=>(int)$employee);
                if(!$db->insert('ntcr_request',array('request_no'=>$no,'id_shop'=>$shop,'id_publisher'=>$publisher,'type'=>'gift','status'=>'approved','points'=>0,'snapshot_json'=>json_encode($snap,JSON_UNESCAPED_UNICODE),'public_note'=>'Geçmiş teslimat yönetici tarafından verildi olarak işaretlendi.','private_note'=>'Manuel geçmiş teslimat kaydı','date_add'=>$now,'date_upd'=>$now)))throw new RuntimeException('Geçmiş teslimat kaydı oluşturulamadı.');$request=(int)$db->Insert_ID();
                if(!$db->insert('ntcr_incentive_claim',array('id_shop'=>$shop,'id_publisher'=>$publisher,'reward_key'=>pSQL($key),'mode'=>'manual','id_request'=>$request,'date_add'=>$now)))throw new RuntimeException('Hediye durumu kaydedilemedi.');$db->insert('ntcr_request_event',array('id_request'=>$request,'to_status'=>'approved','public_note'=>'Yönetici tarafından geçmişte verildi olarak işaretlendi.','private_note'=>'Manuel geçmiş teslimat','id_employee'=>(int)$employee,'date_add'=>$now));
            }else{
                if(!$claim)throw new RuntimeException('Bu hediye verildi olarak işaretli değil.');if($claim['mode']!=='manual')throw new RuntimeException('Yayıncı talebiyle oluşan teslimat kaydı buradan geri açılamaz.');$request=(int)$claim['id_request'];$db->delete('ntcr_incentive_claim','id_claim='.(int)$claim['id_claim']);$db->delete('ntcr_request_event','id_request='.$request);$db->delete('ntcr_request','id_request='.$request." AND status='approved'");
            }
            $db->insert('ntcr_audit',array('id_shop'=>$shop,'actor_type'=>'employee','actor_id'=>(int)$employee,'action'=>$claimed?'manual_reward_claimed':'manual_reward_reopened','entity_type'=>'publisher','entity_id'=>$publisher,'payload_json'=>json_encode(array('reward_key'=>$key,'name'=>$defs[$key]['name']),JSON_UNESCAPED_UNICODE),'date_add'=>date('Y-m-d H:i:s')));$db->execute('COMMIT');return true;
        }catch(Exception $e){$db->execute('ROLLBACK');throw $e;}
    }
    private static function nextPeriod($period){$d=DateTimeImmutable::createFromFormat('!Ym',(string)$period);return $d?$d->modify('+1 month')->format('Ym'):'';}
    public static function ensureSchema()
    {
        $db = Db::getInstance();
        $table = _DB_PREFIX_.'ntcr_incentive_claim';
        $sql = "CREATE TABLE IF NOT EXISTS `".$table."` (`id_claim` BIGINT UNSIGNED AUTO_INCREMENT,`id_shop` INT UNSIGNED NOT NULL,`id_publisher` INT UNSIGNED NOT NULL,`reward_key` VARCHAR(32) NOT NULL,`mode` ENUM('performance','points','manual') NOT NULL,`id_request` BIGINT UNSIGNED NOT NULL,`date_add` DATETIME NOT NULL,PRIMARY KEY(`id_claim`),UNIQUE KEY `uq_reward`(`id_publisher`,`reward_key`),UNIQUE KEY `uq_request`(`id_request`),KEY `idx_shop`(`id_shop`,`date_add`)) ENGINE="._MYSQL_ENGINE_." DEFAULT CHARSET=utf8mb4";
        if (!$db->execute($sql)) {
            throw new RuntimeException('Teşvik veri yapısı hazırlanamadı.');
        }
        $type = (string)$db->getValue("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='".pSQL($table)."' AND COLUMN_NAME='mode'");
        if (strpos($type, "'manual'") === false && !$db->execute("ALTER TABLE `".$table."` MODIFY `mode` ENUM('performance','points','manual') NOT NULL")) {
            throw new RuntimeException('Manuel teşvik veri yapısı hazırlanamadı.');
        }
    }
}
