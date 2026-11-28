<?php require 'auth_check.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Categorias · Plantão Admin</title>
<link rel="icon" href="../favicon-icone.webp">
<link rel="stylesheet" href="assets/style.css?v=12">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<script src="assets/lucide.min.js"></script>
</head>
<body>
<div id="toast"></div>

<!-- Modal: criar/editar categoria -->
<div class="modal-backdrop" id="modal-cat">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-cat-title">Nova categoria</h3>
      <button class="btn-icon borderless" onclick="closeModal('modal-cat')"><i data-lucide="x" width="16" height="16"></i></button>
    </div>
    <div class="modal-body">
      <form id="cat-form" onsubmit="saveCat(event)">
        <input type="hidden" id="c-id">
        <div style="display:flex;flex-direction:column;gap:14px;margin-bottom:14px">
          <div class="field">
            <label>Nome da categoria *</label>
            <input type="text" id="c-name" required placeholder="Ex: Cervejas" oninput="autoSlug()">
          </div>
          <div class="field">
            <label>Slug (identificador único)</label>
            <input type="text" id="c-slug" required placeholder="cervejas" pattern="[a-z0-9\-]+" title="Apenas letras minúsculas, números e hífens">
            <span class="field-hint">Usado internamente. Não pode ser alterado depois de usado em produtos.</span>
          </div>
          <input type="hidden" id="c-type" value="icon">
          <div class="field">
            <label>Ordem de exibição</label>
            <input type="number" id="c-sort" min="0" value="0">
          </div>
          <div class="field" id="field-emoji">
            <label>Ícone (emoji)</label>
            <input type="text" id="c-emoji" placeholder="🍺" maxlength="4" style="font-size:22px;width:72px;text-align:center;padding:8px">
            <span class="field-hint">Um emoji que representa a categoria no carrossel.</span>
          </div>
          <div class="field" id="field-image">
            <label>Imagem *</label>
            <div style="display:flex;gap:8px;align-items:center">
              <input type="url" id="c-image" placeholder="https://…/imagem.jpg" style="flex:1" oninput="previewCatImg()">
              <label class="btn btn-ghost btn-sm" style="cursor:pointer;white-space:nowrap;flex-shrink:0" id="upload-img-label">
                <i data-lucide="upload" width="14" height="14"></i> Enviar
                <input type="file" id="c-image-file" accept="image/*" style="display:none" onchange="uploadCatImg(this)">
              </label>
            </div>
            <div id="c-image-preview" style="margin-top:8px;display:none">
              <img id="c-image-preview-img" src="" alt="" style="height:60px;border-radius:6px;object-fit:cover;border:1px solid var(--border)">
              <button type="button" class="btn btn-ghost btn-sm" style="margin-left:8px;color:var(--red)" onclick="clearCatImg()">Remover</button>
            </div>
          </div>
          <div class="field" style="flex-direction:row;align-items:center;gap:10px">
            <label class="toggle"><input type="checkbox" id="c-active" checked><span class="toggle-slider"></span></label>
            <span style="font-size:13px;font-weight:500">Categoria ativa</span>
          </div>
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end">
          <button type="button" class="btn btn-ghost" onclick="closeModal('modal-cat')">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="btn-save-cat">Salvar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: confirmar exclusão -->
