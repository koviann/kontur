(function () {
  'use strict';
  var body = document.body, BASE = body.dataset.base || '/', PAGE = body.dataset.page || '';
  var csrfMeta = document.querySelector('meta[name=csrf]'), CSRF = csrfMeta ? csrfMeta.content : '';
  var $ = window.jQuery || null;
  if ($) $.ajaxSetup({ headers: { 'X-CSRF-Token': CSRF } });
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function money(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₽'; }
  var toasts = document.getElementById('toasts');
  window.toast = function (msg, opts) {
    opts = opts || {}; if (!toasts) return;
    var t = document.createElement('div'); t.className = 'k-toast t-' + (opts.type || 'ok'); t.innerHTML = '<span>' + esc(msg) + '</span>';
    if (opts.undo) { var u = document.createElement('button'); u.className = 't-undo'; u.textContent = 'Отменить'; u.onclick = function () { opts.undo(); kill(); }; t.appendChild(u); }
    var x = document.createElement('button'); x.className = 't-x'; x.innerHTML = '✕'; x.onclick = kill; t.appendChild(x);
    toasts.appendChild(t);
    var tm = setTimeout(kill, opts.undo ? 7000 : 4200);
    function kill() { clearTimeout(tm); t.classList.add('out'); setTimeout(function () { t.remove(); }, 320); }
    return t;
  };
  document.querySelectorAll('.k-toast').forEach(function (t) { var x = t.querySelector('.t-x'); if (x) x.onclick = function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 320); }; setTimeout(function () { if (t.isConnected) { t.classList.add('out'); setTimeout(function () { t.remove(); }, 320); } }, 5000); });
  var head = document.getElementById('siteHead'), backtop = document.getElementById('backtop');
  function onScroll() { if (head) head.classList.toggle('scrolled', window.scrollY > 12); if (backtop) backtop.classList.toggle('show', window.scrollY > 600); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  if (backtop) backtop.onclick = function () { window.scrollTo({ top: 0, behavior: 'smooth' }); };
  var burger = document.getElementById('burger'), mm = document.getElementById('mobileMenu');
  function closeMenu() { body.classList.remove('menu-open'); if (mm) mm.classList.remove('open'); if (burger) burger.setAttribute('aria-expanded', 'false'); }
  if (burger && mm) { burger.onclick = function () { var o = mm.classList.toggle('open'); body.classList.toggle('menu-open', o); burger.setAttribute('aria-expanded', String(o)); }; mm.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', closeMenu); }); document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); }); }
  if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (es) { es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }); }, { threshold: 0.12 }); document.querySelectorAll('.rv').forEach(function (el) { io.observe(el); }); } else document.querySelectorAll('.rv').forEach(function (el) { el.classList.add('in'); });
  document.querySelectorAll('[data-count]').forEach(function (el) { var target = parseFloat(el.dataset.count) || 0, suf = el.dataset.suffix || '', t0 = null; function step(ts) { if (!t0) t0 = ts; var p = Math.min((ts - t0) / 1100, 1); el.textContent = (target % 1 ? (target * p).toFixed(1) : Math.round(target * p)) + suf; if (p < 1) requestAnimationFrame(step); } requestAnimationFrame(step); });
  document.querySelectorAll('[data-scroll-row]').forEach(function (btn) { var row = document.querySelector(btn.dataset.scrollRow); if (row) btn.onclick = function () { row.scrollBy({ left: parseInt(btn.dataset.dir || '300', 10), behavior: 'smooth' }); }; });
  document.querySelectorAll('[data-copy]').forEach(function (btn) { btn.addEventListener('click', function () { var text = btn.dataset.copy; function done() { toast('Скопировано', { type: 'info' }); } if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, done); else { var ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (e) {} ta.remove(); done(); } }); });
  document.querySelectorAll('[data-count-for]').forEach(function (el) { var input = document.querySelector(el.dataset.countFor); if (!input) return; function upd() { el.textContent = input.value.length + ' / ' + (input.maxLength > 0 ? input.maxLength : '∞'); } input.addEventListener('input', upd); upd(); });
  function bumpBadge(c) { var b = document.getElementById('cartBadge'); if (!b) return; b.textContent = c; b.classList.toggle('zero', !c); b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump'); }
  function markErrors(form, errors) {
    form.querySelectorAll('.field,.check').forEach(function (f) { f.classList.remove('invalid'); });
    var first = null;
    Object.keys(errors).forEach(function (name) {
      if (name === 'form') { toast(errors[name], { type: 'danger' }); return; }
      var input = form.querySelector('[name="' + name + '"]'); if (!input) return;
      var field = input.closest('.field') || input.closest('.check');
      if (field) { field.classList.add('invalid'); var err = field.querySelector('.err'); if (err) err.textContent = errors[name]; if (!first) first = input; }
    });
    if (first) { first.focus(); first.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  }
  if ($) {
    $(document).on('click', '[data-add]', function (e) {
      e.preventDefault();
      var btn = this, card = btn.closest('[data-product]'), id = btn.dataset.add;
      var qi = card ? card.querySelector('input[name=qty]') : null, qty = qi ? Math.max(1, parseInt(qi.value, 10) || 1) : 1;
      btn.classList.add('loading');
      $.post(BASE + 'api.php', { action: 'cart_add', id: id, qty: qty }, null, 'json')
        .done(function (r) { if (r.ok) { bumpBadge(r.count); var old = btn.innerHTML; btn.innerHTML = '✓ Добавлено'; setTimeout(function () { btn.innerHTML = old; }, 1200); toast('Товар в корзине'); } else toast(r.message || 'Не удалось добавить', { type: 'danger' }); })
        .fail(function () { toast('Нет связи с сервером', { type: 'danger' }); })
        .always(function () { btn.classList.remove('loading'); });
    });
  }
  if (PAGE === 'cart' && $) {
    function refreshTotals(r) {
      bumpBadge(r.count);
      document.querySelectorAll('[data-line]').forEach(function (el) { var l = r.lines[el.dataset.line]; el.textContent = l ? money(l.line) : ''; });
      document.querySelectorAll('.c-row').forEach(function (row) { var l = r.lines[row.dataset.id]; var inp = row.querySelector('input[name=qty]'); if (l && inp) inp.value = l.qty; if (!l) row.remove(); });
      var t = document.getElementById('sumTotal'), n = document.getElementById('sumCount'), g = document.getElementById('sumGoods');
      if (t) t.textContent = money(r.total); if (g) g.textContent = money(r.total); if (n) n.textContent = r.count + ' шт.';
      if (r.count === 0) location.reload();
    }
    function sendUpdate(id, qty) { return $.post(BASE + 'api.php', { action: 'cart_update', id: id, qty: qty }, null, 'json'); }
    $(document).on('click', '.c-row .q-btn', function () {
      var row = this.closest('.c-row'), input = row.querySelector('input[name=qty]'), id = row.dataset.id, old = parseInt(input.value, 10) || 1;
      var next = Math.max(0, old + (this.dataset.dir === 'up' ? 1 : -1));
      if (next === 0) { removeRow(row); return; }
      input.value = next;
      sendUpdate(id, next).done(function (r) { if (r.ok) refreshTotals(r); else { input.value = old; toast(r.message || 'Ошибка', { type: 'danger' }); } }).fail(function () { input.value = old; toast('Нет связи', { type: 'danger' }); });
    });
    $(document).on('change', '.c-row input[name=qty]', function () { var row = this.closest('.c-row'), v = parseInt(this.value, 10); if (!v || v < 1) { this.value = 1; v = 1; } var self = this; sendUpdate(row.dataset.id, v).done(function (r) { if (r.ok) refreshTotals(r); else { self.value = 1; toast(r.message || 'Ошибка', { type: 'danger' }); } }); });
    function removeRow(row) {
      var id = row.dataset.id, qty = parseInt(row.querySelector('input[name=qty]').value, 10) || 1, next = row.nextElementSibling, parent = row.parentNode;
      sendUpdate(id, 0).done(function (r) {
        if (!r.ok) { toast(r.message || 'Ошибка', { type: 'danger' }); return; }
        row.classList.add('removing'); setTimeout(function () { row.remove(); if (r.count === 0) location.reload(); }, 250);
        toast('Товар убран', { type: 'info', undo: function () { sendUpdate(id, qty).done(function (r2) { if (r2.ok) { parent.insertBefore(row, next); row.classList.remove('removing'); refreshTotals(r2); } }); } });
      }).fail(function () { toast('Нет связи — строка осталась', { type: 'danger' }); });
    }
    $(document).on('click', '.c-remove', function (e) { e.preventDefault(); removeRow(this.closest('.c-row')); });
    $('#checkoutForm').on('submit', function (e) {
      e.preventDefault(); var form = this, btn = form.querySelector('button[type=submit]'); if (!form.reportValidity()) return; btn.classList.add('loading');
      $.post(BASE + 'api.php', $(form).serialize() + '&action=checkout', null, 'json').done(function (r) {
        if (r.ok) { bumpBadge(0); document.querySelector('.cart-layout').outerHTML = '<div class="success-panel"><div class="ok-ring">✓</div><h2>Заказ №' + r.id + ' собран</h2><p>Сумма <b class="mono">' + money(r.total) + '</b>. Заберите в студии.</p><div class="success-actions"><a class="btn btn-ink" href="' + BASE + 'account.php">Мои заказы</a></div></div>'; window.scrollTo({ top: 0, behavior: 'smooth' }); }
        else { markErrors(form, r.errors || {}); toast(r.message || 'Проверьте поля', { type: 'danger' }); }
      }).fail(function () { toast('Нет связи', { type: 'danger' }); }).always(function () { btn.classList.remove('loading'); });
    });
  }
  if (PAGE === 'schedule' && $) {
    var form = document.getElementById('sf'), tbody = document.getElementById('schedBody'), countLabel = document.getElementById('schedCount'), emptyBox = document.getElementById('schedEmpty'), errBox = document.getElementById('schedError'), tableWrap = document.getElementById('schedTable');
    var seq = 0, currentXhr = null, debounce = null;
    function rowHtml(r) { var seats = r.left > 0 ? esc(r.left + ' / ' + r.seats) : '<span class="badge b-declined">нет</span>'; var act = r.left > 0 ? '<a class="btn btn-line btn-sm" href="' + BASE + 'booking.php?master=' + r.master_id + '&slot=' + r.id + '">Записаться</a>' : '<span class="small muted">—</span>'; return '<tr><td><span class="day-tag">' + esc(r.dayShort) + '</span></td><td class="mono">' + esc(r.time) + '</td><td><span class="chip"><i class="chip-dot" style="background:' + esc(r.hue) + '"></i>' + esc(r.master) + '</span><div class="small muted">' + esc(r.style) + '</div></td><td>' + esc(r.kind) + '</td><td class="mono">' + seats + '</td><td class="mono">' + esc(r.price) + '</td><td>' + act + '</td></tr>'; }
    function skeleton() { var s = ''; for (var i = 0; i < 4; i++) s += '<tr class="skel-row"><td colspan="7"><div class="skel" style="width:' + (90 - i * 12) + '%"></div></td></tr>'; tbody.innerHTML = s; }
    function load() {
      if (!form) return; var my = ++seq; if (currentXhr) currentXhr.abort();
      skeleton(); emptyBox.classList.add('hide'); errBox.classList.add('hide'); tableWrap.classList.remove('hide');
      currentXhr = $.getJSON(BASE + 'api.php', $(form).serialize() + '&action=schedule').done(function (r) {
        if (my !== seq || !r.ok) { if (my === seq) showError(); return; }
        tbody.innerHTML = r.rows.map(rowHtml).join(''); countLabel.textContent = 'Найдено: ' + r.rows.length;
        if (!r.rows.length) { tableWrap.classList.add('hide'); emptyBox.classList.remove('hide'); }
        document.querySelectorAll('.ws-cell').forEach(function (c) { var n = c.querySelector('.ws-n'); if (n) n.textContent = r.days[c.dataset.day] || 0; c.classList.toggle('active', String(form.day.value) === c.dataset.day); });
        var url = new URL(location.href); ['master_id', 'day', 'kind', 'q'].forEach(function (k) { var v = form[k] ? form[k].value : ''; if (v && v !== '0') url.searchParams.set(k, v); else url.searchParams.delete(k); }); history.replaceState(null, '', url);
      }).fail(function (xhr, status) { if (status !== 'abort' && my === seq) showError(); });
    }
    function showError() { tbody.innerHTML = ''; tableWrap.classList.add('hide'); errBox.classList.remove('hide'); }
    function resetFilters() { form.master_id.value = '0'; form.day.value = '0'; form.kind.value = ''; form.q.value = ''; load(); }
    $(form).on('change', 'select', load);
    $(form).on('input', 'input[name=q]', function () { clearTimeout(debounce); debounce = setTimeout(load, 320); });
    $(form).on('submit', function (e) { e.preventDefault(); load(); });
    var reset = document.getElementById('sfReset'); if (reset) reset.onclick = resetFilters;
    var emptyReset = document.getElementById('emptyReset'); if (emptyReset) emptyReset.onclick = resetFilters;
    document.querySelectorAll('.ws-cell').forEach(function (c) { c.addEventListener('click', function () { form.day.value = form.day.value === c.dataset.day ? '0' : c.dataset.day; load(); }); });
    var retry = document.getElementById('schedRetry'); if (retry) retry.onclick = load;
  }
  if (PAGE === 'booking' && $) {
    var masterSel = document.getElementById('bkMaster'), slotSel = document.getElementById('bkSlot'), dateInput = document.getElementById('bkDate'), slotCache = {}, slotSeq = 0, slotXhr = null;
    function fillSlots(masterId, keep) {
      if (!slotSel) return; var my = ++slotSeq; if (slotXhr) slotXhr.abort();
      function render(rows) { if (my !== slotSeq) return; var html = '<option value="">Выберите время</option>'; rows.forEach(function (r) { var sel = keep && String(keep) === String(r.id) ? ' selected' : ''; html += '<option value="' + r.id + '"' + sel + '>' + esc(r.dayShort + ' · ' + r.time + ' · ' + r.kind) + ' · ' + esc(r.date) + '</option>'; }); slotSel.innerHTML = html; if (keep && dateInput) { rows.forEach(function (r) { if (String(r.id) === String(keep)) dateInput.value = r.date; }); } }
      if (!masterId) { slotSel.innerHTML = '<option value="">Сначала выберите мастера</option>'; return; }
      if (slotCache[masterId]) { render(slotCache[masterId]); return; }
      slotXhr = $.getJSON(BASE + 'api.php', { action: 'schedule', master_id: masterId }).done(function (r) { slotCache[masterId] = r.rows; render(r.rows); }).fail(function (xhr, status) { if (status !== 'abort') { slotSel.innerHTML = '<option value="">Не удалось загрузить окна</option>'; toast('Не удалось загрузить расписание', { type: 'danger' }); } });
    }
    if (masterSel && slotSel) { masterSel.addEventListener('change', function () { fillSlots(this.value, null); }); if (masterSel.value) fillSlots(masterSel.value, slotSel.dataset.preselect); }
    if (slotSel && dateInput) slotSel.addEventListener('change', function () { var opt = this.options[this.selectedIndex]; if (opt && opt.value) { /* дата подставляется из выбранного окна при загрузке */ } });
    $('#bookingForm').on('submit', function (e) {
      e.preventDefault(); var form = this, btn = form.querySelector('button[type=submit]'); if (!form.reportValidity()) return; btn.classList.add('loading');
      $.post(BASE + 'api.php', $(form).serialize() + '&action=booking', null, 'json').done(function (r) {
        if (r.ok) { document.getElementById('bookingWrap').innerHTML = '<div class="success-panel"><div class="ok-ring">✓</div><h2>Заявка №' + r.id + ' принята</h2><p>' + esc(r.name) + ', мы позвоним и подтвердим время.</p><div class="success-actions"><a class="btn btn-ink" href="' + BASE + 'account.php">В кабинет</a></div></div>'; window.scrollTo({ top: 0, behavior: 'smooth' }); }
        else { markErrors(form, r.errors || {}); toast(r.message || 'Проверьте поля', { type: 'danger' }); }
      }).fail(function () { toast('Нет связи', { type: 'danger' }); }).always(function () { btn.classList.remove('loading'); });
    });
  }
  if (PAGE === 'portfolio') {
    var tiles = Array.prototype.slice.call(document.querySelectorAll('.w-tile'));
    var chips = document.querySelectorAll('[data-style-filter]'), masterSelect = document.getElementById('pfMaster'), pfCount = document.getElementById('pfCount');
    var curStyle = 'all';
    function applyPf() { var m = masterSelect ? masterSelect.value : '0', shown = 0; tiles.forEach(function (t) { var ok = (curStyle === 'all' || t.dataset.style === curStyle) && (m === '0' || t.dataset.master === m); t.classList.toggle('hide', !ok); if (ok) shown++; }); if (pfCount) pfCount.textContent = 'Показано работ: ' + shown; var url = new URL(location.href); if (curStyle !== 'all') url.searchParams.set('style', curStyle); else url.searchParams.delete('style'); if (m !== '0') url.searchParams.set('master', m); else url.searchParams.delete('master'); history.replaceState(null, '', url); }
    chips.forEach(function (c) { c.addEventListener('click', function () { chips.forEach(function (x) { x.classList.remove('active'); }); c.classList.add('active'); curStyle = c.dataset.styleFilter; applyPf(); }); });
    if (masterSelect) masterSelect.addEventListener('change', applyPf);
    var initStyle = new URL(location.href).searchParams.get('style'); if (initStyle) { var chip = document.querySelector('[data-style-filter="' + initStyle + '"]'); if (chip) { chips.forEach(function (x) { x.classList.remove('active'); }); chip.classList.add('active'); curStyle = initStyle; } }
    applyPf();
    var modal = document.getElementById('workModal');
    if (modal) { var mArt = modal.querySelector('.modal-art'); tiles.forEach(function (t) { t.addEventListener('click', function () { mArt.innerHTML = t.querySelector('.w-art .art').outerHTML; modal.querySelector('[data-m-title]').textContent = t.dataset.title; modal.querySelector('[data-m-meta]').textContent = t.dataset.hours + ' ч · ' + t.dataset.style; modal.querySelector('[data-m-desc]').textContent = t.dataset.desc; modal.querySelector('[data-m-price]').textContent = money(t.dataset.price); modal.querySelector('[data-m-chip]').innerHTML = '<i class="chip-dot" style="background:' + t.dataset.hue + '"></i>' + esc(t.dataset.masterName); modal.querySelector('[data-m-cta]').href = BASE + 'booking.php?work=' + t.dataset.id; modal.classList.add('open'); body.classList.add('modal-open'); }); }); function cm() { modal.classList.remove('open'); body.classList.remove('modal-open'); } modal.querySelector('.modal-close').addEventListener('click', cm); modal.querySelector('.scrim').addEventListener('click', cm); document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cm(); }); }
  }
  if (PAGE === 'shop') { var grid = document.getElementById('shopGrid'), cards = grid ? Array.prototype.slice.call(grid.children) : [], chips2 = document.querySelectorAll('[data-cat-filter]'), sortSel = document.getElementById('shopSort'), curCat = 'all'; function applyShop() { var sort = sortSel ? sortSel.value : 'default'; var vis = cards.filter(function (c) { var ok = curCat === 'all' || c.dataset.cat === curCat; c.classList.toggle('hide', !ok); return ok; }); vis.sort(function (a, b) { if (sort === 'price-asc') return a.dataset.price - b.dataset.price; if (sort === 'price-desc') return b.dataset.price - a.dataset.price; if (sort === 'name') return a.dataset.name.localeCompare(b.dataset.name, 'ru'); return a.dataset.id - b.dataset.id; }); vis.forEach(function (c) { grid.appendChild(c); }); } chips2.forEach(function (c) { c.addEventListener('click', function () { chips2.forEach(function (x) { x.classList.remove('active'); }); c.classList.add('active'); curCat = c.dataset.catFilter; applyShop(); }); }); if (sortSel) sortSel.addEventListener('change', applyShop); }
  document.querySelectorAll('[data-fill]').forEach(function (btn) { btn.addEventListener('click', function () { var p = btn.dataset.fill.split('|'); var em = document.querySelector('input[name=email]'), pw = document.querySelector('input[name=pass]'); if (em) em.value = p[0]; if (pw) pw.value = p[1]; toast('Данные подставлены', { type: 'info' }); }); });
  if (PAGE === 'account' && $) { $(document).on('click', '[data-cancel]', function () { var btn = this, id = btn.dataset.cancel, card = btn.closest('.req-card'); $.post(BASE + 'api.php', { action: 'request_cancel', id: id }, null, 'json').done(function (r) { if (r.ok) { card.querySelector('.badge').outerHTML = '<span class="badge b-canceled">Отменена</span>'; btn.remove(); toast('Заявка отменена', { type: 'info', undo: function () { $.post(BASE + 'api.php', { action: 'request_uncancel', id: id }, null, 'json').done(function (r2) { if (r2.ok) location.reload(); else toast(r2.message || 'Вернуть нельзя', { type: 'danger' }); }); } }); } else toast(r.message || 'Не удалось', { type: 'danger' }); }); }); }
  if (PAGE === 'admin' && $) {
    var STATUS = { new: 'Новая', confirmed: 'Подтверждена', done: 'Выполнена', declined: 'Отклонена', canceled: 'Отменена' };
    function setBadge(el, s, l) { el.className = 'badge b-' + s; el.textContent = l; }
    $(document).on('change', 'select[data-status]', function () { var sel = this, id = sel.dataset.id, kind = sel.dataset.status, val = sel.value, prev = sel.dataset.prev || 'new', row = sel.closest('tr'), badgeEl = row ? row.querySelector('.badge') : null; if (badgeEl && kind === 'request') setBadge(badgeEl, val, STATUS[val]); $.post(BASE + 'api.php', { action: kind === 'request' ? 'request_status' : 'order_status', id: id, status: val }, null, 'json').done(function (r) { if (r.ok) { sel.dataset.prev = val; toast('Статус обновлён'); } else { sel.value = prev; if (badgeEl && kind === 'request') setBadge(badgeEl, prev, STATUS[prev]); toast(r.message || 'Ошибка', { type: 'danger' }); } }).fail(function () { sel.value = prev; if (badgeEl && kind === 'request') setBadge(badgeEl, prev, STATUS[prev]); toast('Нет связи', { type: 'danger' }); }); });
    $(document).on('click', '[data-del-req]', function (e) { e.stopPropagation(); var id = this.dataset.delReq, row = this.closest('tr'), next = row.nextElementSibling, parent = row.parentNode; $.post(BASE + 'api.php', { action: 'request_delete', id: id }, null, 'json').done(function (r) { if (r.ok) { row.remove(); toast('Заявка удалена', { type: 'info', undo: function () { $.post(BASE + 'api.php', { action: 'request_restore', id: id }, null, 'json').done(function (r2) { if (r2.ok) parent.insertBefore(row, next); }); } }); } }); });
    var drawer = document.getElementById('reqDrawer'), dScrim = document.getElementById('drawerScrim');
    function closeDrawer() { if (drawer) drawer.classList.remove('open'); if (dScrim) dScrim.classList.remove('open'); body.classList.remove('modal-open'); }
    $(document).on('click', 'tr[data-req]', function (e) { if ($(e.target).closest('select,button,a,input').length) return; var d; try { d = JSON.parse(this.dataset.req); } catch (err) { return; } if (!drawer) return; drawer.querySelector('[data-d-id]').textContent = 'Заявка №' + d.id; drawer.querySelector('[data-d-badge]').innerHTML = '<span class="badge b-' + d.status + '">' + (STATUS[d.status] || d.status) + '</span>'; drawer.querySelector('[data-d-name]').textContent = d.name; drawer.querySelector('[data-d-phone]').innerHTML = '<a href="tel:' + esc(d.phone.replace(/\D/g, '')) + '">' + esc(d.phone) + '</a>'; drawer.querySelector('[data-d-email]').textContent = d.email || '—'; drawer.querySelector('[data-d-master]').textContent = d.master || '—'; drawer.querySelector('[data-d-slot]').textContent = d.slot || '—'; drawer.querySelector('[data-d-date]').textContent = d.date || '—'; drawer.querySelector('[data-d-idea]').textContent = d.idea || 'Без описания'; drawer.querySelector('[data-d-created]').textContent = d.created; drawer.classList.add('open'); dScrim.classList.add('open'); body.classList.add('modal-open'); });
    if (dScrim) dScrim.addEventListener('click', closeDrawer); var dClose = document.getElementById('drawerClose'); if (dClose) dClose.addEventListener('click', closeDrawer); document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(); });
    var bulkBar = document.getElementById('bulkBar'); function selectedIds() { return Array.prototype.map.call(document.querySelectorAll('.req-check:checked'), function (c) { return c.value; }); } function updBulk() { var ids = selectedIds(); if (bulkBar) { bulkBar.classList.toggle('show', ids.length > 0); var n = bulkBar.querySelector('[data-bulk-n]'); if (n) n.textContent = ids.length; } }
    $(document).on('change', '.req-check', updBulk); var checkAll = document.getElementById('checkAll'); if (checkAll) checkAll.addEventListener('change', function () { document.querySelectorAll('.req-check').forEach(function (c) { c.checked = checkAll.checked; }); updBulk(); });
    $(document).on('click', '[data-bulk]', function () { var op = this.dataset.bulk, ids = selectedIds(); if (!ids.length) return; $.post(BASE + 'api.php', { action: 'request_bulk', op: op, ids: ids }, null, 'json').done(function (r) { if (!r.ok) { toast(r.message || 'Ошибка', { type: 'danger' }); return; } if (op === 'delete') { ids.forEach(function (id) { var c = document.querySelector('.req-check[value="' + id + '"]'); if (c) c.closest('tr').remove(); }); toast('Удалено: ' + ids.length, { type: 'info', undo: function () { $.post(BASE + 'api.php', { action: 'request_bulk', op: 'restore', ids: ids }, null, 'json').done(function () { location.reload(); }); } }); } else { ids.forEach(function (id) { var c = document.querySelector('.req-check[value="' + id + '"]'); if (!c) return; var row = c.closest('tr'), sel = row.querySelector('select[data-status]'); if (sel) { sel.value = op; sel.dataset.prev = op; } var b = row.querySelector('.badge'); if (b) setBadge(b, op, STATUS[op]); c.checked = false; }); toast('Статус обновлён'); } if (checkAll) checkAll.checked = false; updBulk(); }); });
    var artSel = document.getElementById('artSelect'), artPrev = document.getElementById('artPreview'); if (artSel && artPrev) artSel.addEventListener('change', function () { $.getJSON(BASE + 'api.php', { action: 'art', key: artSel.value }).done(function (r) { if (r.ok) artPrev.innerHTML = r.svg; }); });
  }
})();