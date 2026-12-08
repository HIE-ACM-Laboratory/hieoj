/*!
 * HnieOJ 可视化实验室 —— 播放器与渲染
 *
 * 只做三件事：把帧序列画出来、按帧前进/后退、把伪代码当前行高亮。
 * 动画本身由 algos.js 的 *Frames() 生成，这里不包含任何算法逻辑。
 */
(function () {
  'use strict';

  var A = window.VizAlgos;

  var el = {
    modList: document.getElementById('modList'),
    paramBox: document.getElementById('paramBox'),
    metaBox: document.getElementById('metaBox'),
    canvas: document.getElementById('canvas'),
    auxBox: document.getElementById('auxBox'),
    codeList: document.getElementById('codeList'),
    noteBox: document.getElementById('noteBox'),
    countBox: document.getElementById('countBox'),
    progressBar: document.getElementById('progressBar'),
    btnPlay: document.getElementById('btnPlay'),
    btnPrev: document.getElementById('btnPrev'),
    btnNext: document.getElementById('btnNext'),
    btnReset: document.getElementById('btnReset'),
    speed: document.getElementById('speed')
  };

  var state = {
    module: 'sorting',
    algo: 'bubble',
    sortData: '8,3,5,1,9,2,7,4',
    bstData: '50,30,70,20,40,60,80',
    target: '40',
    extra: {},
    result: null,
    frames: [],
    idx: 0,
    playing: false,
    timer: null,
    speed: 3
  };

  var bars = [];
  var bstDom = null;
  var graphDom = null;

  var DELAYS = [0, 900, 600, 380, 220, 120];

  /* ---------- 工具 ---------- */

  function clear(node) {
    while (node.firstChild) node.removeChild(node.firstChild);
  }

  function svgEl(name, attrs) {
    var node = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
    return node;
  }

  function escapeHtml(text) {
    return String(text).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function modMeta(key) {
    for (var i = 0; i < A.MODULES.length; i++) {
      if (A.MODULES[i].key === key) return A.MODULES[i];
    }
    return A.MODULES[0];
  }

  /** 给带参数的模块补默认值（切换模块时调用）。 */
  function ensureParams(key) {
    var mod = modMeta(key);
    if (!mod.params || !mod.params.length) return;
    if (!state.extra[key]) state.extra[key] = {};
    mod.params.forEach(function (field) {
      if (state.extra[key][field.key] === undefined) state.extra[key][field.key] = field.value;
    });
  }

  /* ---------- 左栏 ---------- */

  function renderModules() {
    clear(el.modList);
    A.MODULES.forEach(function (m) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'viz-mod';
      btn.setAttribute('aria-pressed', String(m.key === state.module));
      btn.innerHTML = '<b>' + escapeHtml(m.name) + '</b><span>' + escapeHtml(m.desc) + '</span>';
      btn.addEventListener('click', function () {
        if (state.module === m.key) return;
        state.module = m.key;
        state.algo = m.algos[0].key;
        ensureParams(m.key);
        renderModules();
        renderParamBox();
        rebuild();
      });
      el.modList.appendChild(btn);
    });
  }

  function renderParamBox() {
    clear(el.paramBox);
    var mod = modMeta(state.module);

    if (mod.algos.length > 1) {
      var chips = document.createElement('div');
      chips.className = 'viz-chips';
      mod.algos.forEach(function (algo) {
        var chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'viz-chip';
        chip.textContent = algo.name;
        chip.setAttribute('aria-pressed', String(algo.key === state.algo));
        chip.addEventListener('click', function () {
          if (state.algo === algo.key) return;
          state.algo = algo.key;
          renderParamBox();
          rebuild();
        });
        chips.appendChild(chip);
      });
      el.paramBox.appendChild(chips);
    }

    if (state.module === 'sorting') {
      addDataField('数据（1–99，最多 14 个）', state.sortData, function (value) {
        state.sortData = value;
        rebuild();
      }, true);
    } else if (state.module === 'bst') {
      addDataField('插入序列（整数，最多 12 个）', state.bstData, function (value) {
        state.bstData = value;
        rebuild();
      }, true);
      var wrap = document.createElement('div');
      wrap.style.marginTop = '10px';
      wrap.innerHTML = '<label>查找值（留空则自动选择）</label>';
      var input = document.createElement('input');
      input.className = 'viz-input';
      input.type = 'text';
      input.inputMode = 'numeric';
      input.value = state.target;
      input.addEventListener('change', function () {
        state.target = input.value;
        rebuild();
      });
      wrap.appendChild(input);
      el.paramBox.appendChild(wrap);
    } else if (mod.params && mod.params.length) {
      ensureParams(state.module);
      mod.params.forEach(function (field) { addParamField(field); });
    } else if (state.module === 'graph') {
      var tip = document.createElement('p');
      tip.className = 'viz-meta';
      tip.style.marginTop = '10px';
      tip.style.paddingTop = '0';
      tip.style.borderTop = '0';
      tip.textContent = '示例无向图共 7 个顶点、8 条边，起点固定为 A。';
      el.paramBox.appendChild(tip);
    }
  }

  function addDataField(labelText, value, onChange, withRandom) {
    var wrap = document.createElement('div');
    wrap.style.marginTop = '10px';
    var label = document.createElement('label');
    label.textContent = labelText;
    var input = document.createElement('input');
    input.className = 'viz-input';
    input.type = 'text';
    input.value = value;
    input.addEventListener('change', function () { onChange(input.value); });

    wrap.appendChild(label);
    wrap.appendChild(input);

    if (withRandom) {
      var row = document.createElement('div');
      row.className = 'viz-row';
      var rand = document.createElement('button');
      rand.type = 'button';
      rand.className = 'viz-mini';
      rand.textContent = '随机一组';
      rand.addEventListener('click', function () {
        var count = state.module === 'bst' ? 7 : 8;
        var nums = A.randomNumbers(count).slice(0, count);
        input.value = nums.join(',');
        onChange(input.value);
      });
      var reset = document.createElement('button');
      reset.type = 'button';
      reset.className = 'viz-mini';
      reset.textContent = '恢复示例';
      reset.addEventListener('click', function () {
        input.value = state.module === 'bst' ? '50,30,70,20,40,60,80' : '8,3,5,1,9,2,7,4';
        onChange(input.value);
      });
      row.appendChild(rand);
      row.appendChild(reset);
      wrap.appendChild(row);
    }
    el.paramBox.appendChild(wrap);
  }

  function addParamField(field) {
    var key = state.module;
    var wrap = document.createElement('div');
    wrap.style.marginTop = '10px';
    var label = document.createElement('label');
    label.textContent = field.label;
    var input = document.createElement('input');
    input.className = 'viz-input';
    input.type = 'text';
    input.value = state.extra[key][field.key];
    input.addEventListener('change', function () {
      state.extra[key][field.key] = input.value;
      rebuild();
    });
    wrap.appendChild(label);
    wrap.appendChild(input);
    el.paramBox.appendChild(wrap);
  }

  function renderMeta() {
    var r = state.result;
    if (!r) { el.metaBox.innerHTML = ''; return; }
    el.metaBox.innerHTML =
      '<div class="viz-meta-row"><b>' + escapeHtml(r.name) + '</b></div>' +
      '<div class="viz-meta-row">' + escapeHtml(r.idea) + '</div>' +
      '<div class="viz-meta-row"><b>复杂度</b><br>' + escapeHtml(r.complexity) + '</div>';
  }

  /* ---------- 构建帧序列 ---------- */

  function rebuild() {
    pause();
    var result;
    if (state.module === 'sorting') {
      var data = A.parseNumbers(state.sortData, { max: 14 });
      if (!data.length) { data = [8, 3, 5, 1, 9, 2, 7, 4]; state.sortData = data.join(','); }
      if (state.sortData.trim() !== data.join(',')) state.sortData = data.join(',');
      result = A.sortFrames(state.algo, data);
    } else if (state.module === 'bst') {
      var keys = A.parseNumbers(state.bstData, { max: 12, unique: true, min: -99 });
      if (!keys.length) { keys = [50, 30, 70, 20, 40, 60, 80]; state.bstData = keys.join(','); }
      if (state.bstData.trim() !== keys.join(',')) state.bstData = keys.join(',');
      var target = state.target === '' ? null : parseInt(state.target, 10);
      if (target !== null && !isFinite(target)) target = null;
      result = A.bstFrames(keys, target);
    } else {
      result = (A.buildExtra && A.buildExtra(state.module, state.algo, state.extra[state.module] || {})) || A.graphFrames(state.algo);
    }

    state.result = result;
    state.frames = result.frames;
    state.idx = 0;

    renderMeta();
    renderCode(result.lines);
    resetStage();
    render();
  }

  function resetStage() {
    bars = [];
    bstDom = null;
    graphDom = null;
    treeDom = null;
    planeDom = null;
    el.canvas.classList.remove('is-cells');
    clear(el.canvas);
    clear(el.auxBox);
  }

  function renderCode(lines) {
    clear(el.codeList);
    lines.forEach(function (line) {
      var li = document.createElement('li');
      li.textContent = line;
      el.codeList.appendChild(li);
    });
  }

  /* ---------- 渲染入口 ---------- */

  function render() {
    var frame = state.frames[state.idx];
    if (!frame) return;

    if (state.result.kind === 'sorting') renderSorting(frame);
    else if (state.result.kind === 'bst') renderBST(frame);
    else if (state.result.kind === 'cells') renderCells(frame);
    else if (state.result.kind === 'tree') renderTree(frame);
    else if (state.result.kind === 'plane') renderPlane(frame);
    else renderGraph(frame);

    highlightLine(frame.line);
    el.noteBox.textContent = frame.note || '';
    updateControls();
  }

  function highlightLine(line) {
    var items = el.codeList.children;
    for (var i = 0; i < items.length; i++) {
      items[i].classList.toggle('is-active', i === line);
    }
  }

  /* ---------- 排序 ---------- */

  function renderSorting(frame) {
    var arr = frame.arr;
    if (bars.length !== arr.length) {
      clear(el.canvas);
      var wrap = document.createElement('div');
      wrap.className = 'viz-bars';
      bars = arr.map(function () {
        var bar = document.createElement('div');
        bar.className = 'viz-bar';
        var label = document.createElement('span');
        bar.appendChild(label);
        wrap.appendChild(bar);
        return bar;
      });
      el.canvas.appendChild(wrap);
    }

    var max = Math.max.apply(null, arr);
    for (var i = 0; i < arr.length; i++) {
      var bar = bars[i];
      bar.style.height = (16 + (arr[i] / max) * 78) + '%';
      bar.firstChild.textContent = arr[i];
      var cls = 'viz-bar';
      if (frame.done[i]) cls += ' is-done';
      if (frame.pivot === i) cls += ' is-pivot';
      if (frame.compare && frame.compare.indexOf(i) !== -1) cls += ' is-compare';
      if (frame.swap && frame.swap.indexOf(i) !== -1) cls += ' is-swap';
      bar.className = cls;
    }

    var doneCount = frame.done.filter(Boolean).length;
    el.auxBox.innerHTML =
      '<span class="viz-aux-label">比较</span><span class="viz-slot">' + frame.compares + '</span>' +
      '<span class="viz-aux-label">交换/移动</span><span class="viz-slot">' + frame.swaps + '</span>' +
      '<span class="viz-aux-label">已就位</span><span class="viz-slot">' + doneCount + ' / ' + arr.length + '</span>';
  }

  /* ---------- 二叉搜索树 ---------- */

  function bstLayout(nodes) {
    var children = {};
    nodes.forEach(function (n, i) {
      if (n.parent >= 0) {
        children[n.parent] = children[n.parent] || {};
        children[n.parent][n.side] = i;
      }
    });
    var order = [];
    (function ino(i) {
      if (i === undefined) return;
      ino((children[i] || {}).L);
      order.push(i);
      ino((children[i] || {}).R);
    })(0);

    var x = {};
    order.forEach(function (i, k) { x[i] = k; });

    var depth = {};
    (function walk(i, d) {
      if (i === undefined) return;
      depth[i] = d;
      walk((children[i] || {}).L, d + 1);
      walk((children[i] || {}).R, d + 1);
    })(0, 0);

    return { children: children, x: x, depth: depth, count: order.length };
  }

  function renderBST(frame) {
    var nodes = frame.nodes;
    var layout = bstLayout(nodes);
    var gapX = 62;
    var gapY = 62;
    var width = Math.max(620, layout.count * gapX + 80);
    var maxDepth = 0;
    Object.keys(layout.depth).forEach(function (k) { maxDepth = Math.max(maxDepth, layout.depth[k]); });
    var height = maxDepth * gapY + 118;

    function cx(i) { return 20 + gapX / 2 + layout.x[i] * gapX; }
    function cy(i) { return 34 + layout.depth[i] * gapY; }

    if (!bstDom) {
      clear(el.canvas);
      bstDom = { svg: svgEl('svg', {}), edgeLayer: null, nodeLayer: null, nodes: {}, edges: {} };
      bstDom.svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
      bstDom.edgeLayer = svgEl('g', {});
      bstDom.nodeLayer = svgEl('g', {});
      bstDom.svg.appendChild(bstDom.edgeLayer);
      bstDom.svg.appendChild(bstDom.nodeLayer);
      el.canvas.appendChild(bstDom.svg);
    }

    bstDom.svg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);

    var path = frame.path || [];
    var pathSet = {};
    path.forEach(function (k) { pathSet[k] = true; });
    var currentKey = path.length ? path[path.length - 1] : null;

    nodes.forEach(function (n, i) {
      var key = n.key;
      var node = bstDom.nodes[key];
      if (!node) {
        node = svgEl('g', { 'class': 'viz-node' });
        node.appendChild(svgEl('circle', { r: 19 }));
        var text = svgEl('text', {});
        text.textContent = String(key);
        node.appendChild(text);
        bstDom.nodeLayer.appendChild(node);
        bstDom.nodes[key] = node;
      }
      node.setAttribute('transform', 'translate(' + cx(i) + ',' + cy(i) + ')');

      var cls = 'viz-node';
      if (pathSet[key]) cls += ' is-path';
      if (frame.inserted === key) cls += ' is-inserted';
      if (frame.found === key) cls += ' is-found';
      if (currentKey === key) cls += ' is-current';
      node.setAttribute('class', cls);
    });

    nodes.forEach(function (n, i) {
      if (n.parent < 0) return;
      var edge = bstDom.edges[n.key];
      if (!edge) {
        edge = svgEl('line', { 'class': 'viz-edge' });
        bstDom.edgeLayer.appendChild(edge);
        bstDom.edges[n.key] = edge;
      }
      edge.setAttribute('x1', cx(n.parent));
      edge.setAttribute('y1', cy(n.parent));
      edge.setAttribute('x2', cx(i));
      edge.setAttribute('y2', cy(i));
      var onPath = pathSet[n.key] && pathSet[nodes[n.parent].key];
      edge.setAttribute('class', 'viz-edge' + (onPath ? ' is-tree' : ''));
    });

    var pathText = path.length ? path.join(' → ') : '—';
    el.auxBox.innerHTML =
      '<span class="viz-aux-label">路径</span><span class="viz-slot">' + escapeHtml(pathText) + '</span>' +
      '<span class="viz-aux-label">结点数</span><span class="viz-slot">' + nodes.length + '</span>';
  }

  /* ---------- 图 ---------- */

  function renderGraph(frame) {
    var g = state.result.graph;

    if (!graphDom) {
      clear(el.canvas);
      graphDom = { svg: svgEl('svg', { viewBox: '0 0 400 340' }), edgeLayer: null, nodeLayer: null, nodeEls: {}, edgeEls: [] };
      graphDom.svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');

      if (state.result.directed) {
        var defs = svgEl('defs', {});
        var marker = svgEl('marker', { id: 'viz-arrow', viewBox: '0 0 10 10', refX: 9, refY: 5, markerWidth: 6, markerHeight: 6, orient: 'auto-start-reverse' });
        marker.appendChild(svgEl('path', { d: 'M 0 0 L 10 5 L 0 10 z', fill: '#9db2d0' }));
        defs.appendChild(marker);
        graphDom.svg.appendChild(defs);
      }

      graphDom.edgeLayer = svgEl('g', {});
      graphDom.nodeLayer = svgEl('g', {});
      graphDom.svg.appendChild(graphDom.edgeLayer);
      graphDom.svg.appendChild(graphDom.nodeLayer);

      g.edges.forEach(function (e) {
        var line = svgEl('line', {
          x1: g.nodes[e[0]].x, y1: g.nodes[e[0]].y, x2: g.nodes[e[1]].x, y2: g.nodes[e[1]].y,
          'class': 'viz-gedge'
        });
        if (state.result.directed) line.setAttribute('marker-end', 'url(#viz-arrow)');
        graphDom.edgeLayer.appendChild(line);

        var wt = svgEl('text', {
          'class': 'viz-gew',
          x: (g.nodes[e[0]].x + g.nodes[e[1]].x) / 2,
          y: (g.nodes[e[0]].y + g.nodes[e[1]].y) / 2 - 3
        });
        wt.textContent = '';
        graphDom.edgeLayer.appendChild(wt);

        graphDom.edgeEls.push({ key: e[0] + '-' + e[1], line: line, weight: wt });
      });

      var weights = state.result.weights || (state.result.graph && state.result.graph.weights) || {};
      graphDom.edgeEls.forEach(function (item) {
        var parts = item.key.split('-');
        var norm = Math.min(+parts[0], +parts[1]) + '-' + Math.max(+parts[0], +parts[1]);
        var w = weights[norm];
        item.weight.textContent = (w === undefined || w === null) ? '' : String(w);
      });

      g.nodes.forEach(function (n) {
        var grp = svgEl('g', { 'class': 'viz-gnode' });
        grp.setAttribute('transform', 'translate(' + n.x + ',' + n.y + ')');
        grp.appendChild(svgEl('circle', { r: 18 }));
        var text = svgEl('text', {});
        text.textContent = n.label;
        grp.appendChild(text);
        var badge = svgEl('text', { 'class': 'viz-gbadge', x: 0, y: 33 });
        badge.textContent = '';
        grp.appendChild(badge);
        graphDom.nodeLayer.appendChild(grp);
        graphDom.nodeEls[n.id] = grp;
      });

      el.canvas.appendChild(graphDom.svg);
    }

    var visited = frame.visited;
    var treeSet = {};
    (frame.treeEdges || []).forEach(function (e) { treeSet[Math.min(e[0], e[1]) + '-' + Math.max(e[0], e[1])] = true; });

    graphDom.edgeEls.forEach(function (item) {
      var parts = item.key.split('-');
      var norm = Math.min(parts[0], parts[1]) + '-' + Math.max(parts[0], parts[1]);
      item.line.setAttribute('class', 'viz-gedge' + (treeSet[norm] ? ' is-tree' : ''));
    });

    var badges = frame.badges || {};
    g.nodes.forEach(function (n) {
      var cls = 'viz-gnode';
      if (visited[n.id]) cls += ' is-visited';
      if (frame.current === n.id) cls += ' is-current';
      if ((frame.frontier || []).indexOf(n.id) !== -1) cls += ' is-frontier';
      var grp = graphDom.nodeEls[n.id];
      grp.setAttribute('class', cls);
      var badge = grp.querySelector('.viz-gbadge');
      if (badge) badge.textContent = badges[n.id] === undefined ? '' : String(badges[n.id]);
    });

    var frontier = (frame.frontier || []).map(function (id) { return g.nodes[id].label; });
    var label = state.result.frontierLabel || frame.frontierLabel || '队列';
    el.auxBox.innerHTML =
      '<span class="viz-aux-label">' + label + '</span>' +
      (frontier.length
        ? frontier.map(function (t) { return '<span class="viz-slot is-current">' + t + '</span>'; }).join('')
        : '<span class="viz-slot">空</span>') +
      '<span class="viz-aux-label">已访问</span><span class="viz-slot">' +
      visited.filter(Boolean).length + ' / ' + g.nodes.length + '</span>';
  }

  /* ---------- 通用格子视图（栈 / 队列 / 链表 / 哈希 / 堆 …） ---------- */

  function renderCells(frame) {
    clear(el.canvas);
    el.canvas.classList.add('is-cells');

    var wrap = document.createElement('div');
    wrap.className = 'viz-cells';

    (frame.rows || []).forEach(function (row) {
      var line = document.createElement('div');
      line.className = 'viz-cells-row';

      var label = document.createElement('span');
      label.className = 'viz-cells-label';
      label.textContent = row.label || '';
      line.appendChild(label);

      var track = document.createElement('div');
      track.className = 'viz-cells-track' + (row.arrows ? ' has-arrows' : '');

      if (!row.items || !row.items.length) {
        var empty = document.createElement('span');
        empty.className = 'viz-cells-empty';
        empty.textContent = '（空）';
        track.appendChild(empty);
      }

      (row.items || []).forEach(function (item, idx) {
        if (row.arrows && idx > 0) {
          var arrow = document.createElement('span');
          arrow.className = 'viz-arrow';
          arrow.textContent = '→';
          track.appendChild(arrow);
        }
        var cell = document.createElement('span');
        cell.className = 'viz-cell' + (item.cls ? ' ' + item.cls : '');
        if (item.mark) {
          var mark = document.createElement('em');
          mark.textContent = item.mark;
          cell.appendChild(mark);
        }
        var text = document.createElement('b');
        text.textContent = item.text;
        cell.appendChild(text);
        track.appendChild(cell);
      });

      line.appendChild(track);
      wrap.appendChild(line);
    });

    el.canvas.appendChild(wrap);
    el.auxBox.innerHTML = '<span class="viz-slot">' + escapeHtml(frame.aux || '') + '</span>';
  }

  /* ---------- 通用树视图（树的遍历 / AVL 旋转） ---------- */

  var treeDom = null;

  function treeLayoutOf(nodes) {
    var byId = {};
    var children = {};
    nodes.forEach(function (n) {
      byId[n.id] = n;
      children[n.id] = {};
    });
    nodes.forEach(function (n) {
      if (n.parent === null || n.parent === undefined) return;
      if (byId[n.parent] === undefined) return;
      children[n.parent][n.id < n.parent ? 'L' : 'R'] = n.id;
    });

    var roots = [];
    nodes.forEach(function (n) {
      if (n.parent === null || n.parent === undefined || byId[n.parent] === undefined) roots.push(n.id);
    });
    if (!roots.length && nodes.length) roots.push(nodes[0].id);

    var order = [];
    roots.forEach(function (rootId) {
      (function ino(id) {
        if (id === null || id === undefined) return;
        ino(children[id].L);
        order.push(id);
        ino(children[id].R);
      })(rootId);
    });

    var x = {};
    order.forEach(function (id, k) { x[id] = k; });

    var depth = {};
    roots.forEach(function (rootId) {
      (function walk(id, d) {
        if (id === null || id === undefined) return;
        depth[id] = d;
        walk(children[id].L, d + 1);
        walk(children[id].R, d + 1);
      })(rootId, 0);
    });

    // 兜底：父指针异常的结点单独摆在一行，避免 NaN 坐标
    nodes.forEach(function (n) {
      if (depth[n.id] === undefined) {
        depth[n.id] = 0;
        x[n.id] = order.length;
        order.push(n.id);
      }
    });

    var maxDepth = 0;
    Object.keys(depth).forEach(function (k) { maxDepth = Math.max(maxDepth, depth[k]); });

    return { children: children, x: x, depth: depth, count: order.length, maxDepth: maxDepth };
  }

  function renderTree(frame) {
    var nodes = frame.nodes || [];
    var layout = treeLayoutOf(nodes);
    var gapX = 64;
    var gapY = 66;
    var width = Math.max(620, layout.count * gapX + 80);
    var height = layout.maxDepth * gapY + 140;

    function cx(id) { return 20 + gapX / 2 + layout.x[id] * gapX; }
    function cy(id) { return 36 + layout.depth[id] * gapY; }

    if (!treeDom) {
      clear(el.canvas);
      treeDom = { svg: svgEl('svg', {}), edgeLayer: svgEl('g', {}), nodeLayer: svgEl('g', {}), nodes: {}, edges: {} };
      treeDom.svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
      treeDom.svg.appendChild(treeDom.edgeLayer);
      treeDom.svg.appendChild(treeDom.nodeLayer);
      el.canvas.appendChild(treeDom.svg);
    }

    treeDom.svg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);

    var doneSet = {};
    (frame.done || []).forEach(function (id) { doneSet[id] = true; });
    var badges = frame.badges || {};

    nodes.forEach(function (n) {
      var node = treeDom.nodes[n.id];
      if (!node) {
        node = svgEl('g', { 'class': 'viz-tnode' });
        node.appendChild(svgEl('circle', { r: 19 }));
        var text = svgEl('text', {});
        text.textContent = n.label;
        node.appendChild(text);
        var badge = svgEl('text', { 'class': 'viz-tbadge', x: 0, y: 30 });
        node.appendChild(badge);
        treeDom.nodeLayer.appendChild(node);
        treeDom.nodes[n.id] = node;
      }
      node.setAttribute('transform', 'translate(' + cx(n.id) + ',' + cy(n.id) + ')');

      var cls = 'viz-tnode';
      if (doneSet[n.id]) cls += ' is-done';
      if (frame.current === n.id) cls += ' is-current';
      node.setAttribute('class', cls);

      var badge = node.querySelector('.viz-tbadge');
      if (badge) badge.textContent = badges[n.id] === undefined ? '' : String(badges[n.id]);
    });

    var usedEdges = {};
    nodes.forEach(function (n) {
      if (n.parent === null || n.parent === undefined) return;
      usedEdges[n.id] = true;
      var edge = treeDom.edges[n.id];
      if (!edge) {
        edge = svgEl('line', { 'class': 'viz-edge' });
        treeDom.edgeLayer.appendChild(edge);
        treeDom.edges[n.id] = edge;
      }
      edge.removeAttribute('display');
      edge.setAttribute('x1', cx(n.parent));
      edge.setAttribute('y1', cy(n.parent));
      edge.setAttribute('x2', cx(n.id));
      edge.setAttribute('y2', cy(n.id));
    });

    // 旋转后原来的父子关系会变，旧边必须隐藏，否则会留下残影
    Object.keys(treeDom.edges).forEach(function (key) {
      if (!usedEdges[key]) treeDom.edges[key].setAttribute('display', 'none');
    });

    el.auxBox.innerHTML = '<span class="viz-slot">' + escapeHtml(frame.aux || ('结点 ' + nodes.length)) + '</span>';
  }

  /* ---------- 平面点集视图（凸包） ---------- */

  var planeDom = null;

  function renderPlane(frame) {
    var W = 220, H = 170, PAD = 14;

    if (!planeDom) {
      clear(el.canvas);
      planeDom = { svg: svgEl('svg', { viewBox: '0 0 ' + W + ' ' + H }), lineLayer: svgEl('g', {}), ptLayer: svgEl('g', {}), pts: {} };
      planeDom.svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
      planeDom.svg.appendChild(planeDom.lineLayer);
      planeDom.svg.appendChild(planeDom.ptLayer);
      el.canvas.appendChild(planeDom.svg);
    }

    function sx(p) { return PAD + p.x; }
    function sy(p) { return H - PAD - p.y; }

    clear(planeDom.lineLayer);
    (frame.lines || []).forEach(function (pair) {
      var a = null, b = null;
      (frame.points || []).forEach(function (q) {
        if (q.label === pair[0]) a = q;
        if (q.label === pair[1]) b = q;
      });
      if (!a || !b) return;
      planeDom.lineLayer.appendChild(svgEl('line', {
        x1: sx(a), y1: sy(a), x2: sx(b), y2: sy(b), 'class': 'viz-hull-line'
      }));
    });

    (frame.points || []).forEach(function (q) {
      var grp = planeDom.pts[q.label];
      if (!grp) {
        grp = svgEl('g', { 'class': 'viz-pt' });
        grp.appendChild(svgEl('circle', { r: 4 }));
        var label = svgEl('text', { x: 7, y: -6 });
        label.textContent = q.label;
        grp.appendChild(label);
        planeDom.ptLayer.appendChild(grp);
        planeDom.pts[q.label] = grp;
      }
      grp.setAttribute('transform', 'translate(' + sx(q) + ',' + sy(q) + ')');
      grp.setAttribute('class', 'viz-pt' + (q.cls ? ' ' + q.cls : ''));
    });

    el.auxBox.innerHTML = '<span class="viz-slot">' + escapeHtml(frame.aux || '') + '</span>';
  }

  /* ---------- 播放控制 ---------- */

  function delay() { return DELAYS[state.speed] || 380; }

  function updateControls() {
    var total = state.frames.length;
    el.countBox.textContent = (state.idx + 1) + ' / ' + total;
    el.btnPrev.disabled = state.idx === 0;
    el.btnNext.disabled = state.idx >= total - 1;
    el.progressBar.style.width = total > 1 ? (state.idx / (total - 1)) * 100 + '%' : '0%';
  }

  function play() {
    if (state.playing) { pause(); return; }
    if (state.frames.length < 2) return;
    if (state.idx >= state.frames.length - 1) state.idx = 0;
    state.playing = true;
    el.btnPlay.textContent = '⏸ 暂停';
    render();
    state.timer = setTimeout(tick, delay());
  }

  function tick() {
    if (!state.playing) return;
    if (state.idx >= state.frames.length - 1) { pause(); return; }
    state.idx++;
    render();
    state.timer = setTimeout(tick, delay());
  }

  function pause() {
    state.playing = false;
    if (state.timer) { clearTimeout(state.timer); state.timer = null; }
    el.btnPlay.textContent = '▶ 播放';
  }

  function step(delta) {
    pause();
    var next = state.idx + delta;
    if (next < 0 || next >= state.frames.length) return;
    state.idx = next;
    render();
  }

  /* ---------- 初始化 ---------- */

  function applyQuery() {
    try {
      var q = new URLSearchParams(window.location.search);
      var module = q.get('module');
      var algo = q.get('algo');
      var data = q.get('data');
      var target = q.get('target');

      if (module && A.MODULES.some(function (m) { return m.key === module; })) {
        state.module = module;
        var mod = modMeta(module);
        state.algo = mod.algos[0].key;
        ensureParams(module);
      }
      if (algo && modMeta(state.module).algos.some(function (a) { return a.key === algo; })) {
        state.algo = algo;
      }
      if (data) {
        if (state.module === 'bst') state.bstData = data;
        else state.sortData = data;
      }
      if (target) state.target = target;

      var back = q.get('back');
      if (back && /^[0-9]{1,12}$/.test(back)) {
        var link = document.querySelector('.viz-back');
        if (link) {
          link.href = '../problem.php?id=' + back;
          link.textContent = '← 返回题目 ' + back;
          link.title = '回到题目页';
        }
      }
    } catch (e) { /* URLSearchParams 不可用时忽略 */ }
  }

  function bindEvents() {
    el.btnPlay.addEventListener('click', play);
    el.btnPrev.addEventListener('click', function () { step(-1); });
    el.btnNext.addEventListener('click', function () { step(1); });
    el.btnReset.addEventListener('click', function () { pause(); state.idx = 0; render(); });

    el.speed.addEventListener('input', function () {
      state.speed = parseInt(el.speed.value, 10) || 3;
      if (state.playing) { if (state.timer) clearTimeout(state.timer); tick(); }
    });

    document.addEventListener('keydown', function (ev) {
      var tag = (ev.target && ev.target.tagName) || '';
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
      if (ev.key === 'ArrowRight') { ev.preventDefault(); step(1); }
      else if (ev.key === 'ArrowLeft') { ev.preventDefault(); step(-1); }
      else if (ev.key === ' ') { ev.preventDefault(); play(); }
      else if (ev.key === 'r' || ev.key === 'R') { pause(); state.idx = 0; render(); }
    });
  }

  applyQuery();
  renderModules();
  renderParamBox();
  bindEvents();
  state.speed = parseInt(el.speed.value, 10) || 3;
  rebuild();
})();
