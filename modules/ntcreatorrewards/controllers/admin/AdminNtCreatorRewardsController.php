<?php
require_once dirname(__DIR__, 2).'/classes/NtcrAdminController.php';
class AdminNtCreatorRewardsController extends NtcrAdminController
{
    public function initContent()
    {
        parent::initContent();$db=Db::getInstance();$shop=(int)$this->context->shop->id;
        $stats=$db->getRow('SELECT COUNT(*) batches,SUM(status=\'draft\') drafts FROM `'._DB_PREFIX_.'ntcr_batch` WHERE id_shop='.$shop);
        $wallet=$db->getRow('SELECT COALESCE(SUM(w.available_points),0) available,COALESCE(SUM(w.reserved_points),0) reserved FROM `'._DB_PREFIX_.'ntcr_wallet` w INNER JOIN `'._DB_PREFIX_.'ntcr_publisher` p ON p.id_publisher=w.id_publisher WHERE p.id_shop='.$shop);
        $publishers=$db->getRow("SELECT COUNT(*) total,SUM(status='verified') verified,SUM(status='pending') pending,SUM(status='conflict') conflicts,SUM(status='inactive') inactive FROM `"._DB_PREFIX_."ntcr_publisher` WHERE id_shop=".$shop);
        $top=$db->executeS('SELECT p.handle,p.status,c.firstname,c.lastname,COALESCE(w.available_points,0) available_points,COALESCE(w.reserved_points,0) reserved_points,COALESCE(w.available_points,0)+COALESCE(w.reserved_points,0) total_points FROM `'._DB_PREFIX_.'ntcr_publisher` p LEFT JOIN `'._DB_PREFIX_.'customer` c ON c.id_customer=p.id_customer LEFT JOIN `'._DB_PREFIX_.'ntcr_wallet` w ON w.id_publisher=p.id_publisher WHERE p.id_shop='.$shop.' ORDER BY total_points DESC,p.id_publisher ASC LIMIT 10');
        $periods=$db->executeS('SELECT DISTINCT period FROM `'._DB_PREFIX_.'ntcr_batch` WHERE id_shop='.$shop.' ORDER BY period DESC LIMIT 2');$current=$periods[0]['period']??date('Ym');$previous=$periods[1]['period']??date('Ym',strtotime(substr($current,0,4).'-'.substr($current,4,2).'-01 -1 month'));
        $monthly=$db->executeS("SELECT r.period,COUNT(*) publishers,COALESCE(SUM(r.diamonds),0) diamonds,COALESCE(SUM(r.live_hours),0) live_hours,COALESCE(SUM(r.incentive_usd),0) incentive_usd FROM `"._DB_PREFIX_."ntcr_source_row` r INNER JOIN `"._DB_PREFIX_."ntcr_batch` b ON b.id_batch=r.id_batch WHERE b.id_shop=".$shop." AND r.period IN ('".pSQL($current)."','".pSQL($previous)."') GROUP BY r.period");$byPeriod=array();foreach($monthly as $row)$byPeriod[$row['period']]=$row;
        $blank=array('publishers'=>0,'diamonds'=>0,'live_hours'=>0,'incentive_usd'=>0);$cur=array_merge($blank,$byPeriod[$current]??array());$prev=array_merge($blank,$byPeriod[$previous]??array());
        $metrics=array('publishers'=>'Rapordaki yayıncı','diamonds'=>'Elmas','live_hours'=>'Yayın saati','incentive_usd'=>'Aktiflik teşviki (USD)');$chart=array();foreach($metrics as $key=>$label){$max=max((float)$cur[$key],(float)$prev[$key],1);$chart[]=array('label'=>$label,'current'=>$cur[$key],'previous'=>$prev[$key],'current_width'=>round((float)$cur[$key]/$max*100,1),'previous_width'=>round((float)$prev[$key]/$max*100,1));}
        $this->context->smarty->assign(array('ntcr_license'=>(new NtcrLicenseClient())->status(),'ntcr_stats'=>$stats,'ntcr_wallet'=>$wallet,'ntcr_publishers'=>$publishers,'ntcr_top'=>$top,'ntcr_chart'=>$chart,'ntcr_current_period'=>$this->periodLabel($current),'ntcr_previous_period'=>$this->periodLabel($previous)));
        $this->content=$this->context->smarty->fetch(_PS_MODULE_DIR_.'ntcreatorrewards/views/templates/admin/dashboard.tpl');$this->context->smarty->assign('content',$this->content);
    }
    private function periodLabel($period){return strlen($period)===6?substr($period,4,2).'/'.substr($period,0,4):$period;}
}
