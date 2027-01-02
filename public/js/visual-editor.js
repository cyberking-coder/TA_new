/* On-page editor for designed pages. Click any text to change it; hover a box to copy/remove/move it. */
(function () {
  'use strict';
  var C = window.VE_CONFIG || {};
  var region = document.querySelector('[data-ve-region]');
  if (!region) return;

  var SKIP = /^(SCRIPT|STYLE|SVG|BUTTON|IFRAME|IMG|INPUT|SELECT|TEXTAREA|NOSCRIPT)$/;
  var dirty = false;

  function inKeep(el) { return !!el.closest('[data-ve-keep]'); }
  function hasOwnText(el) {
    for (var i = 0; i < el.childNodes.length; i++) {
      var n = el.childNodes[i];
      if (n.nodeType === 3 && n.textContent.trim() !== '') return true;
    }
    return false;
  }
  function makeEditable(root) {
    root.querySelectorAll('*').forEach(function (el) {
      if (SKIP.test(el.tagName) || el.closest('svg') || inKeep(el)) return;
      if (!hasOwnText(el)) return;
      var p = el.parentElement;
      while (p && p !== region) { if (p.hasAttribute('data-ve-edit')) return; p = p.parentElement; }
      el.setAttribute('data-ve-edit', '');
      el.setAttribute('contenteditable', 'true');
      el.setAttribute('spellcheck', 'true');
    });
  }
  makeEditable(region);

  region.addEventListener('input', function () { setDirty(true, true); });
  region.addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (a && region.contains(a)) { e.preventDefault(); }
    updateLinkBtn();
  }, true);
  region.addEventListener('keydown', function (e) {
    // Enter inside a heading/label would split the design; use Shift+Enter for a line break.
    if (e.key === 'Enter' && !e.shiftKey && e.target.closest('[data-ve-edit]')) {
      var t = e.target.closest('[data-ve-edit]').tagName;
      if (t !== 'LI' && t !== 'P' && t !== 'DD' && t !== 'TD') { e.preventDefault(); }
    }
  });
  // Paste as plain text so outside formatting doesn't break the design.
  region.addEventListener('paste', function (e) {
    if (!e.target.closest('[data-ve-edit]')) return;
    e.preventDefault();
    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
    document.execCommand('insertText', false, text);
  });

  /* ---------- bottom toolbar ---------- */
  var bar = document.createElement('div');
  bar.className = 've-bar';
  bar.innerHTML =
    '<div class="ve-left"><strong>Editing: ' + esc(C.title || 'page') + '</strong>' +
    '<span class="ve-hint">Click any text to change it. Hover a box to copy, move or remove it.</span></div>' +
    '<div class="ve-tools">' +
      '<button type="button" data-cmd="bold" title="Bold"><b>B</b></button>' +
      '<span class="ve-colors" title="Text colour">' +
        ['#c0261b', '#3f6b1f', '#1d4f9c', '#c85a00', '#7a1f2b', '#9a7b22'].map(function (c) {
          return '<button type="button" class="ve-swatch" data-color="' + c + '" style="background:' + c + '"></button>';
        }).join('') +
        '<button type="button" data-cmd="removeFormat" title="Remove colour / bold">A&#824;</button>' +
      '</span>' +
      '<span class="ve-group" title="Text size">' +
        '<button type="button" data-size="-1" title="Smaller text">A&minus;</button>' +
        '<button type="button" data-size="0" title="Normal size">A</button>' +
        '<button type="button" data-size="1" title="Bigger text">A+</button>' +
      '</span>' +
      '<span class="ve-group" title="Alignment">' +
        '<button type="button" data-align="left" title="Align left">' + alignIcon('left') + '</button>' +
        '<button type="button" data-align="center" title="Centre">' + alignIcon('center') + '</button>' +
        '<button type="button" data-align="right" title="Align right">' + alignIcon('right') + '</button>' +
        '<button type="button" data-align="justify" title="Justify (straight left and right edges)">' + alignIcon('justify') + '</button>' +
      '</span>' +
      '<span class="ve-group" title="Add new text">' +
        '<button type="button" data-add="p" title="Add a paragraph below the text you clicked">+ Add text</button>' +
        '<button type="button" data-add="h2" title="Add a heading below the text you clicked">+ Add heading</button>' +
      '</span>' +
      '<span class="ve-group" title="Links and PDFs">' +
        '<button type="button" data-act="addlink" title="Select some words first, then click to turn them into a link">🔗 Add link</button>' +
        '<button type="button" data-act="addpdf" title="Click, then click on the page where the PDF should go">📄 Add PDF</button>' +
        '<button type="button" data-act="link" disabled title="Click a link first">Change link</button>' +
      '</span>' +
      '<span class="ve-group" title="Undo / redo">' +
        '<button type="button" data-act="undo" title="Undo the last change (Ctrl+Z)">↶ Undo</button>' +
        '<button type="button" data-act="redo" title="Redo (Ctrl+Y)">↷ Redo</button>' +
      '</span>' +
    '</div>' +
    '<div class="ve-right">' +
      '<span class="ve-status" aria-live="polite"></span>' +
      (C.edited ? '<button type="button" data-act="reset" class="ve-ghost">Restore original</button>' : '') +
      '<a class="ve-ghost" href="' + attr(C.backUrl) + '">Close</a>' +
      '<button type="button" data-act="save" class="ve-save">Save changes</button>' +
    '</div>';
  document.body.appendChild(bar);
  document.body.classList.add('ve-on');

  var statusEl = bar.querySelector('.ve-status');
  setTimeout(checkEmpty, 0);
  var linkBtn = bar.querySelector('[data-act="link"]');
  var lastLink = null;

  bar.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });
  bar.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    if (b.dataset.cmd) { document.execCommand('styleWithCSS', false, true); document.execCommand(b.dataset.cmd, false, null); setDirty(true); }
    if (b.dataset.color) { document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, b.dataset.color); setDirty(true); }
    if (b.dataset.size !== undefined) resize(parseInt(b.dataset.size, 10));
    if (b.dataset.align) align(b.dataset.align);
    if (b.dataset.add) addText(b.dataset.add);
    if (b.dataset.act === 'undo') undo();
    if (b.dataset.act === 'redo') redo();
    if (b.dataset.act === 'save') save();
    if (b.dataset.act === 'reset') reset();
    if (b.dataset.act === 'link' && lastLink) changeLink(lastLink);
    if (b.dataset.act === 'addlink') addLink();
    if (b.dataset.act === 'addpdf') addPdf();
  });

  /* ---------- text size & alignment ---------- */
  function alignIcon(side) {
    var rows = side === 'left' ? [[3, 18], [3, 12], [3, 16]] : side === 'right' ? [[3, 18], [9, 12], [5, 16]]
      : side === 'justify' ? [[3, 18], [3, 18], [3, 18]] : [[3, 18], [6, 12], [4, 16]];
    return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">' +
      rows.map(function (r, i) { return '<line x1="' + r[0] + '" x2="' + (r[0] + r[1]) + '" y1="' + (6 + i * 6) + '" y2="' + (6 + i * 6) + '"/>'; }).join('') + '</svg>';
  }
  // The editable block the cursor is in (remembered, because clicking the toolbar must not lose it).
  var lastBlock = null;
  function currentBlock() {
    var sel = window.getSelection();
    var node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
    var el = node && region.contains(node) ? node.closest('[data-ve-edit]') : null;
    if (el) lastBlock = el;
    return el || (lastBlock && document.contains(lastBlock) ? lastBlock : null);
  }
  document.addEventListener('selectionchange', currentBlock);
  function px(el) { return parseFloat(getComputedStyle(el).fontSize) || 16; }
  function emOf(el, targetPx) {
    var parent = el.parentElement || region;
    return (Math.round(targetPx / px(parent) * 100) / 100) + 'em';
  }
  function resize(step) {
    var sel = window.getSelection(), block = currentBlock();
    if (!block) { status('Click the text you want to resize first.', true); return; }
    // Some words selected inside one block: size just those words.
    if (step !== 0 && sel && !sel.isCollapsed && sel.rangeCount && block.contains(sel.getRangeAt(0).commonAncestorContainer)) {
      var range = sel.getRangeAt(0), span = document.createElement('span');
      var basePx = px(range.commonAncestorContainer.nodeType === 1 ? range.commonAncestorContainer : range.commonAncestorContainer.parentElement);
      span.appendChild(range.extractContents());
      range.insertNode(span);
      span.style.fontSize = emOf(span, Math.round(basePx * (step > 0 ? 1.2 : 0.84)));
      sel.removeAllRanges(); var r = document.createRange(); r.selectNodeContents(span); sel.addRange(r);
      setDirty(true); return;
    }
    if (step === 0) {
      block.style.fontSize = '';
      block.querySelectorAll('[style*="font-size"]').forEach(function (n) { n.style.fontSize = ''; });
    } else {
      block.style.fontSize = '';
      var now = px(block);
      block.style.fontSize = emOf(block, Math.max(10, Math.round(now * (step > 0 ? 1.15 : 0.87))));
    }
    if (!block.getAttribute('style')) block.removeAttribute('style');
    setDirty(true);
  }
  function align(side) {
    var block = currentBlock();
    if (!block) { status('Click the text you want to align first.', true); return; }
    // text-align only works on block elements; climb from inline ones (links, bold…) to the nearest block.
    var el = block;
    while (el && el !== region && /^(inline|inline-block|contents)$/.test(getComputedStyle(el).display)) el = el.parentElement;
    if (!el || el === region) el = block;
    el.style.textAlign = side === 'left' ? '' : side;
    if (side === 'left' && getComputedStyle(el).textAlign !== 'left' && getComputedStyle(el).textAlign !== 'start') el.style.textAlign = 'left';
    if (!el.getAttribute('style')) el.removeAttribute('style');
    setDirty(true);
  }

  /* ---------- add new text ---------- */
  function isInline(el) { return /^(inline|inline-block|contents)$/.test(getComputedStyle(el).display); }
  function makeNew(tag) {
    var el = document.createElement(tag);
    el.textContent = tag === 'p' ? 'Type your text here' : 'Your heading';
    el.setAttribute('data-ve-edit', ''); el.setAttribute('contenteditable', 'true'); el.setAttribute('spellcheck', 'true');
    el.setAttribute('data-ve-box', ''); // so it can be moved / copied / removed like other boxes
    return el;
  }
  // Put `el` next to `ref` (before/after) so it takes a whole line, whatever layout the parent uses.
  function placeNew(el, ref, before) {
    var parent = ref ? ref.parentNode : region;
    var node = el;
    // Directly in the page (between full-width bands): wrap it in the normal page width.
    if (parent === region && C.mode !== 'body') {
      node = document.createElement('section');
      node.className = 'frame ve-added';
      node.appendChild(el);
    }
    var firstScript = Array.prototype.find.call(region.children, function (c) { return c.tagName === 'SCRIPT'; });
    parent.insertBefore(node, ref ? (before ? ref : ref.nextSibling) : (firstScript || null));
    var d = getComputedStyle(parent).display;
    if (/grid/.test(d)) node.style.gridColumn = '1 / -1';
    if (/flex/.test(d)) { node.style.flexBasis = '100%'; node.style.width = '100%'; }
    el.focus();
    var r = document.createRange(); r.selectNodeContents(el);
    var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r);
    lastBlock = el;
    checkEmpty(); setDirty(true);
  }

  // Placement mode: after "+ Add text", a line follows the mouse; click to drop the text there.
  var placing = null, guide = document.createElement('div');
  guide.className = 've-guide'; guide.innerHTML = '<span>Click to add here</span>';
  document.body.appendChild(guide);
  var SKIP_UP = /^(LI|TD|TH|DT|DD|TR|TBODY|THEAD|TFOOT|SUMMARY|A|STRONG|B|EM|I|SPAN|SMALL|TIME|IMG|SVG|PATH|BR|LABEL|U|MARK)$/;
  // Is this box sharing a line with a sibling (e.g. one card in a row of cards)?
  function sideBySide(node) {
    var par = node.parentElement;
    if (!par || !/grid|flex/.test(getComputedStyle(par).display)) return false;
    var r = node.getBoundingClientRect();
    // Wide columns (e.g. the text beside the book cover) take new text inside them;
    // only narrow boxes such as a row of cards send it below the whole row.
    if (r.width >= par.getBoundingClientRect().width * 0.4) return false;
    return Array.prototype.some.call(par.children, function (c) {
      if (c === node || !c.getClientRects().length) return false;
      var o = c.getBoundingClientRect();
      var sameLine = o.top < r.bottom - 2 && o.bottom > r.top + 2;
      var apart = o.right <= r.left + 2 || o.left >= r.right - 2;
      return sameLine && apart;
    });
  }
  function targetAt(x, y) {
    var el = document.elementFromPoint(x, y);
    if (!el || el.closest('.ve-bar, .ve-box, .ve-guide') || !region.contains(el)) return null;
    if (el.closest('svg')) el = el.closest('svg');
    // Between blocks inside a container: use the child nearest to the mouse.
    while (el !== region && el.children.length && !hasOwnText(el) && !el.closest('[data-ve-keep]') && el.children.length > 0) {
      var best = null, bestD = Infinity;
      Array.prototype.forEach.call(el.children, function (c) {
        if (c.tagName === 'SCRIPT' || c === emptyBox || !c.getClientRects().length) return;
        var r = c.getBoundingClientRect();
        var dy = y < r.top ? r.top - y : (y > r.bottom ? y - r.bottom : 0);
        if (dy < bestD) { bestD = dy; best = c; }
      });
      if (!best || best === el) break;
      // Stop at a child that is a single line/text block.
      el = best;
      if (hasOwnText(el) || SKIP_UP.test(el.tagName)) break;
    }
    if (el === region) return null;
    // Climb out of inline bits, list items and table cells to a real block.
    while (el.parentElement && el.parentElement !== region && (SKIP_UP.test(el.tagName) || isInline(el))) el = el.parentElement;
    if (el.tagName === 'LI') el = el.parentElement;
    var keep = el.closest('[data-ve-keep]');
    if (keep && keep !== region) el = keep;
    // New text must take a whole line: step out of rows where boxes really sit side by side
    // (cards, columns). Grids/flex boxes that just stack things one under another are fine.
    for (var a = el; a && a !== region; a = a.parentElement) {
      var par = a.parentElement;
      if (par && par !== region && sideBySide(a)) el = par;
    }
    return el;
  }
  function onMove(e) {
    var t = targetAt(e.clientX, e.clientY);
    if (!t) { guide.style.display = 'none'; placing.ref = null; return; }
    var r = t.getBoundingClientRect(), before = e.clientY < r.top + r.height / 2;
    var pr = (t.parentElement === region ? t : t.parentElement).getBoundingClientRect();
    placing.ref = t; placing.before = before;
    guide.style.display = 'block';
    guide.style.left = (window.scrollX + pr.left) + 'px';
    guide.style.width = pr.width + 'px';
    guide.style.top = (window.scrollY + (before ? r.top - 4 : r.bottom + 2)) + 'px';
  }
  function stopPlacing() {
    document.removeEventListener('mousemove', onMove, true);
    document.removeEventListener('click', onPlaceClick, true);
    document.removeEventListener('keydown', onPlaceKey, true);
    document.body.classList.remove('ve-placing');
    guide.style.display = 'none';
    placing = null;
  }
  function onPlaceClick(e) {
    if (e.target.closest('.ve-bar')) { stopPlacing(); return; }
    e.preventDefault(); e.stopPropagation();
    var p = placing;
    stopPlacing();
    if (p && p.ref) { if (p.done) p.done(p.ref, p.before); else placeNew(makeNew(p.tag), p.ref, p.before); }
  }
  function onPlaceKey(e) { if (e.key === 'Escape') { stopPlacing(); status(''); } }
  function addText(tag, done) {
    if (placing) stopPlacing();
    if (!region.querySelector('[data-ve-edit]')) { if (done) done(null, false); else placeNew(makeNew(tag), null, false); return; }
    placing = { tag: tag, ref: null, before: false, done: done || null };
    box.style.display = 'none'; if (current) { current.classList.remove('ve-item-hover'); current = null; }
    document.body.classList.add('ve-placing');
    status('Move the mouse to where you want it and click. Press Esc to cancel.');
    setTimeout(function () {
      document.addEventListener('mousemove', onMove, true);
      document.addEventListener('click', onPlaceClick, true);
      document.addEventListener('keydown', onPlaceKey, true);
    }, 0);
  }
  // When everything has been removed, show a big "add text" box in its place (never saved).
  var emptyBox = null;
  function checkEmpty() {
    var has = region.querySelector('[data-ve-edit]');
    if (has && emptyBox) { emptyBox.remove(); emptyBox = null; }
    if (!has && !emptyBox) {
      emptyBox = document.createElement('button');
      emptyBox.type = 'button'; emptyBox.className = 've-empty';
      emptyBox.innerHTML = '<strong>+ Click here to add text</strong><span>Everything on this part of the page has been removed. Add a heading or text here.</span>';
      emptyBox.addEventListener('click', function () { lastBlock = null; placeNew(makeNew('p'), null, false); });
      var firstScript = Array.prototype.find.call(region.children, function (c) { return c.tagName === 'SCRIPT'; });
      region.insertBefore(emptyBox, firstScript || null);
    }
  }

  /* ---------- links & PDFs ---------- */
  function isExternal(u) { return /^https?:\/\//i.test(u) && u.indexOf(location.host) === -1; }
  function isPdfUrl(u) { return /^\/pdfs\/\d+$/.test(u) || /\.pdf(\?|#|$)/i.test(u); }
  function linkAttrs(a, url) {
    a.setAttribute('href', url);
    if (isExternal(url) || isPdfUrl(url)) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener'); }
    else { a.removeAttribute('target'); a.removeAttribute('rel'); }
  }
  // A small panel over the page; resolves with the form's values (or nothing when cancelled).
  function panel(title, bodyHtml, okLabel, onOpen) {
    return new Promise(function (resolve) {
      var wrap = document.createElement('div');
      wrap.className = 've-modal';
      wrap.innerHTML = '<form class="ve-modal-card" novalidate><h3>' + esc(title) + '</h3>' + bodyHtml +
        '<p class="ve-modal-err" hidden></p><div class="ve-modal-actions">' +
        '<button type="button" class="ve-ghost" data-m="cancel">Cancel</button>' +
        '<button type="submit" class="ve-save">' + esc(okLabel) + '</button></div></form>';
      document.body.appendChild(wrap);
      var form = wrap.querySelector('form'), err = wrap.querySelector('.ve-modal-err');
      function close(v) { wrap.remove(); document.removeEventListener('keydown', key, true); resolve(v); }
      function key(e) { if (e.key === 'Escape') { e.stopPropagation(); close(null); } }
      document.addEventListener('keydown', key, true);
      wrap.addEventListener('mousedown', function (e) { if (e.target === wrap) close(null); });
      wrap.querySelector('[data-m=cancel]').addEventListener('click', function () { close(null); });
      var api = {
        form: form, close: close,
        error: function (t) { err.textContent = t; err.hidden = !t; }
      };
      form.addEventListener('submit', function (e) { e.preventDefault(); if (api.submit) api.submit(); });
      if (onOpen) onOpen(api);
      var first = form.querySelector('input:not([type=file]),select'); if (first) first.focus();
    });
  }
  function pageOptions() {
    var o = '<option value="">— choose a page of this website —</option><optgroup label="Pages">';
    (C.pages || []).forEach(function (pg) { o += '<option value="' + esc(pg.url) + '">' + esc(pg.title) + '</option>'; });
    o += '</optgroup>';
    if ((C.pdfs || []).length) {
      o += '<optgroup label="PDFs">';
      C.pdfs.forEach(function (d) { o += '<option value="' + esc(d.url) + '">📄 ' + esc(d.title) + '</option>'; });
      o += '</optgroup>';
    }
    return o;
  }
  function linkForm(current, extra) {
    return (extra || '') +
      '<label class="ve-f"><span>Link to a page of this website or a PDF</span><select name="pick">' + pageOptions() + '</select></label>' +
      '<label class="ve-f"><span>…or type / paste a web address</span><input name="url" type="text" placeholder="https://… or /pages/…" value="' + esc(current || '') + '"></label>';
  }
  function wireLinkForm(api) {
    var pick = api.form.pick, url = api.form.url;
    pick.addEventListener('change', function () { if (pick.value) url.value = pick.value; });
    var cur = url.value; if (cur) Array.prototype.forEach.call(pick.options, function (o) { if (o.value === cur) pick.value = cur; });
  }
  function readUrl(api) {
    var u = (api.form.url.value || '').trim();
    if (!u) { api.error('Choose a page or type a web address.'); return null; }
    if (/^\s*(javascript|vbscript|data):/i.test(u)) { api.error('That address is not allowed.'); return null; }
    if (/^www\./i.test(u)) u = 'https://' + u;
    return u;
  }

  function addLink() {
    var sel = window.getSelection();
    var range = sel && sel.rangeCount ? sel.getRangeAt(0) : null;
    var host = range ? (range.commonAncestorContainer.nodeType === 1 ? range.commonAncestorContainer : range.commonAncestorContainer.parentElement) : null;
    var editEl = host && region.contains(host) ? host.closest('[data-ve-edit]') : null;
    if (range && !range.collapsed && editEl) {
      // Words are selected: turn them into a link.
      var saved = range.cloneRange();
      panel('Turn the selected words into a link', linkForm(''), 'Add link', function (api) {
        wireLinkForm(api);
        api.submit = function () {
          var u = readUrl(api); if (!u) return;
          api.close(true);
          editEl.focus();
          var s2 = window.getSelection(); s2.removeAllRanges(); s2.addRange(saved);
          var tmp = 've-new-link-' + Date.now();
          document.execCommand('createLink', false, tmp);
          region.querySelectorAll('a[href="' + tmp + '"]').forEach(function (a) { linkAttrs(a, u); });
          setDirty(true); status('Link added');
        };
      });
      return;
    }
    // Nothing selected: ask for the words and the address, then let the admin click where it goes.
    panel('Add a new link', '<label class="ve-f"><span>Text people will click</span><input name="text" type="text" placeholder="e.g. Download the admit card"></label>' + linkForm(''), 'Next: choose where', function (api) {
      wireLinkForm(api);
      api.submit = function () {
        var t = (api.form.text.value || '').trim();
        if (!t) { api.error('Type the text people will click.'); return; }
        var u = readUrl(api); if (!u) return;
        api.close(true);
        addText('p', function (ref, before) {
          var p = makeNew('p'); p.textContent = '';
          var a = document.createElement('a'); a.textContent = t; linkAttrs(a, u); p.appendChild(a);
          placeNew(p, ref, before); status('Link added');
        });
      };
    });
  }

  function changeLink(a) {
    panel('Change link', '<p class="ve-modal-note">Link text: <b>' + esc(a.textContent.trim().slice(0, 80)) + '</b> (click the words on the page to change them)</p>' +
      linkForm(a.getAttribute('href') || ''), 'Save link', function (api) {
      wireLinkForm(api);
      var rm = document.createElement('button');
      rm.type = 'button'; rm.className = 've-ghost ve-danger'; rm.textContent = 'Remove link (keep the words)';
      api.form.querySelector('.ve-modal-actions').prepend(rm);
      rm.addEventListener('click', function () {
        while (a.firstChild) a.parentNode.insertBefore(a.firstChild, a);
        a.remove(); api.close(true); setDirty(true); updateLinkBtn(); status('Link removed');
      });
      api.submit = function () {
        var u = readUrl(api); if (!u) return;
        linkAttrs(a, u); api.close(true); setDirty(true); status('Link changed');
      };
    });
  }

  function addPdf() {
    addText('p', function (ref, before) {
      var list = '<option value="">— choose a PDF already uploaded —</option>' + (C.pdfs || []).map(function (d) {
        return '<option value="' + d.id + '">' + esc(d.title) + '</option>';
      }).join('');
      panel('Add a PDF here',
        '<label class="ve-f"><span>A PDF already on the website</span><select name="pdf">' + list + '</select></label>' +
        '<div class="ve-or">or upload a new PDF</div>' +
        '<label class="ve-f"><span>PDF file (max 25 MB)</span><input name="file" type="file" accept="application/pdf,.pdf"></label>' +
        '<label class="ve-f"><span>Name shown on the page</span><input name="title" type="text" placeholder="e.g. TA Officer Exam Notification 2027"></label>',
        'Add PDF', function (api) {
          var f = api.form;
          f.file.addEventListener('change', function () {
            if (f.file.files[0] && !f.title.value) f.title.value = f.file.files[0].name.replace(/\.pdf$/i, '').replace(/[_-]+/g, ' ');
            if (f.file.files[0]) f.pdf.value = '';
          });
          function insert(d) {
            var p = makeNew('p'); p.textContent = ''; p.className = 've-pdf';
            var a = document.createElement('a'); a.textContent = '📄 ' + d.title + ' (PDF)'; linkAttrs(a, d.url); p.appendChild(a);
            placeNew(p, ref, before); status('PDF added — press Save changes');
          }
          api.submit = function () {
            api.error('');
            if (f.file.files[0]) {
              var title = (f.title.value || '').trim();
              if (!title) { api.error('Type the name shown on the page.'); return; }
              var btn = f.querySelector('[type=submit]'); btn.disabled = true; btn.textContent = 'Uploading…';
              var fd = new FormData(); fd.append('file', f.file.files[0]); fd.append('title', title);
              fetch(C.pdfUploadUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': C.csrf, 'Accept': 'application/json' } })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (res) {
                  if (!res.ok) { throw new Error(res.j && res.j.errors ? Object.values(res.j.errors)[0][0] : (res.j.message || 'Upload failed')); }
                  (C.pdfs = C.pdfs || []).unshift(res.j);
                  api.close(true); insert(res.j);
                })
                .catch(function (e) { btn.disabled = false; btn.textContent = 'Add PDF'; api.error(e.message || 'Upload failed. Please try again.'); });
              return;
            }
            var id = f.pdf.value;
            var d = (C.pdfs || []).filter(function (x) { return String(x.id) === id; })[0];
            if (!d) { api.error('Choose a PDF, or upload a new one.'); return; }
            api.close(true); insert(d);
          };
        });
    });
  }

  function updateLinkBtn() {
    var sel = window.getSelection();
    var node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
    lastLink = node && region.contains(node) ? node.closest('a') : null;
    linkBtn.disabled = !lastLink;
  }
  document.addEventListener('selectionchange', updateLinkBtn);

  /* ---------- box controls ---------- */
  function isItem(el) {
    if (!el || el === region || !region.contains(el) || inKeep(el)) return false;
    if (el.classList.contains('ve-empty')) return false;
    var t = el.tagName;
    // On text pages every paragraph, heading, list or image block can be copied/moved/removed.
    if (C.mode === 'body' && el.parentElement === region) return true;
    // Whole sections marked by the template (e.g. "What you get" on the book page) can be removed too.
    if (el.hasAttribute('data-ve-box')) return true;
    // Text added earlier with "+ Add text" (saved before it was marked as a box).
    if (el.parentElement && el.parentElement.classList.contains('ve-added')) return true;
    if (t === 'ARTICLE' || t === 'LI' || t === 'TR' || (t === 'DIV' && el.parentElement && el.parentElement.tagName === 'DL')) return true;
    if (t === 'DIV' && el.className) {
      var same = 0, sibs = el.parentElement ? el.parentElement.children : [];
      for (var i = 0; i < sibs.length; i++) if (sibs[i].tagName === 'DIV' && sibs[i].className === el.className) same++;
      return same >= 2;
    }
    return false;
  }
  var box = document.createElement('div');
  box.className = 've-box';
  box.innerHTML = '<button type="button" data-b="drag" class="ve-drag" title="Hold and drag to move">✥ Drag</button>' +
                  '<button type="button" data-b="up" title="Move up">↑</button><button type="button" data-b="down" title="Move down">↓</button>' +
                  '<button type="button" data-b="copy">+ Copy</button><button type="button" data-b="del" class="ve-del">✕ Remove</button>';
  document.body.appendChild(box);
  var current = null;

  region.addEventListener('mouseover', function (e) {
    if (placing || dragging) return;
    var el = e.target;
    while (el && el !== region && !isItem(el)) el = el.parentElement;
    if (!el || el === region) return;
    // Moving from a box up to its buttons crosses the box around it: keep the box you were on.
    if (current && el !== current && el.contains(current) && document.contains(current)) {
      var r = current.getBoundingClientRect();
      if (e.clientX >= r.left - 12 && e.clientX <= r.right + 12 && e.clientY >= r.top - 44 && e.clientY <= r.bottom + 12) return;
    }
    show(el);
  });
  function show(el) {
    if (current) current.classList.remove('ve-item-hover');
    current = el;
    el.classList.add('ve-item-hover');
    var r = el.getBoundingClientRect();
    box.style.display = 'flex';
    box.style.top = (window.scrollY + r.top - 30) + 'px';
    box.style.left = (window.scrollX + Math.max(4, r.right - box.offsetWidth)) + 'px';
  }
  box.addEventListener('mousedown', function (e) {
    e.preventDefault();
    var b = e.target.closest('[data-b="drag"]');
    if (b && current) startDrag(current, e);
  });

  /* ---------- drag a box with the mouse ---------- */
  var dragging = null;
  function startDrag(el, e) {
    dragging = { el: el, ref: null, before: false };
    el.classList.add('ve-dragging');
    box.style.display = 'none';
    document.body.classList.add('ve-placing');
    status('Drag to the new place and let go. Press Esc to cancel.');
    document.addEventListener('mousemove', onDrag, true);
    document.addEventListener('mouseup', endDrag, true);
    document.addEventListener('keydown', dragKey, true);
    onDrag(e);
  }
  function rowDir(parent) {
    var d = getComputedStyle(parent);
    if (/grid/.test(d.display)) return d.gridTemplateColumns.split(' ').length > 1 ? 'x' : 'y';
    if (/flex/.test(d.display)) return /column/.test(d.flexDirection) ? 'y' : 'x';
    return 'y';
  }
  function onDrag(e) {
    if (!dragging) return;
    var el = dragging.el, parent = el.parentElement, ref = null, before = false, horiz = false;
    var x = e.clientX, y = e.clientY;
    var pr = parent.getBoundingClientRect();
    var insideParent = parent !== region && x >= pr.left - 8 && x <= pr.right + 8 && y >= pr.top - 8 && y <= pr.bottom + 8;
    if (insideParent) {
      // Still inside its own row/list: only reorder among its neighbours, never jump out of the row.
      horiz = rowDir(parent) === 'x';
      var er = el.getBoundingClientRect();
      if (x >= er.left && x <= er.right && y >= er.top && y <= er.bottom) {
        dragging.ref = null; guide.style.display = 'none';
        status('Move onto the neighbouring box to swap places. Press Esc to cancel.');
        return;
      }
      var best = null, bestD = Infinity;
      Array.prototype.forEach.call(parent.children, function (c) {
        if (c === el || c.tagName === 'SCRIPT' || c === emptyBox || !c.getClientRects().length) return;
        var r = c.getBoundingClientRect();
        var dx = x < r.left ? r.left - x : (x > r.right ? x - r.right : 0);
        var dy = y < r.top ? r.top - y : (y > r.bottom ? y - r.bottom : 0);
        var d = horiz ? dy * 4 + dx : dx + dy * 1; // in a row, stay on the same line first
        if (d < bestD) { bestD = d; best = c; }
      });
      ref = best;
    } else {
      ref = targetAt(x, y);
      if (ref && (ref === el || el.contains(ref) || ref.contains(el))) ref = null;
    }
    dragging.ref = ref;
    if (!ref) { guide.style.display = 'none'; return; }
    status('Let go to drop it at the green line. Press Esc to cancel.');
    var r = ref.getBoundingClientRect();
    before = horiz ? x < r.left + r.width / 2 : y < r.top + r.height / 2;
    dragging.before = before;
    guide.style.display = 'block';
    guide.querySelector('span').textContent = 'Drop here';
    if (horiz) {
      guide.style.width = '3px'; guide.style.height = r.height + 'px';
      guide.style.left = (window.scrollX + (before ? r.left - 6 : r.right + 3)) + 'px';
      guide.style.top = (window.scrollY + r.top) + 'px';
    } else {
      var gr = (ref.parentElement === region ? ref : ref.parentElement).getBoundingClientRect();
      guide.style.height = '3px'; guide.style.width = gr.width + 'px';
      guide.style.left = (window.scrollX + gr.left) + 'px';
      guide.style.top = (window.scrollY + (before ? r.top - 4 : r.bottom + 2)) + 'px';
    }
  }
  function finishDrag() {
    document.removeEventListener('mousemove', onDrag, true);
    document.removeEventListener('mouseup', endDrag, true);
    document.removeEventListener('keydown', dragKey, true);
    document.body.classList.remove('ve-placing');
    guide.style.display = 'none'; guide.style.height = '3px';
    guide.querySelector('span').textContent = 'Click to add here';
    if (dragging) dragging.el.classList.remove('ve-dragging');
    var d = dragging; dragging = null;
    return d;
  }
  function endDrag(e) {
    e.preventDefault();
    var d = finishDrag();
    status('');
    if (!d) return;
    if (!d.ref) { if (document.contains(d.el)) show(d.el); return; }
    var el = d.el, oldWrap = el.parentElement;
    var node = el;
    // Added text dropped between full-width bands: give it the page width again.
    if (d.ref.parentNode === region && C.mode !== 'body' && /^(P|H2|H3)$/.test(el.tagName)) {
      node = document.createElement('section'); node.className = 'frame ve-added'; node.appendChild(el);
    }
    d.ref.parentNode.insertBefore(node, d.before ? d.ref : d.ref.nextSibling);
    if (oldWrap && oldWrap.classList.contains('ve-added') && !oldWrap.children.length) oldWrap.remove();
    show(el); setDirty(true);
  }
  function dragKey(e) { if (e.key === 'Escape') { var d = finishDrag(); status(''); if (d && document.contains(d.el)) show(d.el); } }
  box.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b || !current) return;
    var el = current;
    if (b.dataset.b === 'copy') {
      var c = el.cloneNode(true);
      c.classList.remove('ve-item-hover');
      el.parentNode.insertBefore(c, el.nextSibling);
      show(c);
    } else if (b.dataset.b === 'del') {
      if (!window.confirm('Remove this box?')) return;
      var wrap = el.parentElement;
      el.parentNode.removeChild(el);
      if (wrap && wrap.classList.contains('ve-added') && !wrap.children.length) wrap.remove();
      box.style.display = 'none'; current = null;
      if (lastBlock && !document.contains(lastBlock)) lastBlock = null;
      checkEmpty();
    } else if (b.dataset.b === 'up' && el.previousElementSibling) {
      el.parentNode.insertBefore(el, el.previousElementSibling); show(el);
    } else if (b.dataset.b === 'down' && el.nextElementSibling) {
      el.parentNode.insertBefore(el.nextElementSibling, el); show(el);
    }
    setDirty(true);
  });

  /* ---------- save / reset ---------- */
  function cleanHtml() {
    var copy = region.cloneNode(true);
    copy.querySelectorAll('script, .ve-empty').forEach(function (s) { s.remove(); });
    copy.querySelectorAll('[data-ve-edit]').forEach(function (el) {
      el.removeAttribute('data-ve-edit'); el.removeAttribute('contenteditable'); el.removeAttribute('spellcheck');
    });
    copy.querySelectorAll('.is-revealed').forEach(function (el) { el.classList.remove('is-revealed'); });
    copy.querySelectorAll('.ve-item-hover').forEach(function (el) { el.classList.remove('ve-item-hover'); if (!el.className) el.removeAttribute('class'); });
    return copy.innerHTML;
  }
  function post(url, body) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf },
      body: JSON.stringify(body || {})
    }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
  }
  function save() {
    status('Saving…');
    post(C.saveUrl, { html: cleanHtml() }).then(function () {
      setDirty(false); status('Saved ✓ — live on the website');
    }).catch(function (e) { status('Could not save (' + e.message + '). Please try again.', true); });
  }
  function reset() {
    if (!window.confirm('Throw away all on-page edits and go back to the original page?')) return;
    post(C.resetUrl).then(function () { dirty = false; location.reload(); })
      .catch(function (e) { status('Could not restore (' + e.message + ').', true); });
  }
  /* ---------- undo / redo: every change (typing, moves, removals, sizes, links…) ---------- */
  var undoStack = [], redoStack = [], lastState = null, lastTypingAt = 0, lastWasTyping = false;
  function snapshot() {
    var c = region.cloneNode(true);
    c.querySelectorAll('.ve-empty').forEach(function (x) { x.remove(); });
    c.querySelectorAll('.ve-item-hover, .ve-dragging').forEach(function (x) { x.classList.remove('ve-item-hover', 've-dragging'); });
    return c.innerHTML;
  }
  function restore(html) {
    region.innerHTML = html;
    box.style.display = 'none'; current = null; lastBlock = null; lastLink = null; emptyBox = null;
    if (typeof updateLinkBtn === 'function') updateLinkBtn();
    checkEmpty();
    lastState = snapshot(); lastWasTyping = false;
    dirty = true; updateUndoButtons();
  }
  function undo() {
    if (!undoStack.length) { status('Nothing more to undo'); return; }
    redoStack.push(snapshot());
    restore(undoStack.pop());
    status('Undone — press Save changes to keep it');
  }
  function redo() {
    if (!redoStack.length) { status('Nothing to redo'); return; }
    undoStack.push(snapshot());
    restore(redoStack.pop());
    status('Redone — press Save changes to keep it');
  }
  function updateUndoButtons() {
    var u = bar.querySelector('[data-act="undo"]'), r = bar.querySelector('[data-act="redo"]');
    if (u) u.disabled = !undoStack.length;
    if (r) r.disabled = !redoStack.length;
  }
  function setDirty(v, typing) {
    dirty = v;
    if (!v) return;
    status('Unsaved changes');
    if (lastState === null) return;
    var cur = snapshot();
    if (cur === lastState) return;
    var now = Date.now();
    // Typing is grouped: one undo takes back a burst of typing, not a single letter.
    if (!(typing && lastWasTyping && now - lastTypingAt < 1500)) {
      undoStack.push(lastState);
      if (undoStack.length > 200) undoStack.shift();
    }
    lastState = cur; redoStack = [];
    lastWasTyping = !!typing; lastTypingAt = now;
    updateUndoButtons();
  }
  setTimeout(function () { lastState = snapshot(); updateUndoButtons(); }, 0);
  function status(t, err) { statusEl.textContent = t; statusEl.classList.toggle('ve-err', !!err); }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); }
    if (e.target.closest && e.target.closest('.ve-modal')) return; // typing in a panel: the browser's own undo
    if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'z') { e.preventDefault(); if (e.shiftKey) redo(); else undo(); }
    if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'y') { e.preventDefault(); redo(); }
  });

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
  function attr(s) { return esc(s || '#'); }
})();
