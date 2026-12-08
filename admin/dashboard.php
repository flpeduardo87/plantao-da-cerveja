<?php require 'auth_check.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard · Plantão Admin</title>
<link rel="icon" href="../favicon-icone.webp">
<link rel="stylesheet" href="assets/style.css?v=13">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<script src="assets/lucide.min.js"></script>
</head>
<body>
<div id="toast"></div>

<!-- Modal: detalhes do pedido -->
<div class="modal-backdrop" id="modal-order">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-order-title">Pedido</h3>
      <button class="btn-icon borderless" onclick="closeModal('modal-order')"><i data-lucide="x" width="16" height="16"></i></button>
    </div>
    <div class="modal-body" id="modal-order-body"></div>
    <div class="modal-footer" id="modal-order-footer">
      <button class="btn btn-ghost" onclick="closeModal('modal-order')">Fechar</button>
    </div>
  </div>
</div>

<div class="layout">

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
<img src="../favicon-icone.webp" alt="Plantão" style="border-radius:50%">
      <div><span>Plantão da Cerveja</span><small>Painel Admin</small></div>
    </div>
    <nav>
      <div class="nav-section">Principal</div>
      <a class="nav-link active" href="painel"><i data-lucide="layout-dashboard" width="16" height="16"></i> Dashboard</a>
      <a class="nav-link" href="pedidos"><i data-lucide="package" width="16" height="16"></i> Pedidos <span class="badge" id="new-count" style="display:none">0</span></a>
      <div class="nav-section">Catálogo</div>
      <a class="nav-link" href="produtos"><i data-lucide="box" width="16" height="16"></i> Produtos</a>
      <a class="nav-link" href="categorias"><i data-lucide="tag" width="16" height="16"></i> Categorias</a>
      <a class="nav-link" href="estoque"><i data-lucide="warehouse" width="16" height="16"></i> Estoque</a>
      <div class="nav-section">Análises</div>
      <a class="nav-link" href="relatorios"><i data-lucide="bar-chart-2" width="16" height="16"></i> Relatórios</a>
      <div class="nav-section">Sistema</div>
      <a class="nav-link" href="configuracoes"><i data-lucide="settings" width="16" height="16"></i> Configurações</a>
    </nav>
    <div class="sidebar-footer">
      <button class="btn-logout" data-logout><i data-lucide="log-out" width="14" height="14"></i> Sair</button>
    </div>
  </aside>

  <div class="main">
    <div class="topbar">
      <button class="hamburger" id="hamburger"><i data-lucide="menu" width="24" height="24"></i></button>
      <h1>Dashboard</h1>
      <div class="topbar-right">
        <a class="btn btn-sm btn-ghost" href="https://plantaodacerveja.com.br" target="_blank" rel="noopener"><i data-lucide="external-link" width="14" height="14"></i><span class="lbl"> Ver loja</span></a>
        <button id="btn-notify" class="btn btn-sm btn-ghost" onclick="askNotifyPermission()"><i data-lucide="bell-off" width="14" height="14"></i> Ativar alertas</button>
        <button class="store-status closed" id="store-status-btn" data-open="0">
          <span class="dot"></span>Carregando…
        </button>
      </div>
    </div>

    <div class="page">
      <div class="period-tabs">
        <button class="period-tab active" data-period="today">Hoje</button>
        <button class="period-tab" data-period="week">7 dias</button>
        <button class="period-tab" data-period="month">30 dias</button>
        <button class="period-tab" data-period="current_month">Este mês</button>
      </div>

      <div class="stats-grid">
        <div class="stat-tile amber">
          <div class="st-icon"><i data-lucide="shopping-bag" width="18" height="18"></i></div>
          <div class="label">Pedidos</div>
          <div class="value" id="stat-today">—</div>
          <div class="sub" id="sub-orders">No período</div>
        </div>
        <div class="stat-tile green">
          <div class="st-icon"><i data-lucide="banknote" width="18" height="18"></i></div>
          <div class="label">Receita</div>
          <div class="value" id="stat-revenue">—</div>
          <div class="sub" id="sub-revenue">Pedidos entregues</div>
        </div>
        <div class="stat-tile purple">
          <div class="st-icon"><i data-lucide="receipt" width="18" height="18"></i></div>
          <div class="label">Ticket médio</div>
          <div class="value" id="stat-ticket">—</div>
          <div class="sub">Por pedido entregue</div>
        </div>
        <div class="stat-tile blue">
          <div class="st-icon"><i data-lucide="clock" width="18" height="18"></i></div>
          <div class="label">Em andamento</div>
          <div class="value" id="stat-active">—</div>
          <div class="sub">Agora · aceitos, preparando, a caminho</div>
        </div>
        <div class="stat-tile red">
          <div class="st-icon"><i data-lucide="bell" width="18" height="18"></i></div>
          <div class="label">Aguardando</div>
          <div class="value" id="stat-new">—</div>
          <div class="sub">Agora · novos pedidos</div>
        </div>
      </div>

      <div class="card" style="margin-bottom:16px">
        <div class="card-header">
          <div class="ch-icon green"><i data-lucide="bar-chart-2" width="14" height="14"></i></div>
          <h2 id="chart-title">Receita por dia</h2>
          <span style="font-size:11.5px;color:var(--fg-3)" id="chart-note">Pedidos entregues</span>
        </div>
        <div class="card-body">
          <div id="rev-chart" style="display:flex;align-items:flex-end;gap:4px;height:170px"></div>
        </div>
      </div>

      <div class="report-grid">
        <div class="card">
          <div class="card-header">
            <h2>Pedidos do período</h2>
            <a href="pedidos" class="btn btn-ghost btn-sm">Ver todos</a>
          </div>
          <div class="tbl-wrap">
            <table>
              <thead>
                <tr><th>Pedido</th><th>Cliente</th><th>Total</th><th>Status</th><th>Horário</th><th></th></tr>
              </thead>
              <tbody id="recent-tbody">
                <tr><td colspan="6"><div class="empty"><i data-lucide="loader-2" width="28" height="28" class="spin"></i><p>Carregando…</p></div></td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <div class="ch-icon amber"><i data-lucide="trending-up" width="14" height="14"></i></div>
            <h2>Mais vendidos</h2>
            <span style="font-size:11.5px;color:var(--fg-3)">Unidades no período</span>
          </div>
          <div class="card-body">
            <div class="prog-wrap" id="top-products"><div class="empty"><p>Carregando…</p></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="assets/app.js?v=19"></script>
