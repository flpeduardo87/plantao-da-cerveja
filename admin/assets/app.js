const API = 'https://api.plantaodacerveja.com.br';

/* ── Auth ── */
function getToken() { return localStorage.getItem('plantao_token'); }
function getUser()  { try { return JSON.parse(localStorage.getItem('plantao_user') || '{}'); } catch { return {}; } }

function isTokenExpired() {
  const token = getToken();
  if (!token) return true;
  try {
    const p = JSON.parse(atob(token.split('.')[1].replace(/-/g,'+').replace(/_/g,'/')));
    return p.exp && p.exp < Math.floor(Date.now() / 1000);
  } catch { return false; }
}

function authGuard() {
  if (!getToken() || isTokenExpired()) {
    localStorage.removeItem('plantao_token');
    localStorage.removeItem('plantao_user');
    window.location.href = 'index.php';
    return false;
  }
  return true;
}

function logout() {
  fetch(`${API}/auth/logout`, {
    method: 'POST',
    headers: { 'Authorization': `Bearer ${getToken()}` }
  }).finally(() => {
    localStorage.removeItem('plantao_token');
    localStorage.removeItem('plantao_user');
    window.location.href = 'logout.php';
  });
}

/* ── API helper ── */
async function api(path, opts = {}) {
  const headers = { 'Content-Type': 'application/json', ...opts.headers };
  if (getToken()) headers['Authorization'] = `Bearer ${getToken()}`;
  const res = await fetch(`${API}${path}`, { ...opts, headers, signal: opts.signal ?? AbortSignal.timeout(15000) });
  if (res.status === 401) { localStorage.removeItem('plantao_token'); localStorage.removeItem('plantao_user'); document.cookie = 'plantao_auth=; path=/admin/; max-age=0'; window.location.href = 'index.php'; return; }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || `Erro ${res.status}`);
  return data;
}

/* ── Toast ── */
function toast(msg, type = 'success') {
  const el = document.createElement('div');
  el.className = `toast-item ${type}`;
  el.textContent = msg;
  document.getElementById('toast').appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

/* ── Sidebar toggle (mobile) ── */
function initSidebar() {
  const sidebar = document.getElementById('sidebar');
  const hamburger = document.getElementById('hamburger');
  if (!sidebar || !hamburger) return;
  hamburger.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', e => {
    if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !hamburger.contains(e.target))
      sidebar.classList.remove('open');
  });
}

/* ── Store open/closed toggle ── */
async function initStoreStatus() {
  const btn = document.getElementById('store-status-btn');
  if (!btn) return;
  try {
    const data = await api('/settings');
    setStoreStatus(data.store_open === '1' || data.store_open === 1, btn);
  } catch {}

  btn.addEventListener('click', async () => {
    const open = btn.dataset.open === '1';
    try {
      await api('/settings', { method: 'PUT', body: JSON.stringify({ store_open: open ? '0' : '1' }) });
      setStoreStatus(!open, btn);
      toast(!open ? 'Loja aberta' : 'Loja fechada', !open ? 'success' : 'error');
    } catch (e) { toast(e.message, 'error'); }
  });
}

function setStoreStatus(open, btn) {
  btn.dataset.open = open ? '1' : '0';
  btn.className = `store-status ${open ? 'open' : 'closed'}`;
  btn.innerHTML = `<span class="dot"></span>${open ? 'Loja aberta' : 'Loja fechada'}`;
}

