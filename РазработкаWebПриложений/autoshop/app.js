// ===== Работа с сервером (api.php + SQLite) =====
let db = { mechanics: [], orders: [], garages: [], log: [], catalog: null };

async function api(action, data = {}) {
  const res = await fetch('api.php?action=' + action, {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) throw new Error(json.error || 'Ошибка сервера');
  db = json;
  render();
}

// ===== Вспомогательные функции =====
const $ = s => document.querySelector(s);
const esc = s => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const money = n => Number(n).toLocaleString('ru-RU') + ' BYN';
const dateFmt = d => new Date(d).toLocaleDateString('ru-RU');
const dur = h => { h = Number(h); return h < 8 ? h.toLocaleString('ru-RU') + ' ч' : Math.ceil(h / 8) + ' раб. дн.'; };
const carName = o => `${o.car_brand} ${o.car_model}, ${o.car_year}`;
const STATUS = { active: 'активен', done: 'завершён', cancelled: 'отменён' };

// Всплывающее уведомление
let toastTimer;
function say(text, bad) {
  const m = $('#msg');
  m.textContent = text;
  m.className = 'show ' + (bad ? 'bad' : 'ok');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { m.className = ''; }, 3500);
}
async function run(action, data, okText) {
  try { await api(action, data); if (okText) say(okText); return true; }
  catch (e) { say(e.message, true); return false; }
}

// ===== Форма заказа =====
function fillCatalogOnce() {
  if (!db.catalog || $('#svc').options.length > 1) return;
  const opt = (v, t = v) => `<option value="${esc(v)}">${esc(t)}</option>`;
  $('#svc').insertAdjacentHTML('beforeend', Object.keys(db.catalog.services).map(s => opt(s)).join(''));
  $('#brand').insertAdjacentHTML('beforeend', Object.keys(db.catalog.brands).map(b => opt(b)).join(''));
  let years = '';
  for (let y = db.catalog.year; y >= 1995; y--) years += opt(y);
  $('#year').insertAdjacentHTML('beforeend', years);
}

function fillModels() {
  const b = db.catalog && db.catalog.brands[$('#brand').value];
  $('#model').innerHTML = '<option value="">Модель…</option>' +
    (b ? b.models.map(m => `<option value="${esc(m)}">${esc(m)}</option>`).join('') : '');
}

async function updateEstimate() {
  const el = $('#estimate'), s = $('#svc').value, b = $('#brand').value, y = $('#year').value;
  if (!s || !b || !y) { el.textContent = 'Выберите услугу, марку и год: появится примерная цена и срок.'; return; }
  try {
    const res = await fetch('api.php?action=estimate', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ title: s, brand: b, year: +y })
    });
    const j = await res.json();
    if (!res.ok) throw new Error();
    el.textContent = `Ориентировочно: ${money(j.price)}, срок ≈ ${dur(j.hours)}`;
  } catch { el.textContent = 'Не удалось рассчитать цену'; }
}