<script>
window.__ownAlarm = true;
let lastNewCount = 0;
let audioCtx;

/* Simple chime for dashboard (app.js askNotifyPermission calls this as fallback) */
function beep() { playAlarm(); }

const TZ = 'America/Sao_Paulo';
let period = 'today';
try { const p = localStorage.getItem('dashPeriod'); if (['today','week','month','current_month'].includes(p)) period = p; } catch {}
let cache = [];

const ts = o => new Date(String(o.created_at).replace(' ', 'T') + 'Z');
const dayKey = d => d.toLocaleDateString('en-CA', { timeZone: TZ });          // aaaa-mm-dd
const hourOf = d => parseInt(d.toLocaleTimeString('en-GB', { hour: '2-digit', hour12: false, timeZone: TZ }), 10) % 24;
const dayLabel = k => k.slice(8) + '/' + k.slice(5, 7);
const WEEK = ['dom','seg','ter','qua','qui','sex','sáb'];

/** Dias (aaaa-mm-dd, fuso de Brasília) do período e do período anterior de mesmo tamanho. */
function periodDays(p) {
  const today = dayKey(new Date());
  const shift = (k, n) => { const d = new Date(k + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
  let n = p === 'today' ? 1 : p === 'week' ? 7 : p === 'month' ? 30 : parseInt(today.slice(8), 10);
  const cur = Array.from({ length: n }, (_, i) => shift(today, i - n + 1));
  const prev = Array.from({ length: n }, (_, i) => shift(cur[0], i - n));
  return { cur, prev };
}

const sumDelivered = list => list.filter(o => o.status === 'delivered').reduce((s, o) => s + parseFloat(o.total || 0), 0);

function trend(now, before, label) {
  if (!before) return 'Pedidos entregues';
  const pct = Math.round((now - before) / before * 100);
  return (pct >= 0 ? '▲ ' : '▼ ') + Math.abs(pct) + '% ' + label;
}

function renderChart(list, days) {
  const box = document.getElementById('rev-chart');
  const todayMode = days.length === 1;
  const slots = todayMode ? Array.from({ length: 24 }, (_, h) => h) : days;
  const rev = new Map(slots.map(k => [k, 0])), cnt = new Map(slots.map(k => [k, 0]));
  list.forEach(o => {
    const t = ts(o), k = todayMode ? hourOf(t) : dayKey(t);
    if (!rev.has(k) || o.status === 'cancelled') return;
    cnt.set(k, cnt.get(k) + 1);
    if (o.status === 'delivered') rev.set(k, rev.get(k) + parseFloat(o.total || 0));
  });
  document.getElementById('chart-title').textContent = todayMode ? 'Receita por hora' : 'Receita por dia';
  const max = Math.max(...rev.values(), 0.01), best = Math.max(...rev.values());
  const step = slots.length > 14 ? 5 : 1;
  box.innerHTML = slots.map((k, i) => {
    const v = rev.get(k), n = cnt.get(k), h = Math.max(Math.round(v / max * 110), v > 0 ? 4 : 2);
    const label = todayMode ? k + 'h' : slots.length <= 7 ? WEEK[new Date(k + 'T12:00:00Z').getUTCDay()] + ' ' + dayLabel(k) : dayLabel(k);
    const show = (slots.length - 1 - i) % step === 0 || todayMode && k % 3 === 0;
    return `<div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:3px" title="${label}: ${fmtMoney(v)} · ${n} pedido(s)">
      <span style="font-size:10px;font-weight:600;color:var(--fg-2);white-space:nowrap;visibility:${v > 0 && slots.length <= 14 ? 'visible' : 'hidden'}">${v >= 1000 ? (v / 1000).toFixed(1).replace('.', ',') + 'k' : Math.round(v)}</span>
      <div style="width:100%;max-width:56px;height:${h}px;border-radius:4px 4px 0 0;background:${v > 0 && v === best ? '#F5B800' : '#FCDA24'};opacity:${v > 0 ? 1 : .35}"></div>
      <span style="font-size:10px;color:var(--fg-3);font-weight:600;white-space:nowrap;visibility:${show ? 'visible' : 'hidden'}">${label}</span>
    </div>`;
  }).join('');
}

function render() {
  const { cur, prev } = periodDays(period);
  const inDays = days => cache.filter(o => days.includes(dayKey(ts(o))));
  const list = inDays(cur), before = inDays(prev);
  const alive = list.filter(o => o.status !== 'cancelled');
  const delivered = list.filter(o => o.status === 'delivered');
  const revenue = sumDelivered(list), revenueBefore = sumDelivered(before);
  const cancelled = list.length - alive.length;
  const vs = period === 'today' ? 'vs ontem' : 'vs período anterior';

  document.getElementById('stat-today').textContent   = alive.length;
  document.getElementById('sub-orders').textContent   = cancelled ? cancelled + ' cancelado(s) fora da conta' : 'Sem cancelamentos';
  document.getElementById('stat-revenue').textContent = fmtMoney(revenue);
  document.getElementById('sub-revenue').textContent  = trend(revenue, revenueBefore, vs);
  document.getElementById('stat-ticket').textContent  = delivered.length ? fmtMoney(revenue / delivered.length) : '—';

  renderChart(list, cur);

  const rows = list.slice().sort((a, b) => ts(b) - ts(a)).slice(0, 10);
  const tbody = document.getElementById('recent-tbody');
  tbody.innerHTML = rows.length ? rows.map(o => `
      <tr>
        <td><strong>#${o.order_number}</strong></td>
        <td>${o.customer_name}</td>
        <td><strong>${fmtMoney(o.total)}</strong></td>
        <td>${fmtStatus(o.status, o.delivery_type)}</td>
        <td style="white-space:nowrap;font-size:12px;color:var(--fg-2)">${fmtDate(o.created_at)}</td>
        <td><button class="btn btn-ghost btn-sm" onclick="viewOrder(${o.id})">Detalhes</button></td>
      </tr>`).join('')
    : '<tr><td colspan="6"><div class="empty"><i data-lucide="inbox" width="28" height="28"></i><p>Nenhum pedido neste período</p></div></td></tr>';

  const map = {};
  alive.forEach(o => (o.items || []).forEach(i => { map[i.product_name] = (map[i.product_name] || 0) + (parseInt(i.quantity) || 1); }));
  const top = Object.entries(map).sort((a, b) => b[1] - a[1]).slice(0, 6);
  const topMax = top.length ? top[0][1] : 1;
  document.getElementById('top-products').innerHTML = top.length ? top.map(([name, q]) => `
      <div class="prog-row">
        <span class="prog-label" style="min-width:0;flex:1.2" title="${name.replace(/"/g, '&quot;')}">${name}</span>
        <div class="prog-bar" style="flex:1"><div class="prog-bar-fill" style="width:${Math.round(q / topMax * 100)}%;background:#FCDA24"></div></div>
        <span class="prog-val" style="min-width:32px">${q}</span>
      </div>`).join('') : '<div class="empty"><p>Sem vendas neste período</p></div>';
  lucide.createIcons();
}

async function loadStats() {
  try {
    const all = await api('/orders?limit=1000');
    cache = all.data || [];

    const active = cache.filter(o => ['accepted','preparing','delivering'].includes(o.status)).length;
    const newOrders = cache.filter(o => o.status === 'new').length;
    document.getElementById('stat-active').textContent = active;
    document.getElementById('stat-new').textContent    = newOrders;

    const badge = document.getElementById('new-count');
    if (newOrders > 0) { badge.textContent = newOrders; badge.style.display = ''; }
    else badge.style.display = 'none';

    if (newOrders > lastNewCount && lastNewCount >= 0) {
      beep();
      sendBrowserNotification(newOrders);
      toast(`${newOrders - lastNewCount} novo(s) pedido(s) aguardando`);
    }
    lastNewCount = newOrders;
    setAlarmActive(newOrders > 0);
    render();
  } catch (e) { console.error(e); }
}

document.querySelectorAll('.period-tab').forEach(btn => {
  btn.classList.toggle('active', btn.dataset.period === period);
  btn.addEventListener('click', () => {
    period = btn.dataset.period;
    try { localStorage.setItem('dashPeriod', period); } catch {}
    document.querySelectorAll('.period-tab').forEach(b => b.classList.toggle('active', b === btn));
    render();
  });
});

loadStats();
setInterval(loadStats, 15000);
updateNotifyBtn();
</script>
</body>
</html>
