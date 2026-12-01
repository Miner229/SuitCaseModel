/* Временная панель подбора цвета фона главного блока. Открывается ссылкой /?palette=1.
   Меняет цвет только в браузере смотрящего, на сайте ничего не сохраняется. */
(function () {
  'use strict';
  var d = document, hero = d.querySelector('.hero:not(.hero--city)');
  try {
    if (/[?&]palette=1/.test(location.search)) sessionStorage.setItem('palette', '1');
    if (/[?&]palette=0/.test(location.search)) sessionStorage.removeItem('palette');
    if (sessionStorage.getItem('palette') !== '1' || !hero) return;
  } catch (e) { return; }

  var state = { h: 212, s: .22, v: .49 };
  var presets = [['#000000', 'Чёрный'], ['#ffffff', 'Белый'], ['#d93a3a', 'Красный'], ['#e08a26', 'Оранжевый'], ['#e6d62e', 'Жёлтый'], ['#6cc04a', 'Зелёный'], ['#1f6fbf', 'Синий'], ['#7d3ad9', 'Фиолетовый'],
    ['#616e7d', 'Web Gray SW 7075'], ['#5d6266', 'Plummett F&B 272'], ['#0f3d3e', 'Цвет бренда']];

  var css = '@media(min-width:960px){.pal{left:auto!important;bottom:auto!important;right:24px;top:180px}}' + '.pal{position:fixed;left:16px;bottom:16px;z-index:90;width:300px;padding:14px;border-radius:18px;background:#f4f4f5;box-shadow:0 14px 40px rgba(0,0,0,.28);font:13px/1.4 system-ui,sans-serif;color:#222;user-select:none}' +
    '.pal__top{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;font-weight:700}.pal__x{border:0;background:#e3e3e6;width:28px;height:28px;border-radius:50%;cursor:pointer;font-size:16px}' +
    '.pal__main{display:flex;gap:12px}.pal__sv{position:relative;flex:1;height:180px;border-radius:10px;cursor:crosshair;touch-action:none}' +
    '.pal__h{position:relative;width:26px;height:180px;border-radius:8px;cursor:ns-resize;touch-action:none;background:linear-gradient(to bottom,#f00,#ff0 17%,#0f0 33%,#0ff 50%,#00f 67%,#f0f 83%,#f00)}' +
    '.pal__dot{position:absolute;width:22px;height:22px;margin:-11px 0 0 -11px;border:3px solid #fff;border-radius:50%;box-shadow:0 0 0 1px rgba(0,0,0,.35);pointer-events:none}' +
    '.pal__bar{position:absolute;left:-4px;right:-4px;height:12px;margin-top:-6px;border:3px solid #fff;border-radius:6px;box-shadow:0 0 0 1px rgba(0,0,0,.35);pointer-events:none}' +
    '.pal__sw{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}.pal__sw button{width:30px;height:30px;border-radius:7px;border:1px solid rgba(0,0,0,.15);cursor:pointer}' +
    '.pal__row{display:flex;gap:6px;align-items:center;margin-top:10px}.pal__row input{width:90px;padding:6px 8px;border:1px solid #ccc;border-radius:7px;font:inherit;text-transform:uppercase}' +
    '.pal__row button{padding:6px 10px;border:0;border-radius:7px;background:#0f3d3e;color:#fff;cursor:pointer;font:inherit}.pal__row .pal__ghost{background:#e3e3e6;color:#222}.pal__info{margin-top:8px;color:#555}' +
    '.hero--light .hero__title,.hero--light .hero__facts b{color:#14252a!important}.hero--light .hero__lead,.hero--light .hero__facts{color:#2c3b40!important}' +
    '.hero--light .btn--ghost{color:#14252a!important;border-color:#14252a!important}';
  var st = d.createElement('style'); st.textContent = css; d.head.appendChild(st);

  var el = d.createElement('div'); el.className = 'pal'; el.setAttribute('role', 'dialog'); el.setAttribute('aria-label', 'Подбор цвета фона');
  el.innerHTML = '<div class="pal__top"><span>Цвет фона (временно)</span><button class="pal__x" type="button" aria-label="Закрыть">×</button></div>' +
    '<div class="pal__main"><div class="pal__sv"><span class="pal__dot"></span></div><div class="pal__h"><span class="pal__bar"></span></div></div>' +
    '<div class="pal__sw"></div><div class="pal__row"><input aria-label="Код цвета" maxlength="7"><button type="button" data-copy>Копировать</button><button type="button" class="pal__ghost" data-reset>Сброс</button></div><div class="pal__info"></div>';
  d.body.appendChild(el);
  var sv = el.querySelector('.pal__sv'), dot = el.querySelector('.pal__dot'), hb = el.querySelector('.pal__h'), bar = el.querySelector('.pal__bar'),
    inp = el.querySelector('input'), info = el.querySelector('.pal__info'), sw = el.querySelector('.pal__sw');
  presets.forEach(function (p) { var b = d.createElement('button'); b.type = 'button'; b.style.background = p[0]; b.title = p[1] + ' ' + p[0]; b.onclick = function () { setHex(p[0]); }; sw.appendChild(b); });

  function hsv2rgb(h, s, v) { var f = function (n) { var k = (n + h / 60) % 6; return Math.round(255 * (v - v * s * Math.max(0, Math.min(k, 4 - k, 1)))); }; return [f(5), f(3), f(1)]; }
  function rgb2hsv(r, g, b) { r /= 255; g /= 255; b /= 255; var mx = Math.max(r, g, b), mn = Math.min(r, g, b), c = mx - mn, h = 0;
    if (c) h = mx === r ? ((g - b) / c) % 6 : mx === g ? (b - r) / c + 2 : (r - g) / c + 4; h = (h * 60 + 360) % 360; return { h: h, s: mx ? c / mx : 0, v: mx }; }
  function hex(rgb) { return '#' + rgb.map(function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); }
  function lum(rgb) { var a = rgb.map(function (v) { v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }); return .2126 * a[0] + .7152 * a[1] + .0722 * a[2]; }

  function render(fromInput) {
    var rgb = hsv2rgb(state.h, state.s, state.v), hx = hex(rgb), L = lum(rgb);
    sv.style.background = 'linear-gradient(to top,#000,transparent),linear-gradient(to right,#fff,hsl(' + state.h + ',100%,50%))';
    dot.style.left = state.s * 100 + '%'; dot.style.top = (1 - state.v) * 100 + '%'; dot.style.background = hx;
    bar.style.top = state.h / 360 * 100 + '%';
    hero.style.background = hx;
    // светлый фон — тёмный текст, тёмный фон — белый текст; показываем контраст текста
    var light = L > .2; hero.classList.toggle('hero--light', light);
    var cr = light ? (L + .05) / (lum([20, 37, 42]) + .05) : 1.05 / (L + .05);
    info.textContent = 'Текст: ' + (light ? 'тёмный' : 'белый') + ', контраст ' + cr.toFixed(1) + (cr >= 4.5 ? ' — читается хорошо' : ' — слабовато (норма от 4.5)');
    if (!fromInput) inp.value = hx.toUpperCase();
  }
  function setHex(h) { var m = /^#?([0-9a-f]{6})$/i.exec(h.trim()); if (!m) return; var n = parseInt(m[1], 16); var o = rgb2hsv(n >> 16, (n >> 8) & 255, n & 255);
    state.h = o.h; state.s = o.s; state.v = o.v; render(); }
  function drag(target, fn) { target.addEventListener('pointerdown', function (e) { target.setPointerCapture(e.pointerId); fn(e); var mv = function (ev) { fn(ev); };
    target.addEventListener('pointermove', mv); target.addEventListener('pointerup', function up() { target.removeEventListener('pointermove', mv); target.removeEventListener('pointerup', up); }); }); }
  var clamp = function (x) { return Math.max(0, Math.min(1, x)); };
  drag(sv, function (e) { var r = sv.getBoundingClientRect(); state.s = clamp((e.clientX - r.left) / r.width); state.v = 1 - clamp((e.clientY - r.top) / r.height); render(); });
  drag(hb, function (e) { var r = hb.getBoundingClientRect(); state.h = clamp((e.clientY - r.top) / r.height) * 359.9; render(); });
  inp.addEventListener('input', function () { if (/^#?[0-9a-f]{6}$/i.test(inp.value.trim())) { var keep = inp.value; setHex(keep); inp.value = keep.toUpperCase(); } });
  el.querySelector('[data-copy]').onclick = function () { var t = inp.value; if (navigator.clipboard) navigator.clipboard.writeText(t); this.textContent = 'Скопировано'; var b = this; setTimeout(function () { b.textContent = 'Копировать'; }, 1500); };
  el.querySelector('[data-reset]').onclick = function () { hero.style.background = ''; hero.classList.remove('hero--light'); setHex('#616e7d'); hero.style.background = ''; hero.classList.remove('hero--light'); };
  el.querySelector('.pal__x').onclick = function () { try { sessionStorage.removeItem('palette'); } catch (e) {} el.remove(); hero.style.background = ''; hero.classList.remove('hero--light'); };
  setHex(getComputedStyle(hero).backgroundColor.replace(/rgba?\((\d+),\s*(\d+),\s*(\d+).*/, function (_, r, g, b) { return hex([+r, +g, +b]); }));
})();
