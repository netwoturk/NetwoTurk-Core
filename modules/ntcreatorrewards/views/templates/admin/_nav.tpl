<nav class="ntcr-admin-nav" aria-label="Yayıncı ödülleri menüsü">
  <div class="ntcr-nav-title">Yayıncı Ödülleri</div>
  <div class="ntcr-nav-links">{foreach $ntcr_admin_nav as $item}<a class="{if $item.active}active{/if}" href="{$item.url|escape:'html':'UTF-8'}">{$item.label|escape:'html':'UTF-8'}</a>{/foreach}</div>
</nav>
<style>
{literal}
.ntcr-admin-nav{display:flex;align-items:center;gap:18px;flex-wrap:wrap;background:#fff;border:1px solid #dbe3e8;border-radius:8px;padding:10px 14px;margin:0 0 18px;box-shadow:0 1px 3px rgba(0,0,0,.05)}
.ntcr-nav-title{font-weight:700;color:#17324d}.ntcr-nav-links{display:flex;gap:6px;flex-wrap:wrap}.ntcr-nav-links a{padding:8px 11px;border-radius:6px;color:#40566b;text-decoration:none}.ntcr-nav-links a:hover,.ntcr-nav-links a.active{background:#25b9d7;color:#fff}
.ntcr-kpi{border:0;border-radius:10px;background:linear-gradient(135deg,#fff,#f4f8fb);box-shadow:0 2px 8px rgba(28,55,80,.08);padding:18px;min-height:108px}.ntcr-kpi small{color:#6c7c8b;text-transform:uppercase}.ntcr-kpi strong{display:block;font-size:26px;margin-top:8px;color:#17324d}
.ntcr-chart-row{display:grid;grid-template-columns:150px 1fr 95px;gap:10px;align-items:center;margin:12px 0}.ntcr-bars{display:flex;flex-direction:column;gap:5px}.ntcr-bar{height:12px;border-radius:7px;min-width:2px}.ntcr-bar.current{background:#25b9d7}.ntcr-bar.previous{background:#aebbc6}.ntcr-legend span{display:inline-flex;align-items:center;margin-right:16px}.ntcr-dot{width:10px;height:10px;border-radius:50%;margin-right:5px}.ntcr-dot.current{background:#25b9d7}.ntcr-dot.previous{background:#aebbc6}
@media(max-width:768px){.ntcr-admin-nav{display:block;padding:10px;overflow:hidden}.ntcr-nav-title{margin-bottom:8px}.ntcr-nav-links{display:flex;flex-wrap:nowrap;overflow-x:auto;padding-bottom:5px;-webkit-overflow-scrolling:touch}.ntcr-nav-links a{flex:0 0 auto;display:flex;align-items:center;min-height:44px}.ntcr-chart-row{grid-template-columns:1fr}.ntcr-chart-value{text-align:left}.table-responsive{-webkit-overflow-scrolling:touch}.panel .form-inline input,.panel .form-inline select,.panel .form-inline button{display:block;width:100%;margin:6px 0;min-height:42px}.panel .btn{min-height:40px}}
{/literal}
</style>