// ===== Карточка механика =====
function openCard(id) {
  const m = db.mechanics.find(m => m.id == id);
  if (!m) return;
  const cur = db.orders.find(o => o.id == m.order_id);
  const g = cur && db.garages.find(g => g.id == cur.garage_id);
  const done = db.orders.filter(o => o.mechanic_id == id && o.status === 'done');
  const earned = done.reduce((s, o) => s + Number(o.price), 0);
  $('#cardBody').innerHTML = `<h3>${esc(m.name)}</h3><dl>
    <dt>Опыт</dt><dd>${m.exp} лет</dd>
    <dt>Статус</dt><dd class="${cur ? 'busy' : 'free'}">${cur ? 'занят' : 'свободен'}</dd>
    <dt>Текущий заказ</dt><dd>${cur ? `#${cur.id} ${esc(cur.title)}<br>${esc(carName(cur))}<br>${g ? esc(g.name) : ''}, срок ${dur(cur.hours)}, ${money(cur.price)}` : 'нет'}</dd>
    <dt>Выполнено</dt><dd>${done.length} заказов</dd>
    <dt>Принёс выручки</dt><dd>${money(earned)}</dd></dl>`;
  $('#card').showModal();
}

// ===== Отрисовка =====
function render() {
  fillCatalogOnce();
  const activeOrders = db.orders.filter(o => o.status === 'active');
  const doneOrders = db.orders.filter(o => o.status === 'done');
  const total = db.garages.reduce((s, g) => s + Number(g.places), 0);
  const free = db.mechanics.filter(m => m.order_id === null);
  const revenue = doneOrders.reduce((s, o) => s + Number(o.price), 0);
  const load = total ? Math.round(activeOrders.length / total * 100) : 0;

  $('#stats').innerHTML =
    `<div><b>${db.orders.length}</b>заказов</div>
     <div><b>${db.mechanics.length}</b>механиков (свободно ${free.length})</div>
     <div><b>${activeOrders.length} / ${total}</b>мест занято (${load}%)</div>
     <div><b>${money(revenue)}</b>выручка</div>
     <div><b>${doneOrders.length ? money(revenue / doneOrders.length) : '—'}</b>средний чек</div>`;

  $('#mechTable').innerHTML = '<tr><th>ID</th><th>Имя</th><th>Опыт</th><th>Статус</th><th>Заказ</th><th></th></tr>' +
    db.mechanics.map(m => `<tr><td>${m.id}</td><td><button class="link" data-card="${m.id}">${esc(m.name)}</button></td><td>${m.exp} лет</td>
      <td class="${m.order_id === null ? 'free' : 'busy'}">${m.order_id === null ? 'свободен' : 'занят'}</td>
      <td>${m.order_id === null ? '—' : '#' + m.order_id}</td>
      <td><button class="ghost" data-del="${m.id}">Удалить</button></td></tr>`).join('');

  // список гаражей в форме заказа (с числом свободных мест)
  const gs = $('#garage'), cur = gs.value;
  gs.innerHTML = '<option value="">Гараж…</option>' + db.garages.map(g => {
    const fr = g.places - activeOrders.filter(o => o.garage_id == g.id).length;
    return `<option value="${g.id}" ${fr <= 0 ? 'disabled' : ''}>${esc(g.name)} (свободно ${fr} из ${g.places})</option>`;
  }).join('');
  gs.value = cur;
  if (gs.selectedOptions[0] && gs.selectedOptions[0].disabled) gs.value = '';

  // заказы: фильтр по статусу, поиск, сортировка
  const f = $('#filter').value, q = $('#search').value.trim().toLowerCase(), sort = $('#sort').value;
  const mechOf = o => db.mechanics.find(m => m.id == o.mechanic_id);
  const garOf = o => db.garages.find(g => g.id == o.garage_id);
  const sorters = {
    new: (a, b) => b.id - a.id, old: (a, b) => a.id - b.id,
    priceDesc: (a, b) => b.price - a.price, priceAsc: (a, b) => a.price - b.price
  };
  const list = db.orders
    .filter(o => f === 'all' || o.status === f)
    .filter(o => !q || [o.id, o.title, carName(o), mechOf(o)?.name, garOf(o)?.name].join(' ').toLowerCase().includes(q))
    .sort(sorters[sort]);

  const freeOpts = free.map(m => `<option value="${m.id}">${esc(m.name)}</option>`).join('');
  $('#orderTable').innerHTML = '<tr><th>ID</th><th>Услуга</th><th>Машина</th><th>Дата</th><th>Срок</th><th>Цена</th><th>Статус</th><th>Гараж</th><th>Механик</th><th></th></tr>' +
    (list.map(o => {
      const m = mechOf(o), g = garOf(o);
      const who = m ? esc(m.name) : (o.status === 'active'
        ? `<select data-pick="${o.id}"><option value="">назначить…</option>${freeOpts}</select>` : '—');
      const btns = o.status === 'active'
        ? `<button data-done="${o.id}">Закрыть</button><button class="ghost" data-cancel="${o.id}">Отменить</button>` : '';
      return `<tr><td>${o.id}</td><td>${esc(o.title)}</td><td>${esc(carName(o))}</td><td>${dateFmt(o.date)}</td>
        <td>${dur(o.hours)}</td><td>${money(o.price)}</td><td class="${o.status}">${STATUS[o.status]}</td>
        <td>${g ? esc(g.name) : '—'}</td><td>${who}</td><td>${btns}</td></tr>`;
    }).join('') || '<tr><td colspan="10">Ничего не найдено</td></tr>');

  // схема гаражей: в каждом боксе активный заказ, машина и механик
  $('#garages').innerHTML = db.garages.map(g => {
    const inGarage = activeOrders.filter(o => o.garage_id == g.id);
    let boxes = '';
    for (let i = 0; i < g.places; i++) {
      const o = inGarage[i];
      if (o) {
        const m = mechOf(o);
        boxes += `<div class="box o"><b>#${o.id} ${esc(o.title)}</b><span>${esc(carName(o))}</span>
          <span>${m ? 'Механик: ' + esc(m.name) : 'механик не назначен'}</span></div>`;
      } else boxes += '<div class="box f"><b>свободен</b></div>';
    }
    return `<h3>${esc(g.name)}: занято ${inGarage.length} из ${g.places}</h3><div class="boxes">${boxes}</div>`;
  }).join('');

  // журнал действий
  $('#logTable').innerHTML = '<tr><th>Время</th><th>Действие</th></tr>' +
    db.log.map(l => `<tr><td>${dateFmt(l.time.slice(0, 10))} ${l.time.slice(11, 16)}</td><td>${esc(l.text)}</td></tr>`).join('');
}

// ===== События =====
document.addEventListener('click', e => {
  const d = e.target.dataset;
  if (d.card) openCard(d.card);
  if (d.del) run('delete_mechanic', { id: +d.del }, 'Механик удалён');
  if (d.done) run('finish', { id: +d.done, status: 'done' }, 'Заказ закрыт');
  if (d.cancel) run('finish', { id: +d.cancel, status: 'cancelled' }, 'Заказ отменён');
});
document.addEventListener('change', e => {
  if (e.target.dataset.pick && e.target.value)
    run('assign', { orderId: +e.target.dataset.pick, mechanicId: +e.target.value }, 'Механик назначен');
});
$('#cardClose').onclick = () => $('#card').close();
$('#filter').onchange = render;
$('#sort').onchange = render;
$('#search').oninput = render;
$('#reset').onclick = () => { if (confirm('Сбросить все данные?')) run('reset', {}, 'Данные сброшены'); };

$('#svc').onchange = updateEstimate;
$('#year').onchange = updateEstimate;
$('#brand').onchange = () => { fillModels(); updateEstimate(); };
$('#orderForm').addEventListener('reset', () => setTimeout(() => { fillModels(); updateEstimate(); }, 0));

function bind(id, action, okText) {
  $(id).onsubmit = async e => {
    e.preventDefault();
    const form = e.target;
    if (await run(action, Object.fromEntries(new FormData(form)), okText)) form.reset();
  };
}
bind('#mechForm', 'add_mechanic', 'Механик добавлен');
bind('#orderForm', 'create_order', 'Заказ создан');
bind('#garageForm', 'add_garage', 'Гараж добавлен');

run('state').then(updateEstimate);
