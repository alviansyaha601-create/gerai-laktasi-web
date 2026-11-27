// Mengganti tampilan semua <select> menjadi dropdown kustom. <select> aslinya tetap ada
// (disembunyikan) sehingga form, validasi, dan event 'change' berjalan seperti biasa.
(function () {
  var PANAH = '<svg class="dd-panah" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
  var terbuka = null;

  function tutup() { if (terbuka) { terbuka.classList.remove('buka'); terbuka = null; } }

  function bangun(sel) {
    if (sel._dd) return;
    sel._dd = true;
    var w = sel.parentNode;
    if (w.classList && w.classList.contains('dd')) {           // hasil cloneNode: buang tampilan lama
      Array.prototype.slice.call(w.children).forEach(function (c) { if (c !== sel) w.removeChild(c); });
    } else {
      w = document.createElement('div'); w.className = 'dd';
      sel.parentNode.insertBefore(w, sel); w.appendChild(sel);
    }
    if (sel.style.maxWidth) w.style.maxWidth = sel.style.maxWidth;
    var statusPil = sel.classList.contains('pilih-status');
    if (statusPil) w.classList.add('pilih-status');

    var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'dd-btn';
    btn.setAttribute('aria-haspopup', 'listbox');
    var teks = document.createElement('span'); teks.className = 'dd-teks';
    btn.appendChild(teks); btn.insertAdjacentHTML('beforeend', PANAH);
    var ul = document.createElement('ul'); ul.className = 'dd-daftar'; ul.setAttribute('role', 'listbox');
    w.appendChild(btn); w.appendChild(ul);
    sel.tabIndex = -1;

    var sorot = -1;
    function segarkan() {
      var o = sel.options[sel.selectedIndex];
      teks.textContent = o ? o.text : '';
      teks.classList.toggle('dd-kosong', !o || o.value === '');
      if (statusPil) { btn.className = 'dd-btn pilih-status ' + (sel.className.match(/\b(ok|warn|bad)\b/) || ['', ''])[0]; }
      ul.innerHTML = '';
      Array.prototype.forEach.call(sel.options, function (op, i) {
        var li = document.createElement('li'); li.className = 'dd-item' + (i === sel.selectedIndex ? ' pilih' : '') + (op.disabled ? ' mati' : '');
        li.setAttribute('role', 'option'); li.textContent = op.text; li.dataset.i = i;
        ul.appendChild(li);
      });
    }
    function buka() {
      if (terbuka && terbuka !== w) tutup();
      segarkan(); w.classList.add('buka'); terbuka = w;
      var r = w.getBoundingClientRect();
      w.classList.toggle('atas', window.innerHeight - r.bottom < 290 && r.top > window.innerHeight - r.bottom);
      sorot = sel.selectedIndex; tandai();
      var p = ul.querySelector('.pilih'); if (p) ul.scrollTop = p.offsetTop - 60;
    }
    function tandai() {
      Array.prototype.forEach.call(ul.children, function (li, i) { li.classList.toggle('sorot', i === sorot); });
      var s = ul.children[sorot]; if (s) { if (s.offsetTop < ul.scrollTop) ul.scrollTop = s.offsetTop; else if (s.offsetTop + s.offsetHeight > ul.scrollTop + ul.clientHeight) ul.scrollTop = s.offsetTop + s.offsetHeight - ul.clientHeight; }
    }
    function pilih(i) {
      if (sel.options[i].disabled) return;
      var beda = sel.selectedIndex !== i;
      sel.selectedIndex = i; tutup(); segarkan(); btn.focus();
      if (beda) sel.dispatchEvent(new Event('change', { bubbles: true }));
    }

    btn.addEventListener('click', function (e) { e.stopPropagation(); w.classList.contains('buka') ? tutup() : buka(); });
    ul.addEventListener('click', function (e) { var li = e.target.closest('.dd-item'); if (li) { e.stopPropagation(); pilih(+li.dataset.i); } });
    btn.addEventListener('keydown', function (e) {
      var buk = w.classList.contains('buka'), n = sel.options.length;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (!buk) { buka(); return; }
        sorot = Math.max(0, Math.min(n - 1, sorot + (e.key === 'ArrowDown' ? 1 : -1))); tandai();
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault(); buk ? pilih(sorot) : buka();
      } else if (e.key === 'Escape') { tutup(); }
    });
    sel.addEventListener('change', segarkan);
    segarkan();
  }

  function semua(akar) { Array.prototype.forEach.call((akar || document).querySelectorAll('select:not([multiple])'), bangun); }
  document.addEventListener('click', tutup);
  window.ddSegarkan = function () { semua(); Array.prototype.forEach.call(document.querySelectorAll('select'), function (s) { s.dispatchEvent(new Event('change')); }); };
  function mulai() {
    semua();
    new MutationObserver(function () { semua(); }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai); else mulai();
})();