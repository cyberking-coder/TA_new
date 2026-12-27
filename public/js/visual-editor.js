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

  region.addEventListener('input', function () { setDirty(true); });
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
      '<button type="button" data-act="link" disabled title="Click a link first">Change link</button>' +
      '<button type="button" data-cmd="undo" title="Undo">↶ Undo</button>' +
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
    if (b.dataset.act === 'save') save();
    if (b.dataset.act === 'reset') reset();
    if (b.dataset.act === 'link' && lastLink) {
      var url = window.prompt('Link address (e.g. /pages/ssb-centres or https://…)', lastLink.getAttribute('href') || '');
      if (url !== null) { lastLink.setAttribute('href', url.trim()); setDirty(true); }
    }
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
    // New text must take a whole line: step out of cards, columns and grids to the full row.
    for (var a = el; a && a !== region; a = a.parentElement) {
      var par = a.parentElement;
      if (par && par !== region && /grid|flex/.test(getComputedStyle(par).display)) el = par;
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
    if (p && p.ref) placeNew(makeNew(p.tag), p.ref, p.before);
  }
  function onPlaceKey(e) { if (e.key === 'Escape') { stopPlacing(); status(''); } }
  function addText(tag) {
    if (placing) stopPlacing();
    if (!region.querySelector('[data-ve-edit]')) { placeNew(makeNew(tag), null, false); return; }
    placing = { tag: tag, ref: null, before: false };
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
    if (placing) return;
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
    var el = dragging.el, ref = null, before = false, horiz = false;
    var under = document.elementFromPoint(e.clientX, e.clientY);
    // Over a neighbour in the same row/list: reorder within it (cards, list items…).
    var sib = under;
    while (sib && sib.parentElement !== el.parentElement) sib = sib.parentElement;
    if (sib && sib !== el && region.contains(sib)) {
      ref = sib; horiz = rowDir(el.parentElement) === 'x';
    } else {
      ref = targetAt(e.clientX, e.clientY);
      if (ref && (ref === el || el.contains(ref))) ref = null;
    }
    dragging.ref = ref;
    if (!ref) { guide.style.display = 'none'; return; }
    var r = ref.getBoundingClientRect();
    before = horiz ? e.clientX < r.left + r.width / 2 : e.clientY < r.top + r.height / 2;
    dragging.before = before;
    guide.style.display = 'block';
    guide.querySelector('span').textContent = 'Drop here';
    if (horiz) {
      guide.style.width = '3px'; guide.style.height = r.height + 'px';
      guide.style.left = (window.scrollX + (before ? r.left - 6 : r.right + 3)) + 'px';
      guide.style.top = (window.scrollY + r.top) + 'px';
    } else {
      var pr = (ref.parentElement === region ? ref : ref.parentElement).getBoundingClientRect();
      guide.style.height = '3px'; guide.style.width = pr.width + 'px';
      guide.style.left = (window.scrollX + pr.left) + 'px';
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
    if (!d || !d.ref) return;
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
  function dragKey(e) { if (e.key === 'Escape') { finishDrag(); status(''); } }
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
  function setDirty(v) { dirty = v; if (v) status('Unsaved changes'); }
  function status(t, err) { statusEl.textContent = t; statusEl.classList.toggle('ve-err', !!err); }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); }
  });

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
  function attr(s) { return esc(s || '#'); }
})();