<div class="modal-backdrop" id="modal-delete">
  <div class="modal modal-sm">
    <div class="modal-header"><h3>Excluir categoria?</h3></div>
    <div class="modal-body">
      <p style="font-size:13.5px;color:var(--fg-2)">Os produtos desta categoria não serão excluídos, mas ficarão sem categoria. Esta ação não pode ser desfeita.</p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modal-delete')">Cancelar</button>
      <button class="btn btn-danger" id="btn-confirm-delete">Excluir</button>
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
      <a class="nav-link" href="painel"><i data-lucide="layout-dashboard" width="16" height="16"></i> Dashboard</a>
      <a class="nav-link" href="pedidos"><i data-lucide="package" width="16" height="16"></i> Pedidos <span class="badge" id="new-count" style="display:none">0</span></a>
      <div class="nav-section">Catálogo</div>
      <a class="nav-link" href="produtos"><i data-lucide="box" width="16" height="16"></i> Produtos</a>
      <a class="nav-link active" href="categorias"><i data-lucide="tag" width="16" height="16"></i> Categorias</a>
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
      <h1>Categorias</h1>
      <div class="topbar-right">
        <a class="btn btn-sm btn-ghost" href="https://plantaodacerveja.com.br" target="_blank" rel="noopener"><i data-lucide="external-link" width="14" height="14"></i><span class="lbl"> Ver loja</span></a>
        <button class="store-status closed" id="store-status-btn" data-open="0"><span class="dot"></span>Carregando…</button>
        <button class="btn btn-primary btn-sm" onclick="openNew('icon')"><i data-lucide="plus" width="14" height="14"></i> Nova de ícone</button>
        <button class="btn btn-ghost btn-sm" onclick="openNew('image')"><i data-lucide="plus" width="14" height="14"></i> Nova de imagem</button>
      </div>
    </div>

    <div class="page">
      <!-- Categorias de Ícone -->
      <div class="card">
        <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
          <div>
            <div style="font-size:15px;font-weight:700">Categorias de Ícone</div>
            <div style="font-size:12px;color:var(--fg-3);margin-top:2px">Carrossel de navegação rápida no app</div>
          </div>
          <button class="btn btn-primary btn-sm" onclick="openNew('icon')"><i data-lucide="plus" width="14" height="14"></i> Nova</button>
        </div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>Nome</th><th>Slug</th><th>Ícone</th><th>Produtos</th><th>Ordem</th><th>Status</th><th></th></tr></thead>
            <tbody id="icon-cats-tbody">
              <tr><td colspan="7"><div class="empty"><i data-lucide="loader-2" width="28" height="28" class="spin"></i><p>Carregando…</p></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <!-- Categorias de Imagem -->
      <div class="card" style="margin-top:20px">
        <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
          <div>
            <div style="font-size:15px;font-weight:700">Categorias de Imagem</div>
            <div style="font-size:12px;color:var(--fg-3);margin-top:2px">Cards visuais abaixo do carrossel</div>
          </div>
          <button class="btn btn-primary btn-sm" onclick="openNew('image')"><i data-lucide="plus" width="14" height="14"></i> Nova</button>
        </div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>Nome</th><th>Slug</th><th>Imagem</th><th>Produtos</th><th>Ordem</th><th>Status</th><th></th></tr></thead>
            <tbody id="image-cats-tbody">
              <tr><td colspan="7"><div class="empty"><i data-lucide="loader-2" width="28" height="28" class="spin"></i><p>Carregando…</p></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <p style="font-size:12px;color:var(--fg-3);margin-top:12px">Valores menores de ordem aparecem primeiro.</p>
    </div>
  </div>
</div>

<script src="assets/app.js?v=17"></script>
<script>
let deleteId = null;
let catsCache = [];

function autoSlug() {
  const nameEl = document.getElementById('c-name');
  const slugEl = document.getElementById('c-slug');
  if (!slugEl.dataset.manual) {
    slugEl.value = nameEl.value.toLowerCase()
      .normalize('NFD').replace(/[̀-ͯ]/g,'')
      .replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
  }
}
document.getElementById('c-slug').addEventListener('input', function() { this.dataset.manual = '1'; });

function updateModalForType(type) {
  document.getElementById('field-emoji').style.display  = type === 'icon'  ? '' : 'none';
  document.getElementById('field-image').style.display  = type === 'image' ? '' : 'none';
}

function renderCatRow(c) {
  const isImage = c.display_type === 'image';
  const thumb = isImage
    ? (c.image_url ? `<img src="${c.image_url}" alt="" style="width:40px;height:36px;border-radius:6px;object-fit:cover;flex-shrink:0">` : '<span style="color:var(--fg-3);font-size:12px">Sem imagem</span>')
    : `<span style="font-size:22px;line-height:1">${c.emoji||'📦'}</span>`;
  return `<tr>
    <td style="font-weight:600;display:flex;align-items:center;gap:10px">${thumb} ${c.name}</td>
    <td><code style="font-size:12px;background:#F1F5F9;padding:2px 7px;border-radius:5px;color:var(--fg-2)">${c.slug}</code></td>
    <td style="font-size:13px;color:var(--fg-2)">${c.product_count ?? '—'} produto(s)</td>
    <td style="font-size:13px;color:var(--fg-2)">${c.sort_order ?? 0}</td>
    <td>${c.active ? '<span class="badge badge-delivered">Ativa</span>' : '<span class="badge badge-cancelled">Inativa</span>'}</td>
    <td style="white-space:nowrap">
      <button class="btn btn-ghost btn-sm" onclick="editCat(${c.id})">Editar</button>
      <button class="btn btn-sm btn-danger" style="margin-left:4px" onclick="confirmDelete(${c.id})">Excluir</button>
    </td>
  </tr>`;
}

async function loadCats() {
  const iconTbody  = document.getElementById('icon-cats-tbody');
  const imageTbody = document.getElementById('image-cats-tbody');
  const emptyIcon  = '<tr><td colspan="7"><div class="empty"><i data-lucide="inbox" width="28" height="28"></i><p>Nenhuma categoria de ícone</p></div></td></tr>';
  const emptyImage = '<tr><td colspan="7"><div class="empty"><i data-lucide="inbox" width="28" height="28"></i><p>Nenhuma categoria de imagem</p></div></td></tr>';
  try {
    const res = await api('/categories?include_count=1&all=1');
    const cats = Array.isArray(res) ? res : (res.data || []);
    catsCache = cats;
    const iconCats  = cats.filter(c => c.display_type !== 'image');
    const imageCats = cats.filter(c => c.display_type === 'image');
    iconTbody.innerHTML  = iconCats.length  ? iconCats.map(renderCatRow).join('') : emptyIcon;
    imageTbody.innerHTML = imageCats.length ? imageCats.map(renderCatRow).join('') : emptyImage;
    lucide.createIcons();
  } catch (e) {
    iconTbody.innerHTML = imageTbody.innerHTML = `<tr><td colspan="7"><div class="empty"><p style="color:var(--red)">${e.message}</p></div></td></tr>`;
  }
}

