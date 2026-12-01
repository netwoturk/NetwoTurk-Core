{include file='./_nav.tpl'}
{literal}<style>
.ntcr-request-summary{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px}.ntcr-request-summary>div{min-width:190px;padding:14px 16px;border:1px solid #d9e1e8;border-radius:8px;background:#f8fafc}.ntcr-request-summary strong{display:block;font-size:22px;color:#003b57}.ntcr-request-summary span{color:#65737e}.ntcr-request-name{font-weight:700;color:#003b57}.ntcr-request-meta{display:block;margin-top:4px;color:#6c757d;font-size:12px}.ntcr-request-form{min-width:270px}.ntcr-request-form select,.ntcr-request-form input{margin-bottom:5px}.ntcr-terminal{color:#6c757d;font-style:italic}.ntcr-pending-row{background:#fffaf0}
</style>{/literal}
<div class="ntcr-request-summary">
  <div><strong>{$ntcr_pending_count|intval}</strong><span>Onay bekleyen talep</span></div>
  <div><strong>{$ntcr_pending_points|number_format:0:',':'.'}</strong><span>Bekleyen taleplerin puanı</span></div>
  <div><strong>{$ntcr_reserved_points|number_format:0:',':'.'}</strong><span>Halen talebe ayrılmış puan</span></div>
</div>
<div class="alert alert-info">Yeni yayıncı talepleri <strong>“Onay bekliyor”</strong> olarak en üstte görünür. İptal veya ret işleminde ayrılmış puan yayıncıya iade edilir ve bu toplamdan düşer.</div>
<div class="panel"><h3>Yayıncı talepleri</h3><div class="table-responsive"><table class="table"><thead><tr><th>Talep no</th><th>Yayıncı</th><th>İstenen destek</th><th>Puan durumu</th><th>Durum</th><th>Talep tarihi</th><th>Yönetici işlemi</th></tr></thead><tbody>
{foreach $ntcr_requests as $r}<tr{if $r.status=='pending'} class="ntcr-pending-row"{/if}>
<td>{$r.request_no|escape:'html':'UTF-8'}{if $r.is_manual}<span class="ntcr-request-meta">Geçmiş teslimat kaydı</span>{/if}</td>
<td><strong>@{$r.handle|escape:'html':'UTF-8'}</strong></td>
<td><span class="ntcr-request-name">{$r.request_name|escape:'html':'UTF-8'}</span><span class="ntcr-request-meta">{$r.type_label|escape:'html':'UTF-8'}</span></td>
<td><strong>{$r.points|number_format:0:',':'.'} puan</strong><span class="ntcr-request-meta">{$r.reservation_label|escape:'html':'UTF-8'}</span></td>
<td><span class="label label-{$r.status_class|escape:'html':'UTF-8'}">{$r.status_label|escape:'html':'UTF-8'}</span>{if $r.public_note}<span class="ntcr-request-meta">{$r.public_note|escape:'html':'UTF-8'}</span>{/if}</td>
<td>{$r.date_add|escape:'html':'UTF-8'}</td>
<td>{if $r.allowed_transitions}
<form method="post" class="ntcr-request-form"><input type="hidden" name="id_request" value="{$r.id_request|intval}"><select class="form-control input-sm" name="to_status" required><option value="">İşlem seçin</option>{foreach $r.allowed_transitions as $transition}<option value="{$transition|escape:'html':'UTF-8'}">{$ntcr_status_labels[$transition]|escape:'html':'UTF-8'}</option>{/foreach}</select><input class="form-control input-sm" name="public_note" placeholder="Yayıncıya gösterilecek açıklama"><input class="form-control input-sm" name="private_note" placeholder="Yalnızca yönetici notu"><button class="btn btn-primary btn-sm" name="transitionNtcrRequest">İşlemi uygula</button></form>
{else}<span class="ntcr-terminal">Bu talep için işlem tamamlandı.</span>{/if}</td>
</tr>{foreachelse}<tr><td colspan="7"><div class="alert alert-warning">Henüz yayıncı talebi bulunmuyor.</div></td></tr>{/foreach}
</tbody></table></div></div>