/* ── Format helpers ── */
function fmtMoney(v) {
  return 'R$ ' + Number(v || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function fmtDate(s) {
  if (!s) return '—';
  const d = new Date(s.replace(' ', 'T') + 'Z');
  return d.toLocaleDateString('pt-BR', {timeZone: 'America/Sao_Paulo'}) + ' ' +
         d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', timeZone: 'America/Sao_Paulo' });
}
function fmtDateShort(s) {
  if (!s) return '—';
  return new Date(s.replace(' ', 'T') + 'Z').toLocaleDateString('pt-BR', {timeZone: 'America/Sao_Paulo'});
}
function fmtStatus(s, deliveryType) {
  const map = {
    new:        { label: 'Novo',       cls: 'badge-new' },
    accepted:   { label: 'Aceito',     cls: 'badge-accepted' },
    preparing:  { label: 'Preparando', cls: 'badge-preparing' },
    delivering: { label: 'A caminho',  cls: 'badge-delivering' },
    delivered:  { label: 'Entregue',   cls: 'badge-delivered' },
    cancelled:  { label: 'Cancelado',  cls: 'badge-cancelled' },
  };
  const m = map[s] || { label: s, cls: '' };
  const pickupLabel = deliveryType === 'pickup' ? { delivering: 'Pronto para retirada', delivered: 'Retirado' }[s] : null;
  return `<span class="badge ${m.cls}">${pickupLabel || m.label}</span>`;
}
function fmtPayment(p) {
  return { pix: 'PIX', credit_card: 'Cartão crédito', debit_card: 'Cartão débito', cash: 'Dinheiro', machine: 'Maquininha' }[p] || p || '—';
}
function fmtPaymentStatus(ps, pm, deliveryType) {
  if (ps === 'refunded') return '<span class="pay-st pay-st-refunded">↩ Estornado</span>';
  if (pm === 'cash' || pm === 'machine') return `<span class="pay-st pay-st-na">${deliveryType === 'pickup' ? 'No balcão' : 'Na entrega'}</span>`;
  if (ps === 'paid')    return '<span class="pay-st pay-st-paid">✓ Pago</span>';
  if (ps === 'failed')  return '<span class="pay-st pay-st-failed">✗ Falhou</span>';
  return '<span class="pay-st pay-st-pending">⏳ Aguardando</span>';
}

/* ── Modal helpers ── */
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

/* ── Status change (shared) ── */
/* Pergunta se o pedido pago foi estornado ao cancelar. Resolve: 'refund' | 'only' | null (voltar) */
function askRefund(pmLabel) {
  return new Promise(resolve => {
    const ov = document.createElement('div');
    ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px';
    ov.innerHTML = `<div style="background:#fff;color:#0f172a;border-radius:14px;max-width:380px;width:100%;padding:22px;box-shadow:0 20px 60px rgba(0,0,0,.35);font-family:inherit">
      <div style="font-size:17px;font-weight:700;margin-bottom:8px">Este pedido já foi pago</div>
      <div style="font-size:14px;color:#475569;margin-bottom:18px">Pagamento: <strong>${pmLabel}</strong>.<br>O valor foi devolvido (estornado) ao cliente?</div>
      <div style="display:flex;flex-direction:column;gap:8px">
        <button data-v="refund" class="btn btn-danger" style="padding:11px">Sim, foi estornado</button>
        <button data-v="only" class="btn" style="padding:11px;border:1px solid #cbd5e1;background:#fff">Não, só cancelar o pedido</button>
        <button data-v="" class="btn" style="padding:9px;background:none;border:none;color:#64748b">Voltar</button>
      </div></div>`;
    ov.addEventListener('click', e => {
      const b = e.target.closest('button[data-v]');
      if (!b && e.target !== ov) return;
      document.body.removeChild(ov); resolve(b ? (b.dataset.v || null) : null);
    });
    document.body.appendChild(ov);
  });
}

async function markRefunded(id) {
  if (!confirm('Confirmar que o valor deste pedido foi estornado ao cliente?')) return;
  try {
    await api(`/orders/${id}`, { method: 'PUT', body: JSON.stringify({ payment_status: 'refunded' }) });
    toast('Pagamento marcado como estornado');
    closeModal('modal-order');
    if (typeof loadOrders === 'function') loadOrders();
  } catch (e) { toast(e.message, 'error'); }
}

async function changeStatus(id, status) {
  if (!status) return;
  try {
    const body = { status };
    if (status === 'cancelled') {
      let o = null;
      try { o = await api(`/orders/${id}`); o = o.data || o; } catch {}
      if (o && o.payment_status === 'paid' && ['credit_card', 'debit_card', 'pix'].includes(o.payment_method)) {
        const choice = await askRefund(fmtPayment(o.payment_method));
        if (!choice) return;
        if (choice === 'refund') body.payment_status = 'refunded';
      }
    }
    await api(`/orders/${id}`, { method: 'PUT', body: JSON.stringify(body) });
    toast(body.payment_status === 'refunded' ? 'Pedido cancelado e marcado como estornado' : 'Status atualizado');
    if (typeof loadOrders === 'function') loadOrders();
    else if (typeof loadStats === 'function') loadStats();
  } catch (e) { toast(e.message, 'error'); }
}

function statusOptions(current) {
  return [
    {v:'new',l:'Novo'},{v:'accepted',l:'Aceito'},{v:'preparing',l:'Preparando'},
    {v:'delivering',l:'A caminho'},{v:'delivered',l:'Entregue'},{v:'cancelled',l:'Cancelado'},
  ].map(o => `<option value="${o.v}"${o.v===current?' selected':''}>${o.l}</option>`).join('');
}

function nextStatusBtn(id, current, deliveryType, compact = false) {
  const pickup = deliveryType === 'pickup';
  // Fluxo enxuto: Aceitar já vai direto para "Preparando"; entrega é finalizada sozinha pelo servidor.
  const flow = {
    new:        { next:'preparing',  label:'Aceitar' },
    accepted:   { next:'delivering', label:pickup ? 'Pronto para retirada' : 'Saiu p/ entrega' },
    preparing:  { next:'delivering', label:pickup ? 'Pronto para retirada' : 'Saiu p/ entrega' },
    delivering: { next:'delivered',  label:pickup ? 'Marcar retirado' : 'Marcar entregue' },
  };
  const badge = compact ? '' : fmtStatus(current, deliveryType);
  const step = flow[current];
  if (!step) return badge;
  const refuse = current === 'new'
    ? `<button class="btn-refuse" onclick="changeStatus(${id},'cancelled')">Recusar</button>`
    : '';
  const auto = current === 'delivering' && !pickup && !compact
    ? `<span class="auto-hint" title="O pedido é finalizado automaticamente 30 minutos depois da saída">⏱ finaliza sozinho</span>`
    : '';
  const tip = current === 'delivering' && !pickup ? ' title="Finaliza sozinho 30 min depois da saída"' : '';
  return `${badge}<button class="btn-next-step"${tip} onclick="changeStatus(${id},'${step.next}')">${step.label} →</button>${refuse}${auto}`;
}

/* ── Order details modal (shared) ── */
let _viewingOrder = null;

async function viewOrder(id) {
  const bodyEl   = document.getElementById('modal-order-body');
  const titleEl  = document.getElementById('modal-order-title');
  const footerEl = document.getElementById('modal-order-footer');
  if (!bodyEl) return;

  titleEl.textContent = 'Carregando…';
  bodyEl.innerHTML = '<div class="empty"><i data-lucide="loader-2" width="28" height="28" class="spin"></i></div>';
  footerEl.innerHTML = '<button class="btn btn-ghost" onclick="closeModal(\'modal-order\')">Fechar</button>';
  openModal('modal-order');
  lucide.createIcons();

  try {
    const o = _viewingOrder = await api(`/orders/${id}`);
    titleEl.textContent = `Pedido #${o.order_number}`;
    bodyEl.innerHTML = `
      <div class="info-grid">
        <div class="info-cell">
          <div class="ic-label">Cliente</div>
          <div class="ic-value">${o.customer_name}</div>
          <div class="ic-sub">${o.customer_phone || ''}</div>
          ${o.customer_email ? `<div class="ic-sub">${o.customer_email}</div>` : ''}
        </div>
        <div class="info-cell">
          <div class="ic-label">Recebimento</div>
          <div class="ic-value">${o.delivery_type === 'pickup' ? 'Retirada no balcão' : o.address_street ? o.address_street + ', ' + (o.address_number||'s/n') : '—'}</div>
          <div class="ic-sub">${o.address_neighborhood||''}${o.address_cep ? ' · CEP '+o.address_cep : ''}</div>
          ${o.address_complement ? `<div class="ic-sub">${o.address_complement}</div>` : ''}
          ${o.address_reference  ? `<div class="ic-sub" style="color:var(--fg-3)">Ref: ${o.address_reference}</div>` : ''}
        </div>
        <div class="info-cell">
          <div class="ic-label">Pagamento</div>
          <div class="ic-value">${fmtPayment(o.payment_method)}</div>
          <div style="margin-top:5px">${fmtPaymentStatus(o.payment_status, o.payment_method, o.delivery_type)}</div>
        </div>
        <div class="info-cell">
          <div class="ic-label">Status</div>
          <div class="ic-value">${fmtStatus(o.status, o.delivery_type)}</div>
        </div>
        ${o.notes ? `<div class="info-cell" style="grid-column:1/-1"><div class="ic-label">Observações</div><div style="font-size:13px;background:var(--surface-2,#F8FAFC);padding:10px 12px;border-radius:8px;margin-top:4px;border:1px solid var(--border)">${o.notes}</div></div>` : ''}
      </div>
      <div class="divider"></div>
      <div style="font-size:10.5px;font-weight:700;color:var(--fg-3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:10px">Itens do pedido</div>
      <ul class="order-items-list">
        ${(o.items||[]).map(i=>`<li><span class="qty">${i.quantity}x</span><span style="flex:1;font-weight:500">${i.product_name}</span><span class="price">${fmtMoney(i.total)}</span></li>`).join('')}
      </ul>
      <div style="margin-top:14px;border-top:1px solid var(--border);padding-top:12px">
        <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--fg-2);margin-bottom:5px"><span>Subtotal</span><span>${fmtMoney(o.subtotal)}</span></div>
        ${parseFloat(o.discount) > 0 ? `<div style="display:flex;justify-content:space-between;font-size:12.5px;color:#16A34A;margin-bottom:5px"><span>Cupom ${o.coupon_code}</span><span>- ${fmtMoney(o.discount)}</span></div>` : ''}
        <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--fg-2);margin-bottom:8px"><span>Taxa de entrega</span><span>${fmtMoney(o.delivery_fee)}</span></div>
        <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800"><span>Total</span><span>${fmtMoney(o.total)}</span></div>
      </div>`;
    footerEl.innerHTML = `
      <button class="btn btn-ghost" onclick="closeModal('modal-order')">Fechar</button>
      <div style="display:flex;align-items:center;gap:8px;flex:1;flex-wrap:wrap">
        ${nextStatusBtn(o.id,o.status,o.delivery_type)}
        ${o.status!=='delivered'&&o.status!=='cancelled'?`<button class="btn btn-sm btn-danger" onclick="changeStatus(${o.id},'cancelled');closeModal('modal-order')">Cancelar pedido</button>`:''}
        ${o.status==='cancelled'&&o.payment_status==='paid'&&['credit_card','debit_card','pix'].includes(o.payment_method)?`<button class="btn btn-sm" style="background:#EDE9FE;color:#5B21B6;border:none" onclick="markRefunded(${o.id})">↩ Marcar como estornado</button>`:''}
      </div>
      <button class="btn btn-ghost btn-sm" onclick="printOrder(_viewingOrder)"><i data-lucide="printer" width="14" height="14"></i> Imprimir</button>
      <button class="btn btn-sm" style="background:#25D366;color:#fff;border:none;gap:5px" onclick="shareOrderWhatsapp(_viewingOrder)"><i data-lucide="message-circle" width="14" height="14"></i> WhatsApp</button>
      <button class="btn btn-sm" style="background:#ef4444;color:#fff;border:none;gap:5px;margin-left:auto" onclick="deleteOrder(${o.id})"><i data-lucide="trash-2" width="14" height="14"></i> Excluir</button>`;
  } catch (e) {
    bodyEl.innerHTML = `<div class="empty"><p style="color:var(--red)">${e.message}</p></div>`;
  }
  lucide.createIcons();
}

async function deleteOrder(id) {
  if (!confirm('Excluir este pedido? Esta ação não pode ser desfeita.')) return;
  try {
    await api(`/orders/${id}`, { method: 'DELETE' });
    closeModal('modal-order');
    if (typeof loadOrders === 'function') loadOrders();
  } catch (e) {
    alert('Erro ao excluir: ' + e.message);
  }
}

/* ── Print comanda — estilo Zé Delivery ── */
function printOrder(o) {
  if (!o) return;
  const items = (o.items||[]).map(i => `
    <div class="item-row">
      <span class="item-qty">${i.quantity}x</span>
      <span class="item-name">${i.product_name}</span>
      <span class="item-price">${fmtMoney(i.total)}</span>
    </div>`).join('');

  const w = window.open('', '_blank', 'width=420,height=700');
  w.document.write(`<!DOCTYPE html><html lang="pt-BR"><head>
<meta charset="UTF-8"><title>Comanda #${o.order_number}</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#fff;color:#111;max-width:380px;margin:0 auto}
.hd{background:#FF6B00;color:#fff;padding:18px 20px 14px;text-align:center}
.hd .logo{font-size:20px;font-weight:800;letter-spacing:-.4px}
.hd .sub{font-size:10.5px;font-weight:600;opacity:.85;text-transform:uppercase;letter-spacing:.1em;margin-top:2px}
.order-badge{background:#111;color:#fff;margin:0 16px;border-radius:10px;padding:12px 16px}
.ob-label{font-size:10px;font-weight:700;color:#FF6B00;text-transform:uppercase;letter-spacing:.1em}
.ob-num{font-size:26px;font-weight:800;margin-top:2px;letter-spacing:-.5px}
.ob-time{font-size:11px;color:#aaa;margin-top:2px}
.sec{padding:12px 16px;border-top:1px dashed #e5e5e5}
.sec-title{font-size:9.5px;font-weight:700;color:#FF6B00;text-transform:uppercase;letter-spacing:.1em;margin-bottom:7px}
.info-row{font-size:13px;margin-bottom:3px;line-height:1.4}
.item-row{display:flex;align-items:flex-start;gap:8px;padding:5px 0;font-size:13px;border-top:1px solid #f5f5f5}
.item-row:first-child{border-top:none}
.item-qty{background:#FF6B00;color:#fff;font-weight:800;font-size:11px;padding:2px 7px;border-radius:4px;white-space:nowrap;margin-top:1px;flex-shrink:0}
.item-name{flex:1;font-weight:500}
.item-price{font-weight:700;white-space:nowrap}
.totals{background:#fafafa;padding:12px 16px;border-top:1px dashed #e5e5e5}
.tot-row{display:flex;justify-content:space-between;font-size:12.5px;color:#666;margin-bottom:5px}
.tot-final{display:flex;justify-content:space-between;font-size:18px;font-weight:800;margin-top:8px;padding-top:8px;border-top:2px solid #111}
.foot{padding:12px 16px;text-align:center;border-top:1px dashed #e5e5e5}
.pay-badge{display:inline-block;background:#FF6B00;color:#fff;font-size:11.5px;font-weight:700;padding:4px 14px;border-radius:20px;text-transform:uppercase;letter-spacing:.05em}
.notes{margin-top:9px;font-size:12px;color:#555;background:#fff8f0;border:1px solid #ffe4cc;border-radius:8px;padding:8px 12px;text-align:left}
@media print{body{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head><body>
<div class="hd"><div class="logo">🍺 PLANTÃO DA CERVEJA</div><div class="sub">Delivery de Bebidas</div></div>
<div class="order-badge"><div class="ob-label">Pedido</div><div class="ob-num">#${o.order_number}</div><div class="ob-time">${fmtDate(o.created_at)}</div></div>
<div class="sec"><div class="sec-title">Cliente</div>
  <div class="info-row"><strong>${o.customer_name}</strong></div>
  ${o.customer_phone ? `<div class="info-row">${o.customer_phone}</div>` : ''}
  ${o.customer_email ? `<div class="info-row">${o.customer_email}</div>` : ''}
</div>
<div class="sec"><div class="sec-title">Recebimento</div>
  ${o.address_street
    ? `<div class="info-row"><strong>${o.address_street}, ${o.address_number||'s/n'}</strong></div>
       ${o.address_neighborhood ? `<div class="info-row">${o.address_neighborhood}${o.address_cep?' · CEP '+o.address_cep:''}</div>` : ''}
       ${o.address_complement  ? `<div class="info-row">${o.address_complement}</div>` : ''}
       ${o.address_reference   ? `<div class="info-row" style="color:#888">Ref: ${o.address_reference}</div>` : ''}`
    : '<div class="info-row">Retirada no local</div>'}
</div>
<div class="sec"><div class="sec-title">Itens</div>${items}</div>
<div class="totals">
  <div class="tot-row"><span>Subtotal</span><span>${fmtMoney(o.subtotal)}</span></div>
  ${parseFloat(o.discount) > 0 ? `<div class="tot-row"><span>Cupom ${o.coupon_code}</span><span>- ${fmtMoney(o.discount)}</span></div>` : ''}
  <div class="tot-row"><span>Taxa de entrega</span><span>${fmtMoney(o.delivery_fee)}</span></div>
  <div class="tot-final"><span>TOTAL</span><span>${fmtMoney(o.total)}</span></div>
</div>
<div class="foot">
  <div class="pay-badge">${fmtPayment(o.payment_method)}</div>
  ${o.notes ? `<div class="notes">📝 ${o.notes}</div>` : ''}
</div>
</body></html>`);
  w.document.close();
  w.focus();
  setTimeout(() => { w.print(); }, 600);
}

/* ── WhatsApp share ── */
function shareOrderWhatsapp(o) {
  if (!o) return;
  const phone = (o.customer_phone || '').replace(/\D/g, '');
  const items = (o.items||[]).map(i => `• ${i.quantity}x ${i.product_name} — ${fmtMoney(i.total)}`).join('\n');
  const addr  = o.address_street
    ? `${o.address_street}, ${o.address_number||'s/n'}${o.address_neighborhood ? ' — ' + o.address_neighborhood : ''}`
    : 'Retirada no local';
  const text  = `🍺 *Pedido #${o.order_number} — Plantão da Cerveja*\n\n`
    + `*Cliente:* ${o.customer_name}\n`
    + `*Fone:* ${o.customer_phone || '—'}\n`
    + `*Endereço:* ${addr}\n`
    + (o.address_reference ? `*Ref:* ${o.address_reference}\n` : '')
    + `\n*Itens:*\n${items}\n\n`
    + `*Subtotal:* ${fmtMoney(o.subtotal)}\n`
    + (parseFloat(o.discount) > 0 ? `*Cupom ${o.coupon_code}:* - ${fmtMoney(o.discount)}\n` : '')
    + (parseFloat(o.delivery_fee) > 0 ? `*Entrega:* ${fmtMoney(o.delivery_fee)}\n` : '')
    + `*Total:* ${fmtMoney(o.total)}\n`
    + `*Pagamento:* ${fmtPayment(o.payment_method)}`;
  window.open(`https://wa.me/${phone}?text=${encodeURIComponent(text)}`, '_blank');
}

/* ── Push notifications ── */
let _pushReg = null;

async function initPushSW() {
  if (!('serviceWorker' in navigator) || !('PushManager' in window)) return null;
  try {
    _pushReg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    return _pushReg;
  } catch { return null; }
}

function _b64uToUint8(b) {
  const pad = '='.repeat((4 - b.length % 4) % 4);
  const raw = atob((b + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from(raw, c => c.charCodeAt(0));
}

async function subscribePush() {
  const reg = _pushReg || await initPushSW();
  if (!reg) return false;
  try {
    const existing = await reg.pushManager.getSubscription();
    if (existing) { await _savePushSub(existing); return true; }
    const { public_key } = await api('/push');
    const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: _b64uToUint8(public_key) });
    await _savePushSub(sub);
    return true;
  } catch (e) { console.warn('Push subscribe failed:', e); return false; }
}

async function _savePushSub(sub) {
  await api('/push', { method: 'POST', body: JSON.stringify(sub.toJSON()) });
}

/* Alarme alto de novo pedido: sirene (onda dente-de-serra, volume máximo) + vibração */
let _alarmCtx;
function alertsMuted() { try { return localStorage.getItem('alertsMuted') === '1'; } catch { return false; } }
/* Sons disponíveis (escolha por aparelho em Configurações → Som do alerta) */
const ALERT_SOUNDS = {
  sino:       { label: 'Sino suave',          desc: 'Três badaladas macias' },
  campainha:  { label: 'Campainha (ding-dong)', desc: 'Dois tons, tipo porta de loja' },
  notificacao:{ label: 'Notificação',         desc: 'Notas curtas subindo, estilo celular' },
  caixa:      { label: 'Caixa registradora',  desc: 'Ka-ching de venda' },
  bipe:       { label: 'Bipe discreto',       desc: 'Bipes curtos e baixos' },
  sirene:     { label: 'Sirene (alta)',       desc: 'A sirene forte de antes' },
};
const ALERT_VOLS = { baixo: 0.35, medio: 0.7, alto: 1.0 };
function getAlertSound() { try { const v = localStorage.getItem('alertSound'); return ALERT_SOUNDS[v] ? v : 'sino'; } catch { return 'sino'; } }
function getAlertVol()   { try { const v = localStorage.getItem('alertVol');   return ALERT_VOLS[v] ? v : 'medio'; } catch { return 'medio'; } }

// nota com ataque rápido e queda exponencial (soa como sino/campainha)
function _note(ctx, out, t, freq, dur, vol, type, partials) {
  (partials || [[1, 1]]).forEach(([mult, amp]) => {
    const osc = ctx.createOscillator(), g = ctx.createGain();
    osc.type = type || 'sine';
    osc.frequency.setValueAtTime(freq * mult, t);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(vol * amp, t + 0.008);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    osc.connect(g); g.connect(out);
    osc.start(t); osc.stop(t + dur + 0.05);
  });
}
const _SOUND_FN = {
  sino(ctx, out, t0) {
    [0, 1.2, 2.4].forEach(d => _note(ctx, out, t0 + d, 784, 1.6, 0.5, 'sine', [[1, 1], [2.76, 0.35], [5.4, 0.12]]));
  },
  campainha(ctx, out, t0) {
    [0, 1.6].forEach(d => {
      _note(ctx, out, t0 + d,        659, 0.9, 0.6, 'sine', [[1, 1], [2, 0.25]]);
      _note(ctx, out, t0 + d + 0.55, 523, 1.1, 0.6, 'sine', [[1, 1], [2, 0.25]]);
    });
  },
  notificacao(ctx, out, t0) {
    [0, 1.3].forEach(d => [784, 988, 1175].forEach((f, i) => _note(ctx, out, t0 + d + i * 0.17, f, 0.35, 0.45, 'triangle')));
  },
  caixa(ctx, out, t0) {
    [0, 1.6].forEach(d => {
      _note(ctx, out, t0 + d,        1568, 0.12, 0.35, 'square');
      _note(ctx, out, t0 + d + 0.09, 2093, 1.1,  0.45, 'sine', [[1, 1], [1.5, 0.5], [2, 0.25]]);
      _note(ctx, out, t0 + d + 0.09, 2637, 0.9,  0.25, 'sine');
    });
  },
  bipe(ctx, out, t0) {
    for (let i = 0; i < 4; i++) _note(ctx, out, t0 + i * 0.45, 880, 0.18, 0.4, 'sine');
  },
};

function _alarmEnv() {
  if (!_alarmCtx) _alarmCtx = new (window.AudioContext || window.webkitAudioContext)();
  const ctx = _alarmCtx;
  if (ctx.state === 'suspended') ctx.resume();
  const comp = ctx.createDynamicsCompressor();
  comp.threshold.value = -24; comp.knee.value = 12; comp.ratio.value = 12;
  comp.attack.value = 0.003; comp.release.value = 0.15;
  const master = ctx.createGain();
  master.gain.value = ALERT_VOLS[getAlertVol()];
  comp.connect(master); master.connect(ctx.destination);
  return { ctx, comp };
}
// toca um som específico (usado na tela de configurações para pré-ouvir)
function previewAlertSound(id) {
  try {
    const { ctx, comp } = _alarmEnv();
    if (id === 'sirene') _sirenAlta(ctx, comp); else _SOUND_FN[id](ctx, comp, ctx.currentTime + 0.02);
  } catch {}
}

function playAlarm() {
  if (alertsMuted()) return;
  try {
    const { ctx, comp } = _alarmEnv();
    const snd = getAlertSound();
    if (snd !== 'sirene') {
      _SOUND_FN[snd](ctx, comp, ctx.currentTime + 0.02);
      if (navigator.vibrate) navigator.vibrate([300, 150, 300]);
      return;
    }
    _sirenAlta(ctx, comp);
  } catch {}
}
function _sirenAlta(ctx, comp) {
  try {
    const t0 = ctx.currentTime;
    const BEEPS = 14;          // ~4,5 segundos
    const STEP  = 0.32;
    for (let i = 0; i < BEEPS; i++) {
      const t = t0 + i * STEP;
      const hi = i % 2 === 0;
      // duas camadas (fundamental + oitava) para soar estridente
      [[hi ? 1400 : 950, 'sawtooth', 0.9], [hi ? 2800 : 1900, 'square', 0.35]].forEach(([f, type, vol]) => {
        const osc = ctx.createOscillator();
        const g = ctx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(f, t);
        osc.frequency.linearRampToValueAtTime(f * 1.12, t + STEP * 0.9);
        g.gain.setValueAtTime(0.0001, t);
        g.gain.linearRampToValueAtTime(vol, t + 0.01);
        g.gain.setValueAtTime(vol, t + STEP * 0.8);
        g.gain.linearRampToValueAtTime(0.0001, t + STEP * 0.98);
        osc.connect(g); g.connect(comp);
        osc.start(t); osc.stop(t + STEP);
      });
    }
    if (navigator.vibrate) navigator.vibrate([400, 150, 400, 150, 400, 150, 800]);
  } catch {}
}

/* Repete o alarme enquanto houver pedido "novo" (status new) aguardando aceite */
let _alarmLoop = null;
function setAlarmActive(active) {
  if (alertsMuted()) active = false;
  if (active && !_alarmLoop) {
    _alarmLoop = setInterval(playAlarm, 6000);   // 4,5s de sirene + pausa
  } else if (!active && _alarmLoop) {
    clearInterval(_alarmLoop); _alarmLoop = null;
  }
}

function sendBrowserNotification(count) {
  if (alertsMuted()) return;
  if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return;
  new Notification('🍺 NOVO PEDIDO!', {
    body: `${count} pedido(s) aguardando confirmação`,
    icon: '../favicon-icone.webp',
    tag: 'new-order',
    renotify: true,
    requireInteraction: true,
    vibrate: [400, 150, 400, 150, 400, 150, 800],
  });
}

async function toggleAlerts() {
  if (alertsMuted()) {
    try { localStorage.removeItem('alertsMuted'); } catch {}
    playAlarm();
    try { await subscribePush(); } catch {}
    toast('🔔 Alertas reativados');
  } else {
    try { localStorage.setItem('alertsMuted', '1'); } catch {}
    setAlarmActive(false);
    if (_alarmCtx) { try { _alarmCtx.close(); } catch {} _alarmCtx = null; }
    if (typeof stopFlash === 'function') stopFlash();
    if (navigator.vibrate) navigator.vibrate(0);
    try {
      const reg = _pushReg || await initPushSW();
      const sub = reg && await reg.pushManager.getSubscription();
      if (sub) await sub.unsubscribe();
    } catch {}
    toast('🔕 Alertas desativados neste aparelho');
  }
  updateNotifyBtn();
}

async function askNotifyPermission() {
  try { localStorage.removeItem('alertsMuted'); } catch {}
  playAlarm();
  if (!('Notification' in window)) { toast('Som ativado!'); return; }
  const p = await Notification.requestPermission();
  if (p === 'granted') {
    const ok = await subscribePush();
    toast(ok ? '🔔 Alertas push ativados! Funciona mesmo com a aba fechada.' : '🔔 Alertas ativados no browser!');
  } else {
    toast('🔔 Som ativado! (permissão de notificação negada)');
  }
  updateNotifyBtn();
}

function updateNotifyBtn() {
  const btn = document.getElementById('btn-notify');
  if (!btn) return;
  if (!('Notification' in window)) { btn.style.display = 'none'; return; }
  if (Notification.permission === 'granted' && alertsMuted()) {
    btn.innerHTML = '<i data-lucide="bell-off" width="14" height="14"></i> Alertas desativados';
    btn.style.color = 'var(--red, #ef4444)';
    btn.disabled = false;
    btn.title = 'Clique para reativar os alertas';
    btn.onclick = toggleAlerts;
  } else if (Notification.permission === 'granted') {
    btn.innerHTML = '<i data-lucide="bell" width="14" height="14"></i> Alertas ativos';
    btn.style.color = 'var(--green)';
    btn.disabled = false;
    btn.title = 'Clique para desativar os alertas';
    btn.onclick = toggleAlerts;
  } else {
    btn.innerHTML = '<i data-lucide="bell-off" width="14" height="14"></i> Ativar alertas';
    btn.style.color = '';
    btn.disabled = false;
    btn.onclick = askNotifyPermission;
  }
  lucide.createIcons();
}

/* Vigia global: em páginas sem monitor próprio (produtos, estoque, etc.) também toca o alarme */
function initGlobalOrderWatch() {
  if (window.__ownAlarm) return;          // dashboard/pedidos já cuidam disso
  let last = -1;
  const tick = async () => {
    try {
      const r = await api('/orders?status=new&limit=1');
      const n = Number(r.total || 0);
      const badge = document.getElementById('new-count');
      if (badge) { badge.textContent = n; badge.style.display = n > 0 ? '' : 'none'; }
      if (last >= 0 && n > last) { playAlarm(); sendBrowserNotification(n); toast(`${n - last} novo(s) pedido(s) aguardando`); }
      else if (last < 0 && n > 0) playAlarm();   // já tinha pedido esperando ao abrir a página
      last = n;
      setAlarmActive(n > 0);
    } catch {}
  };
  tick();
  setInterval(tick, 15000);
}

/* ── Init on load ── */
document.addEventListener('DOMContentLoaded', () => {
  if (!authGuard()) return;
  initGlobalOrderWatch();
  initSidebar();
  initStoreStatus();
  initPushSW();
  document.querySelectorAll('[data-logout]').forEach(el => el.addEventListener('click', logout));
  if (typeof lucide !== 'undefined') lucide.createIcons();
});