function previewCatImg() {
  const url = document.getElementById('c-image').value.trim();
  const wrap = document.getElementById('c-image-preview');
  const img  = document.getElementById('c-image-preview-img');
  if (url) { img.src = url; wrap.style.display = ''; }
  else { wrap.style.display = 'none'; img.src = ''; }
}

function clearCatImg() {
  document.getElementById('c-image').value = '';
  document.getElementById('c-image-file').value = '';
  document.getElementById('c-image-preview').style.display = 'none';
  document.getElementById('c-image-preview-img').src = '';
}

async function uploadCatImg(input) {
  const file = input.files[0];
  if (!file) return;
  const label = document.getElementById('upload-img-label');
  label.style.opacity = '.5'; label.style.pointerEvents = 'none';
  try {
    const fd = new FormData();
    fd.append('image', file);
    const res = await fetch(API + '/upload', { method: 'POST', headers: { 'Authorization': 'Bearer ' + getToken() }, body: fd });
    const j = await res.json();
    if (!j.url) throw new Error(j.error || 'Erro no upload');
    document.getElementById('c-image').value = j.url;
    previewCatImg();
    toast('Imagem enviada!');
  } catch (e) { toast(e.message, 'error'); }
  finally { label.style.opacity = ''; label.style.pointerEvents = ''; input.value = ''; }
}

function openNew(type) {
  document.getElementById('cat-form').reset();
  document.getElementById('c-id').value = '';
  document.getElementById('c-type').value = type;
  clearCatImg();
  delete document.getElementById('c-slug').dataset.manual;
  updateModalForType(type);
  document.getElementById('modal-cat-title').textContent = type === 'image' ? 'Nova categoria de imagem' : 'Nova categoria de ícone';
  openModal('modal-cat');
}

async function editCat(id) {
  let c = catsCache.find(x => x.id == id);
  if (!c) {
    try { const res = await api(`/categories/${id}`); c = res.data || res; }
    catch (e) { toast(e.message, 'error'); return; }
  }
  const type = c.display_type === 'image' ? 'image' : 'icon';
  document.getElementById('c-id').value   = c.id;
  document.getElementById('c-type').value = type;
  document.getElementById('c-name').value  = c.name;
  document.getElementById('c-slug').value  = c.slug;
  document.getElementById('c-sort').value  = c.sort_order ?? 0;
  document.getElementById('c-emoji').value = c.emoji ?? '';
  document.getElementById('c-image').value = c.image_url ?? '';
  document.getElementById('c-active').checked = c.active == 1;
  document.getElementById('c-slug').dataset.manual = '1';
  updateModalForType(type);
  document.getElementById('modal-cat-title').textContent = 'Editar categoria';
  previewCatImg();
  openModal('modal-cat');
}

async function saveCat(e) {
  e.preventDefault();
  const btn = document.getElementById('btn-save-cat');
  btn.disabled = true; btn.textContent = 'Salvando…';
  try {
    const id   = document.getElementById('c-id').value;
    const type = document.getElementById('c-type').value;
    const body = {
      name:         document.getElementById('c-name').value,
      slug:         document.getElementById('c-slug').value,
      sort_order:   parseInt(document.getElementById('c-sort').value) || 0,
      active:       document.getElementById('c-active').checked ? 1 : 0,
      display_type: type,
      emoji:        type === 'icon'  ? (document.getElementById('c-emoji').value.trim() || null) : null,
      image_url:    type === 'image' ? (document.getElementById('c-image').value.trim() || null) : null,
    };
    if (id) { await api(`/categories/${id}`, { method: 'PUT', body: JSON.stringify(body) }); toast('Categoria atualizada'); }
    else     { await api('/categories',       { method: 'POST', body: JSON.stringify(body) }); toast('Categoria criada'); }
    closeModal('modal-cat'); loadCats();
  } catch (err) { toast(err.message, 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Salvar'; }
}

function confirmDelete(id) { deleteId = id; openModal('modal-delete'); }

document.getElementById('btn-confirm-delete').addEventListener('click', async () => {
  if (!deleteId) return;
  try {
    await api(`/categories/${deleteId}`, { method: 'DELETE' });
    toast('Categoria excluída'); closeModal('modal-delete'); loadCats();
  } catch (e) { toast(e.message, 'error'); }
  deleteId = null;
});

loadCats();
</script>
</body>
</html>
