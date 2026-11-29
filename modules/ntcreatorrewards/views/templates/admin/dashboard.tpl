{include file='./_nav.tpl'}
<div class="panel"><h2>Ajans Yayıncı Gösterge Paneli</h2><p class="alert {if $ntcr_license.active}alert-success{else}alert-warning{/if}">{$ntcr_license.message|escape:'html':'UTF-8'}</p>
<div class="row">
 <div class="col-md-3"><div class="ntcr-kpi"><small>Toplam yayıncı</small><strong>{$ntcr_publishers.total|intval}</strong></div></div>
 <div class="col-md-3"><div class="ntcr-kpi"><small>Doğrulanmış</small><strong>{$ntcr_publishers.verified|intval}</strong></div></div>
 <div class="col-md-3"><div class="ntcr-kpi"><small>Onay bekleyen</small><strong>{$ntcr_publishers.pending|intval}</strong></div></div>
 <div class="col-md-3"><div class="ntcr-kpi"><small>Çakışma / pasif</small><strong>{$ntcr_publishers.conflicts+$ntcr_publishers.inactive}</strong></div></div>
</div><br>
<div class="row">
 <div class="col-md-3"><div class="ntcr-kpi"><small>Aktarılan rapor</small><strong>{$ntcr_stats.batches|intval}</strong></div></div>
 <div class="col-md-3"><div class="ntcr-kpi"><small>Taslak rapor</small><strong>{$ntcr_stats.drafts|intval}</strong></div></div>
 <div class="col-md-3"><div class="ntcr-kpi"><small>Kullanılabilir puan</small><strong>{$ntcr_wallet.available|number_format:0:',':'.'}</strong></div></div>
 <div class="col-md-3"><div class="ntcr-kpi"><small>Ayrılmış puan</small><strong>{$ntcr_wallet.reserved|number_format:0:',':'.'}</strong></div></div>
</div></div>
<div class="row">
 <div class="col-lg-7"><div class="panel"><h3>Ajans aylık karşılaştırması</h3><div class="ntcr-legend"><span><i class="ntcr-dot current"></i>{$ntcr_current_period|escape:'html':'UTF-8'}</span><span><i class="ntcr-dot previous"></i>{$ntcr_previous_period|escape:'html':'UTF-8'}</span></div>{foreach $ntcr_chart as $m}<div class="ntcr-chart-row"><strong>{$m.label|escape:'html':'UTF-8'}</strong><div class="ntcr-bars"><div class="ntcr-bar current" style="width:{$m.current_width|escape:'html':'UTF-8'}%"></div><div class="ntcr-bar previous" style="width:{$m.previous_width|escape:'html':'UTF-8'}%"></div></div><div class="text-right">{$m.current|number_format:2:',':'.'}<br><small>{$m.previous|number_format:2:',':'.'}</small></div></div>{/foreach}</div></div>
 <div class="col-lg-5"><div class="panel"><h3>Yayıncı durumları</h3><table class="table"><tr><th>Durum</th><th>Adet</th></tr><tr><td>Doğrulanmış</td><td>{$ntcr_publishers.verified|intval}</td></tr><tr><td>Bekleyen</td><td>{$ntcr_publishers.pending|intval}</td></tr><tr><td>Çakışmalı</td><td>{$ntcr_publishers.conflicts|intval}</td></tr><tr><td>Pasif</td><td>{$ntcr_publishers.inactive|intval}</td></tr></table></div></div>
</div>
<div class="panel"><h3>Puana göre ilk 10 yayıncı</h3><div class="table-responsive"><table class="table"><thead><tr><th>#</th><th>Yayıncı</th><th>TikTok</th><th>Durum</th><th>Kullanılabilir</th><th>Ayrılmış</th><th>Toplam</th></tr></thead><tbody>{foreach $ntcr_top as $p}<tr><td>{$p@iteration}</td><td>{$p.firstname|escape:'html':'UTF-8'} {$p.lastname|escape:'html':'UTF-8'}</td><td>@{$p.handle|escape:'html':'UTF-8'}</td><td>{$p.status|escape:'html':'UTF-8'}</td><td>{$p.available_points|number_format:0:',':'.'}</td><td>{$p.reserved_points|number_format:0:',':'.'}</td><td><strong>{$p.total_points|number_format:0:',':'.'}</strong></td></tr>{foreachelse}<tr><td colspan="7">Henüz yayıncı verisi yok.</td></tr>{/foreach}</tbody></table></div></div>
