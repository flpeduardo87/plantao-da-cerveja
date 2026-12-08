<?php require 'auth_check.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Configurações · Plantão Admin</title>
<link rel="icon" href="../favicon-icone.webp">
<link rel="stylesheet" href="assets/style.css?v=13">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<script src="assets/lucide.min.js"></script>
</head>
<body>
<div id="toast"></div>

<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
<img src="../favicon-icone.webp" alt="Plantão" style="border-radius:50%">
      <div><span>Plantão da Cerveja</span><small>Painel Admin</small></div>
    </div>
    <nav>
      <div class="nav-section">Principal</div>
      <a class="nav-link" href="painel"><i data-lucide="layout-dashboard" width="16" height="16"></i> Dashboard</a>
      <a class="nav-link" href="pedidos"><i data-lucide="package" width="16" height="16"></i> Pedidos <span class="badge" id="new-count" style="display:none">0</span></a>
      <div class="nav-section">Catálogo</div>
      <a class="nav-link" href="produtos"><i data-lucide="box" width="16" height="16"></i> Produtos</a>
      <a class="nav-link" href="categorias"><i data-lucide="tag" width="16" height="16"></i> Categorias</a>
      <a class="nav-link" href="estoque"><i data-lucide="warehouse" width="16" height="16"></i> Estoque</a>
      <div class="nav-section">Análises</div>
      <a class="nav-link" href="relatorios"><i data-lucide="bar-chart-2" width="16" height="16"></i> Relatórios</a>
      <div class="nav-section">Sistema</div>
      <a class="nav-link active" href="configuracoes"><i data-lucide="settings" width="16" height="16"></i> Configurações</a>
    </nav>
    <div class="sidebar-footer">
      <button class="btn-logout" data-logout><i data-lucide="log-out" width="14" height="14"></i> Sair</button>
    </div>
  </aside>

  <div class="main">
    <div class="topbar">
      <button class="hamburger" id="hamburger"><i data-lucide="menu" width="24" height="24"></i></button>
      <h1>Configurações</h1>
      <div class="topbar-right">
        <a class="btn btn-sm btn-ghost" href="https://plantaodacerveja.com.br" target="_blank" rel="noopener"><i data-lucide="external-link" width="14" height="14"></i><span class="lbl"> Ver loja</span></a>
        <button class="store-status closed" id="store-status-btn" data-open="0"><span class="dot"></span>Carregando…</button>
      </div>
    </div>

    <div class="page" style="display:flex;flex-direction:column;gap:20px">

      <!-- Informações da loja -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon amber"><i data-lucide="store" width="14" height="14"></i></div>
          <h2>Informações da loja</h2>
        </div>
        <div class="card-body">
          <form id="form-store" onsubmit="saveStore(event)">
            <div class="form-grid" style="margin-bottom:14px">
              <div class="field form-full">
                <label>Nome da loja</label>
                <input type="text" id="s-store-name" placeholder="Plantão da Cerveja">
              </div>
              <div class="field">
                <label>Pedido mínimo (R$)</label>
                <input type="number" id="s-min-order" min="0" step="0.01" placeholder="20,00">
              </div>
              <div class="field">
                <label>Tempo mínimo de entrega (min)</label>
                <input type="number" id="s-time-min" min="0" placeholder="15">
              </div>
              <div class="field">
                <label>Tempo máximo de entrega (min)</label>
                <input type="number" id="s-time-max" min="0" placeholder="40">
              </div>
              <div class="field form-full">
                <div class="toggle-wrap">
                  <label class="toggle"><input type="checkbox" id="s-open"><span class="toggle-slider"></span></label>
                  <div>
                    <div style="font-size:13px;font-weight:600">Loja aberta agora</div>
                    <div style="font-size:11.5px;color:var(--fg-3)">Clientes conseguem fazer pedidos quando ativo</div>
                  </div>
                </div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Salvar configurações</button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="ch-icon amber"><i data-lucide="map-pin" width="14" height="14"></i></div>
          <h2>Taxas de entrega por bairro</h2>
        </div>
        <div class="card-body">
          <form onsubmit="saveDeliveryRates(event)">
            <div class="field" style="margin-bottom:14px">
              <label for="s-delivery-rates">Bairros e valores em reais</label>
              <textarea id="s-delivery-rates" rows="13" required aria-describedby="delivery-rates-format"></textarea>
              <small id="delivery-rates-format">Informe um bairro por linha no formato Centro | 8,00.</small>
            </div>
            <div class="form-grid" style="margin-bottom:14px">
              <div class="field">
                <label for="delivery-admin-email">E-mail do administrador</label>
                <input id="delivery-admin-email" type="email" autocomplete="username" required>
              </div>
              <div class="field">
                <label for="delivery-admin-password">Senha do administrador</label>
                <input id="delivery-admin-password" type="password" autocomplete="current-password" required>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Salvar taxas</button>
          </form>
        </div>
      </div>

      <!-- Horário de funcionamento -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon amber"><i data-lucide="clock" width="14" height="14"></i></div>
          <h2>Horário de funcionamento</h2>
        </div>
        <div class="card-body">
          <div style="font-size:12px;color:var(--fg-3);margin-bottom:16px">
            Configure os dias e horários em que a loja aceita pedidos automaticamente.
          </div>
          <div id="hours-grid" style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px">
            <!-- preenchido via JS -->
          </div>
          <button type="button" class="btn btn-primary" onclick="saveHours()">Salvar horários</button>
        </div>
      </div>

      <!-- WhatsApp -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon green"><i data-lucide="message-circle" width="14" height="14"></i></div>
          <h2>WhatsApp — Notificações (Fonnte)</h2>
        </div>
        <div class="card-body">
          <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;color:#166534;line-height:1.6">
            <strong>Como configurar:</strong> Acesse <strong>fonnte.com</strong>, conecte o WhatsApp do estabelecimento e cole o token abaixo. Você receberá uma notificação a cada novo pedido.
          </div>
          <form id="form-whatsapp" onsubmit="saveSecrets(event)">
            <div class="form-grid" style="margin-bottom:14px">
              <div class="field form-full">
                <label>Token Fonnte (API key)</label>
                <input type="text" id="s-fonnte-token" placeholder="Cole aqui o token da Fonnte" autocomplete="off">
                <span class="field-hint">Encontrado em fonnte.com › Dispositivos › seu número › Token</span>
              </div>
              <div class="field form-full">
                <label>WhatsApp que receberá notificações</label>
                <input type="tel" id="s-store-whatsapp" placeholder="5541999998888">
                <span class="field-hint">Número com código do país, sem espaços. Ex: 5541999998888</span>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Salvar WhatsApp</button>
          </form>
        </div>
      </div>

      <!-- Som do alerta (por aparelho) -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon amber"><i data-lucide="volume-2" width="14" height="14"></i></div>
          <h2>Som do alerta de pedido</h2>
        </div>
        <div class="card-body">
          <div style="font-size:12.5px;color:var(--fg-2);line-height:1.6;margin-bottom:12px">
            Toque em <strong>▶ Ouvir</strong> para testar e em <strong>Usar</strong> para escolher. A escolha vale só para <strong>este aparelho</strong> (faça também no computador/celular da loja). O som continua repetindo até o pedido ser aceito.
          </div>
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:600;color:var(--fg-2);margin-bottom:6px">Volume</label>
            <div id="vol-opts" style="display:flex;gap:8px;flex-wrap:wrap"></div>
          </div>
          <div id="sound-list" style="display:grid;gap:8px"></div>
        </div>
      </div>

      <!-- Promoções: leve 2 -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon amber"><i data-lucide="tag" width="14" height="14"></i></div>
          <h2>Promoções — 2ª unidade com desconto</h2>
        </div>
        <div class="card-body">
          <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;color:#92400E;line-height:1.6">
            Escolha o produto, o preço da <strong>2ª unidade</strong> e como a promoção conta. Ela aparece na loja (etiqueta no produto, na sacola e no total) e vale também no servidor. Para encerrar, desmarque "Ativa" ou remova.
          </div>
          <div id="promo-list" style="margin-bottom:14px"></div>
          <div class="form-grid" style="margin-bottom:14px;align-items:end">
            <div class="field form-full">
              <label>Produto</label>
              <input type="text" id="promo-product" list="promo-products" placeholder="Digite para buscar (ex: Skol 12 Latas)" autocomplete="off">
              <datalist id="promo-products"></datalist>
            </div>
            <div class="field">
              <label>Preço da 2ª unidade (R$)</label>
              <input type="text" id="promo-second" inputmode="decimal" placeholder="29,99">
            </div>
            <div class="field">
              <label>Como conta</label>
              <select id="promo-rule">
                <option value="once" selected>Só a 2ª unidade do pedido (3 un = 1ª e 3ª normais)</option>
                <option value="pair">A cada par (1ª normal + 2ª promo; 4 un = 2 pares)</option>
                <option value="all">Da 2ª em diante (todas depois da 1ª)</option>
              </select>
            </div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="btn btn-ghost" onclick="addPromo()">+ Adicionar promoção</button>
            <button type="button" class="btn btn-primary" id="btn-save-promos" onclick="savePromos()">Salvar promoções</button>
          </div>
        </div>
      </div>

      <!-- Cupons -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon amber"><i data-lucide="ticket" width="14" height="14"></i></div>
          <h2>Cupons de desconto</h2>
        </div>
        <div class="card-body">
          <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;color:#92400E;line-height:1.6">
            O desconto vale sobre os produtos. Não entra no frete nem no casco, e <strong>não acumula</strong> com a promoção da 2ª unidade. Para pausar um cupom, desmarque "Ativo".
          </div>
          <div id="coupon-list" style="margin-bottom:14px"></div>
          <div class="form-grid" style="margin-bottom:14px;align-items:end">
            <div class="field">
              <label>Código</label>
              <input type="text" id="cp-code" maxlength="20" placeholder="GELADA10" autocomplete="off" style="text-transform:uppercase">
            </div>
            <div class="field">
              <label>Tipo</label>
              <select id="cp-type"><option value="percent">Porcentagem (%)</option><option value="fixed">Valor fixo (R$)</option></select>
            </div>
            <div class="field">
              <label>Desconto</label>
              <input type="text" id="cp-value" inputmode="decimal" placeholder="10">
            </div>
            <div class="field">
              <label>Pedido mínimo (R$, opcional)</label>
              <input type="text" id="cp-min" inputmode="decimal" placeholder="0,00">
            </div>
            <div class="field">
              <label>Vale até (opcional)</label>
              <input type="date" id="cp-expires">
            </div>
            <div class="field">
              <label>Limite de usos (opcional)</label>
              <input type="number" id="cp-max" min="0" step="1" placeholder="sem limite">
            </div>
          </div>
          <button type="button" class="btn btn-primary" id="btn-add-coupon" onclick="addCoupon()">Criar cupom</button>
        </div>
      </div>

      <!-- Chave PIX -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon green"><i data-lucide="qr-code" width="14" height="14"></i></div>
          <h2>PIX — Chave da loja</h2>
        </div>
        <div class="card-body">
          <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;color:#166534;line-height:1.6">
            Quando o PIX automático (Pagar.me) não estiver disponível, o cliente verá esta chave para pagar manualmente.
          </div>
          <form id="form-pix" onsubmit="savePix(event)">
            <div class="form-grid" style="margin-bottom:14px">
              <div class="field form-full">
                <label>Chave PIX</label>
                <input type="text" id="s-pix-key" placeholder="CPF, CNPJ, e-mail, telefone ou chave aleatória">
                <span class="field-hint">Chave PIX cadastrada no seu banco. Exibida ao cliente quando necessário.</span>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Salvar chave PIX</button>
          </form>
        </div>
      </div>

      <!-- Pagamento Stone -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon blue"><i data-lucide="credit-card" width="14" height="14"></i></div>
          <h2>Pagamento — Stone</h2>
        </div>
        <div class="card-body">
          <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:9px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;color:#1D4ED8;line-height:1.6">
            Configure as credenciais Stone para aceitar PIX e cartão no app. Acesse <strong>stone.com.br</strong> › Área do lojista › Integrações.
          </div>
          <form id="form-stone" onsubmit="saveStone(event)">
            <div class="form-grid" style="margin-bottom:14px">
              <div class="field form-full">
                <label>Stone Client ID</label>
                <input type="text" id="s-stone-client-id" placeholder="stone_client_id" autocomplete="off">
              </div>
              <div class="field form-full">
                <label>Stone Client Secret</label>
                <input type="password" id="s-stone-client-secret" placeholder="••••••••••••••••" autocomplete="off">
              </div>
              <div class="field form-full">
                <div class="toggle-wrap">
                  <label class="toggle"><input type="checkbox" id="s-stone-sandbox"><span class="toggle-slider"></span></label>
                  <div>
                    <div style="font-size:13px;font-weight:600">Modo sandbox (testes)</div>
                    <div style="font-size:11.5px;color:var(--fg-3)">Desative ao colocar em produção</div>
                  </div>
                </div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Salvar Stone</button>
          </form>
        </div>
      </div>

      <!-- Alterar senha -->
      <div class="card">
        <div class="card-header">
          <div class="ch-icon gray"><i data-lucide="lock" width="14" height="14"></i></div>
          <h2>Segurança — Alterar senha</h2>
        </div>
        <div class="card-body">
          <form id="form-password" onsubmit="changePassword(event)">
            <div class="form-grid" style="margin-bottom:14px">
              <div class="field form-full">
                <label>Senha atual</label>
                <input type="password" id="s-pass-current" required autocomplete="current-password">
              </div>
              <div class="field">
                <label>Nova senha</label>
                <input type="password" id="s-pass-new" required minlength="8" autocomplete="new-password">
              </div>
              <div class="field">
                <label>Confirmar nova senha</label>
                <input type="password" id="s-pass-confirm" required autocomplete="new-password">
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Alterar senha</button>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<style>
.hours-row{
  display:grid;grid-template-columns:80px 1fr;align-items:center;gap:12px;
  padding:10px 14px;border-radius:10px;border:1px solid var(--border);background:#FAFAFA;
  transition:background .15s
}
.hours-row.active{background:#fff}
.hours-row-left{display:flex;align-items:center;gap:8px}
.hours-day-label{font-size:13px;font-weight:600;color:var(--fg);min-width:36px}
.hours-times{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.hours-times input[type=time]{width:110px;padding:6px 10px;font-size:13px}
.hours-times .sep{font-size:12px;color:var(--fg-3);font-weight:500}
.hours-row.inactive .hours-times input{opacity:.35;pointer-events:none}
@media(max-width:540px){
  .hours-row{grid-template-columns:1fr;gap:8px}
  .hours-times input[type=time]{width:100px}
}
</style>

<script src="assets/app.js?v=19"></script>
<script>
const DAYS = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
const DAYS_DEFAULT = {
  0:{open:false,start:'00:00',end:'23:59'},
  1:{open:true, start:'09:00',end:'23:00'},
  2:{open:true, start:'09:00',end:'23:00'},
  3:{open:true, start:'09:00',end:'23:00'},
  4:{open:true, start:'09:00',end:'23:00'},
  5:{open:true, start:'09:00',end:'23:00'},
  6:{open:true, start:'09:00',end:'23:00'},
};

function buildHoursGrid(hours) {
  const grid = document.getElementById('hours-grid');
  grid.innerHTML = '';
  DAYS.forEach((day, i) => {
    const d = (hours && hours[i]) ? hours[i] : DAYS_DEFAULT[i];
    const row = document.createElement('div');
    row.className = 'hours-row' + (d.open ? ' active' : ' inactive');
    row.id = `hrow-${i}`;
    row.innerHTML = `
      <div class="hours-row-left">
        <label class="toggle" title="${d.open ? 'Aberto' : 'Fechado'}">
          <input type="checkbox" id="h-open-${i}" ${d.open ? 'checked' : ''} onchange="toggleDay(${i})">
          <span class="toggle-slider"></span>
        </label>
        <span class="hours-day-label">${day}</span>
      </div>
      <div class="hours-times">
        <input type="time" id="h-start-${i}" value="${d.start || '09:00'}">
        <span class="sep">até</span>
        <input type="time" id="h-end-${i}" value="${d.end || '23:00'}">
      </div>`;
    grid.appendChild(row);
  });
}

function toggleDay(i) {
  const open = document.getElementById(`h-open-${i}`).checked;
  const row = document.getElementById(`hrow-${i}`);
  row.className = 'hours-row ' + (open ? 'active' : 'inactive');
}

async function loadSettings() {
  try {
    const data = await api('/settings');
    document.getElementById('s-store-name').value   = data.store_name || '';
    document.getElementById('s-min-order').value    = data.min_order || '';
    document.getElementById('s-delivery-rates').value = Object.entries(data.delivery_rates || {})
      .map(([name, cents]) => name + ' | ' + (cents / 100).toFixed(2).replace('.', ',')).join('\n');
    document.getElementById('delivery-admin-email').value = getUser()?.email || '';
    document.getElementById('s-time-min').value     = data.delivery_time_min || '';
    document.getElementById('s-time-max').value     = data.delivery_time_max || '';
    document.getElementById('s-open').checked       = data.store_open === '1' || data.store_open === 1;
    document.getElementById('s-stone-sandbox').checked = data.stone_sandbox === '1' || data.stone_sandbox === 1;
    if (data.fonnte_token)    document.getElementById('s-fonnte-token').placeholder    = '(configurado)';
    if (data.store_whatsapp)  document.getElementById('s-store-whatsapp').value        = data.store_whatsapp;
    if (data.pix_key)         document.getElementById('s-pix-key').value               = data.pix_key;
    if (data.stone_client_id) document.getElementById('s-stone-client-id').placeholder = '(configurado)';
    buildHoursGrid(data.store_hours ? (typeof data.store_hours === 'string' ? JSON.parse(data.store_hours) : data.store_hours) : null);
    initPromos(data.promos);
  } catch (e) {
    buildHoursGrid(null);
    toast(e.message, 'error');
  }
}

async function saveStore(e) {
  e.preventDefault();
  const btn = e.submitter; btn.disabled = true; btn.textContent = 'Salvando…';
  try {
    await api('/settings', { method: 'PUT', body: JSON.stringify({
      store_name:        document.getElementById('s-store-name').value,
      min_order:         document.getElementById('s-min-order').value,
      delivery_time_min: document.getElementById('s-time-min').value,
      delivery_time_max: document.getElementById('s-time-max').value,
      store_open:        document.getElementById('s-open').checked ? '1' : '0',
    }) });
    toast('Configurações salvas');
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar configurações'; }
}

async function saveDeliveryRates(e) {
  e.preventDefault();
  const btn = e.submitter;
  const password = document.getElementById('delivery-admin-password');
  const rates = Object.create(null);
  btn.disabled = true;
  try {
    for (const line of document.getElementById('s-delivery-rates').value.split(/\r?\n/)) {
      if (!line.trim()) continue;
      const match = line.match(/^([^|]+)\|\s*(\d{1,6})(?:[,.](\d{1,2}))?\s*$/);
      if (!match || !match[1].trim()) throw new Error('Use o formato Bairro | 8,00 em cada linha.');
      const name = match[1].trim();
      if (Object.hasOwn(rates, name)) throw new Error('Bairro duplicado: ' + name);
      rates[name] = Number(match[2]) * 100 + Number((match[3] || '').padEnd(2, '0'));
    }
    await api('/settings', { method: 'PUT', body: JSON.stringify({
      delivery_rates: rates,
      delivery_admin_email: document.getElementById('delivery-admin-email').value,
      delivery_admin_password: password.value,
    }) });
    toast('Taxas de entrega salvas');
  } catch (error) {
    toast(error.message, 'error');
  } finally {
    password.value = '';
    btn.disabled = false;
  }
}

async function saveHours() {
  const btn = document.querySelector('[onclick="saveHours()"]');
  btn.disabled = true; btn.textContent = 'Salvando…';
  const hours = {};
  DAYS.forEach((_, i) => {
    hours[i] = {
      open:  document.getElementById(`h-open-${i}`).checked,
      start: document.getElementById(`h-start-${i}`).value,
      end:   document.getElementById(`h-end-${i}`).value,
    };
  });
  try {
    await api('/settings', { method: 'PUT', body: JSON.stringify({ store_hours: JSON.stringify(hours) }) });
    toast('Horários salvos');
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar horários'; }
}

async function saveSecrets(e) {
  e.preventDefault();
  const btn = e.submitter; btn.disabled = true; btn.textContent = 'Salvando…';
  const body = { store_whatsapp: document.getElementById('s-store-whatsapp').value };
  const token = document.getElementById('s-fonnte-token').value;
  if (token) body.fonnte_token = token;
  try {
    await api('/settings/secrets', { method: 'PUT', body: JSON.stringify(body) });
    toast('WhatsApp salvo');
    if (token) { document.getElementById('s-fonnte-token').value = ''; document.getElementById('s-fonnte-token').placeholder = '(configurado)'; }
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar WhatsApp'; }
}


/* ── Promoções: 2ª unidade ── */
let _promoProducts = [];
let _promos = [];
const PROMO_RULES = { pair: 'A cada par', once: 'Só 1x por pedido', all: 'Da 2ª em diante' };
const brl = c => (c / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const promoLabel = p => `${p.name} · ${brl(Math.round(Number(p.price) * 100))} (#${p.id})`;

async function initPromos(raw) {
  try { const l = typeof raw === 'string' ? JSON.parse(raw || '[]') : (raw || []); _promos = Array.isArray(l) ? l : []; } catch { _promos = []; }
  try {
    const r = await api('/products?all=1');
    _promoProducts = Array.isArray(r) ? r : (r.data || []);
    document.getElementById('promo-products').innerHTML = _promoProducts.map(p => `<option value="${promoLabel(p).replace(/"/g, '&quot;')}"></option>`).join('');
  } catch {}
  renderPromos();
}

function renderPromos() {
  const box = document.getElementById('promo-list');
  if (!_promos.length) { box.innerHTML = '<div style="font-size:13px;color:var(--fg-2)">Nenhuma promoção cadastrada.</div>'; return; }
  box.innerHTML = _promos.map((p, i) => {
    const prod = _promoProducts.find(x => Number(x.id) === Number(p.product_id));
    const name = prod ? prod.name : `Produto #${p.product_id}`;
    const price = prod ? brl(Math.round(Number(prod.price) * 100)) : '—';
    return `<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border:1px solid var(--border);border-radius:10px;margin-bottom:8px">
      <div style="flex:1;min-width:200px"><strong style="font-size:13.5px">${name.replace(/</g, '&lt;')}</strong>
        <div style="font-size:12px;color:var(--fg-2)">Normal ${price} · 2ª unidade <strong>${brl(p.second_cents)}</strong> · ${PROMO_RULES[p.rule] || PROMO_RULES.pair}</div></div>
      <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;margin:0"><input type="checkbox" ${p.active ? 'checked' : ''} onchange="_promos[${i}].active=this.checked"> Ativa</label>
      <button type="button" class="btn btn-ghost btn-sm" onclick="_promos.splice(${i},1);renderPromos()">Remover</button>
    </div>`;
  }).join('');
}

function addPromo() {
  const m = /\(#(\d+)\)\s*$/.exec(document.getElementById('promo-product').value);
  const prod = m && _promoProducts.find(x => Number(x.id) === Number(m[1]));
  if (!prod) { toast('Escolha um produto da lista', 'error'); return; }
  const cents = Math.round(parseFloat(String(document.getElementById('promo-second').value).replace(/\./g, '').replace(',', '.')) * 100);
  if (!cents || cents <= 0) { toast('Informe o preço da 2ª unidade', 'error'); return; }
  if (cents >= Math.round(Number(prod.price) * 100)) { toast('O preço da 2ª unidade deve ser menor que o preço normal', 'error'); return; }
  if (_promos.some(p => Number(p.product_id) === Number(prod.id))) { toast('Esse produto já tem promoção. Remova a atual para criar outra.', 'error'); return; }
  _promos.push({ product_id: Number(prod.id), second_cents: cents, rule: document.getElementById('promo-rule').value, active: true });
  document.getElementById('promo-product').value = ''; document.getElementById('promo-second').value = '';
  renderPromos();
  toast('Promoção adicionada. Clique em "Salvar promoções" para publicar.');
}

function renderSounds() {
  const cur = getAlertSound(), vol = getAlertVol();
  const names = { baixo: 'Baixo', medio: 'Médio', alto: 'Alto' };
  document.getElementById('vol-opts').innerHTML = Object.keys(ALERT_VOLS).map(v =>
    `<button type="button" class="btn btn-sm ${v === vol ? 'btn-primary' : 'btn-ghost'}" onclick="setAlertVol('${v}')">${names[v]}</button>`).join('');
  document.getElementById('sound-list').innerHTML = Object.entries(ALERT_SOUNDS).map(([id, s]) => `
    <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1.5px solid ${id === cur ? 'var(--amber)' : 'var(--border)'};border-radius:10px;background:${id === cur ? '#FFFBEB' : '#fff'}">
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:13.5px">${s.label}${id === cur ? ' <span style="color:#16A34A;font-size:11px">· em uso</span>' : ''}</div>
        <div style="font-size:12px;color:var(--fg-2)">${s.desc}</div>
      </div>
      <button type="button" class="btn btn-sm btn-ghost" onclick="previewAlertSound('${id}')">▶ Ouvir</button>
      <button type="button" class="btn btn-sm ${id === cur ? 'btn-primary' : 'btn-ghost'}" onclick="setAlertSound('${id}')">${id === cur ? 'Em uso' : 'Usar'}</button>
    </div>`).join('');
}
function setAlertSound(id) { try { localStorage.setItem('alertSound', id); } catch {} renderSounds(); toast('Som escolhido: ' + ALERT_SOUNDS[id].label); }
function setAlertVol(v)    { try { localStorage.setItem('alertVol', v); } catch {} renderSounds(); previewAlertSound(getAlertSound()); }
renderSounds();

async function savePromos() {
  const btn = document.getElementById('btn-save-promos'); btn.disabled = true; btn.textContent = 'Salvando…';
  try {
    await api('/settings', { method: 'PUT', body: JSON.stringify({ promos: JSON.stringify(_promos) }) });
    toast('Promoções salvas');
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar promoções'; }
}

/* ── Cupons ── */
let _coupons = null; // null = ainda não carregou (evita sobrescrever a lista salva)
const money = v => Math.round(parseFloat(String(v).replace(/\./g, '').replace(',', '.')) * 100) || 0;

async function loadCoupons() {
  try {
    const all = await api('/settings/all');
    const list = JSON.parse(all.coupons || '[]');
    _coupons = Array.isArray(list) ? list : [];
    renderCoupons();
  } catch (e) { toast('Não consegui carregar os cupons: ' + e.message, 'error'); }
}

function renderCoupons() {
  const box = document.getElementById('coupon-list');
  if (!_coupons.length) { box.innerHTML = '<div style="font-size:13px;color:var(--fg-2)">Nenhum cupom cadastrado.</div>'; return; }
  box.innerHTML = _coupons.map((c, i) => {
    const info = [
      c.type === 'fixed' ? brl(c.value) + ' de desconto' : c.value + '% de desconto',
      c.min_cents ? 'mínimo ' + brl(c.min_cents) : '',
      c.expires ? 'até ' + c.expires.split('-').reverse().join('/') : '',
      c.max_uses ? 'limite de ' + c.max_uses + ' usos' : '',
    ].filter(Boolean).join(' · ');
    return `<div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border)">
      <div style="flex:1;min-width:0"><strong style="font-size:13.5px">${c.code}</strong>
        <div style="font-size:12px;color:var(--fg-2)">${info}</div></div>
      <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;margin:0"><input type="checkbox" ${c.active ? 'checked' : ''} onchange="toggleCoupon(${i}, this.checked)"> Ativo</label>
      <button type="button" class="btn btn-ghost btn-sm" onclick="removeCoupon(${i})">Remover</button>
    </div>`;
  }).join('');
}

async function saveCoupons(next, msg) {
  try {
    await api('/settings', { method: 'PUT', body: JSON.stringify({ coupons: JSON.stringify(next) }) });
    _coupons = next;
    toast(msg);
    return true;
  } catch (e) { toast(e.message, 'error'); return false; }
  finally { renderCoupons(); }
}

const toggleCoupon = (i, on) => saveCoupons(_coupons.map((c, n) => n === i ? { ...c, active: on } : c), on ? 'Cupom ativado' : 'Cupom pausado');
function removeCoupon(i) {
  if (!confirm('Remover o cupom ' + _coupons[i].code + '?')) return;
  saveCoupons(_coupons.filter((_, n) => n !== i), 'Cupom removido');
}

async function addCoupon() {
  if (_coupons === null) { toast('Os cupons ainda não carregaram. Atualize a página.', 'error'); return; }
  const code = document.getElementById('cp-code').value.trim().toUpperCase();
  const type = document.getElementById('cp-type').value;
  const raw  = document.getElementById('cp-value').value;
  const value = type === 'fixed' ? money(raw) : parseInt(raw, 10) || 0;
  if (!/^[A-Z0-9]{3,20}$/.test(code)) { toast('Código: de 3 a 20 letras ou números, sem espaços.', 'error'); return; }
  if (_coupons.some(c => c.code === code)) { toast('Já existe um cupom com esse código.', 'error'); return; }
  if (value <= 0 || (type === 'percent' && value > 90)) { toast('Informe o desconto (em %, de 1 a 90).', 'error'); return; }
  const btn = document.getElementById('btn-add-coupon'); btn.disabled = true;
  const ok = await saveCoupons([..._coupons, {
    code, type, value, active: true,
    min_cents: money(document.getElementById('cp-min').value),
    expires: document.getElementById('cp-expires').value,
    max_uses: parseInt(document.getElementById('cp-max').value, 10) || 0,
  }], 'Cupom ' + code + ' criado');
  if (ok) ['cp-code', 'cp-value', 'cp-min', 'cp-expires', 'cp-max'].forEach(id => document.getElementById(id).value = '');
  btn.disabled = false;
}
loadCoupons();

async function savePix(e) {
  e.preventDefault();
  const btn = e.submitter; btn.disabled = true; btn.textContent = 'Salvando…';
  try {
    await api('/settings', { method: 'PUT', body: JSON.stringify({ pix_key: document.getElementById('s-pix-key').value }) });
    toast('Chave PIX salva');
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar chave PIX'; }
}

async function saveStone(e) {
  e.preventDefault();
  const btn = e.submitter; btn.disabled = true; btn.textContent = 'Salvando…';
  const body = { stone_sandbox: document.getElementById('s-stone-sandbox').checked ? '1' : '0' };
  const cid  = document.getElementById('s-stone-client-id').value;
  const csec = document.getElementById('s-stone-client-secret').value;
  if (cid)  body.stone_client_id     = cid;
  if (csec) body.stone_client_secret = csec;
  try {
    await api('/settings/secrets', { method: 'PUT', body: JSON.stringify(body) });
    toast('Credenciais Stone salvas');
    if (cid)  { document.getElementById('s-stone-client-id').value = ''; document.getElementById('s-stone-client-id').placeholder = '(configurado)'; }
    if (csec) document.getElementById('s-stone-client-secret').value = '';
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar Stone'; }
}

async function changePassword(e) {
  e.preventDefault();
  const npass = document.getElementById('s-pass-new').value;
  const nconf = document.getElementById('s-pass-confirm').value;
  if (npass !== nconf) { toast('As senhas não coincidem', 'error'); return; }
  const btn = e.submitter; btn.disabled = true; btn.textContent = 'Alterando…';
  try {
    await api('/auth/change-password', { method: 'POST', body: JSON.stringify({
      current_password: document.getElementById('s-pass-current').value,
      new_password: npass,
    }) });
    toast('Senha alterada com sucesso');
    document.getElementById('form-password').reset();
  } catch (e) { toast(e.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Alterar senha'; }
}

loadSettings();
</script>
</body>
</html>
