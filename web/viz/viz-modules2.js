/*!
 * HnieOJ 可视化实验室 —— 三期 / 四期模块
 * 树的遍历、KMP、单调队列、DP 填表、Dijkstra、拓扑排序、AVL 旋转、凸包
 *
 * 新增视图：tree（通用树）、plane（平面点集）；graph 视图增加边权、点标记与有向箭头。
 * 加载顺序：algos.js → viz-modules.js → viz-modules2.js → app.js
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory;
  } else {
    factory(root.VizAlgos);
  }
})(typeof self !== 'undefined' ? self : this, function (A) {
  'use strict';
  if (!A) return;

  function C(text, cls, mark) { return { text: String(text), cls: cls || '', mark: mark || '' }; }
  function R(label, items, arrows) { return { label: label, items: items, arrows: !!arrows }; }
  function F(rows, note, line, aux) { return { kind: 'cells', rows: rows, note: note, line: line, aux: aux || '' }; }
  function clampInt(v, min, max, d) { var n = parseInt(v, 10); if (!isFinite(n)) n = d; if (!isFinite(n)) n = min; return Math.max(min, Math.min(max, n)); }

  /* ---------- 1. 树的遍历 ---------- */

  function buildBst(values) {
    var nodes = [];
    values.forEach(function (v) {
      if (nodes.length === 0) { nodes.push({ id: v, label: String(v), parent: null }); return; }
      var cur = 0;
      for (;;) {
        if (v === nodes[cur].id) return;
        var left = v < nodes[cur].id;
        var child = -1;
        for (var i = 0; i < nodes.length; i++) {
          if (nodes[i].parent === nodes[cur].id && (left ? nodes[i].id < nodes[cur].id : nodes[i].id > nodes[cur].id)) { child = i; break; }
        }
        if (child === -1) { nodes.push({ id: v, label: String(v), parent: nodes[cur].id }); return; }
        cur = child;
      }
    });
    return nodes;
  }

  function treeTraversalFrames(p, algo) {
    p = p || {};
    var values = A.parseNumbers(p.values || '50 30 70 20 40 60 80', { max: 12, unique: true, min: -99 });
    if (values.length < 3) values = [50, 30, 70, 20, 40, 60, 80];
    var nodes = buildBst(values);
    var lines = {
      preorder: ['visit(node)', 'preorder(node.left)', 'preorder(node.right)'],
      inorder: ['inorder(node.left)', 'visit(node)', 'inorder(node.right)'],
      postorder: ['postorder(node.left)', 'postorder(node.right)', 'visit(node)'],
      level: ['queue ← [root]', 'while queue:', '  node ← dequeue(); visit(node)', '  enqueue(node.left), enqueue(node.right)']
    }[algo] || ['visit(node)', 'preorder(node.left)', 'preorder(node.right)'];
    var names = { preorder: '前序遍历', inorder: '中序遍历', postorder: '后序遍历', level: '层序遍历' };
    var frames = [];
    var output = [];
    var done = [];

    function snap(note, line, current) {
      frames.push({
        kind: 'tree',
        nodes: nodes.map(function (n) { return { id: n.id, label: n.label, parent: n.parent }; }),
        current: current === undefined ? null : current,
        done: done.slice(),
        note: note,
        line: line,
        output: output.slice(),
        aux: '输出序列：' + (output.length ? output.join(' ') : '—')
      });
    }

    snap('树已建好，按' + names[algo] + '开始访问', 0, null);

    function mark(id) {
      done.push(id);
      var n = null;
      nodes.forEach(function (x) { if (x.id === id) n = x; });
      output.push(n ? n.label : String(id));
    }

    if (algo === 'level') {
      var root = null;
      nodes.forEach(function (n) { if (n.parent === null && root === null) root = n; });
      if (root === null) root = nodes[0];
      var queue = [root];
      while (queue.length) {
        var item = queue.shift();
        snap('出队并访问 ' + item.id, 2, item.id);
        mark(item.id);
        snap('把 ' + item.id + ' 输出到序列', 2, item.id);
        // 层序必须按左孩子、右孩子入队，不能依赖插入顺序。
        var kids = nodes.filter(function (n) { return n.parent === item.id; })
          .sort(function (a, b) { return a.id - b.id; });
        kids.forEach(function (n) {
          queue.push(n);
          snap('子结点 ' + n.id + ' 入队', 3, item.id);
        });
      }
    } else {
      (function walk(id) {
        if (id === undefined || id === null) return;
        var kids = nodes.filter(function (n) { return n.parent === id; });
        var left = null, right = null;
        kids.forEach(function (k) { if (k.id < id) left = k.id; else right = k.id; });

        if (algo === 'preorder') {
          snap('访问 ' + id, 0, id);
          mark(id);
          snap('把 ' + id + ' 记入序列', 0, id);
          walk(left);
          walk(right);
        } else if (algo === 'inorder') {
          walk(left);
          snap('访问 ' + id, 1, id);
          mark(id);
          snap('把 ' + id + ' 记入序列', 1, id);
          walk(right);
        } else {
          walk(left);
          walk(right);
          snap('访问 ' + id, 2, id);
          mark(id);
          snap('把 ' + id + ' 记入序列', 2, id);
        }
      })(nodes[0].id);
    }

    snap('遍历结束：' + output.join(' → '), 0, null);

    return {
      kind: 'tree',
      name: names[algo] || '树的遍历',
      idea: algo === 'level'
        ? '用队列按层推进，先访问离根近的结点。'
        : '递归的定义决定访问顺序：前序先根、中序根在中间、后序根在最后。',
      complexity: '时间 O(n) · 空间 O(h)（递归栈）',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 2. KMP ---------- */

  function kmpFrames(p) {
    p = p || {};
    var text = String(p.text || 'ababcababa').replace(/\s/g, '').slice(0, 18) || 'ababcababa';
    var pattern = String(p.pattern || 'ababa').replace(/\s/g, '').slice(0, 10) || 'ababa';

    var lines = [
      '求 next：next[i] 是最长相等前后缀长度',
      'j = next[j-1] 回退，i 不回退',
      '匹配成功则 i++、j++，j 到末尾即找到'
    ];
    var frames = [];
    var next = [0];

    function snap(note, line, i, j, found) {
      frames.push(F([
        R('文本', text.split('').map(function (ch, k) {
          var cls = k === i ? 'is-compare' : (k < i ? 'is-done' : '');
          return C(ch, cls, k === i ? 'i' : '');
        })),
        R('模式', pattern.split('').map(function (ch, k) {
          var cls = found ? 'is-found' : (k === j ? 'is-compare' : '');
          return C(ch, cls, k === j ? 'j' : '');
        })),
        R('next', next.map(function (v, k) { return C(v, '', 'k' + k); }))
      ], note, line, '模式长度 ' + pattern.length));
    }

    snap('先求 next 数组：模式的自匹配长度', 0, -1, -1, false);
    for (var i = 1; i < pattern.length; i++) {
      var j = next[i - 1];
      while (j > 0 && pattern[i] !== pattern[j]) j = next[j - 1];
      if (pattern[i] === pattern[j]) j++;
      next[i] = j;
      snap('next[' + i + '] = ' + j + '（前缀 ' + JSON.stringify(pattern.slice(0, j)) + ' 同时是后缀）', 0, -1, -1, false);
    }

    snap('next 求完，开始匹配', 1, -1, -1, false);
    var ti = 0;
    var pj = 0;
    while (ti < text.length && pj < pattern.length) {
      snap('比较文本 ' + text[ti] + ' 与模式 ' + pattern[pj], 1, ti, pj, false);
      if (text[ti] === pattern[pj]) {
        ti++;
        pj++;
        snap('相同，两个指针同时前进', 1, ti, pj, pj === pattern.length);
      } else if (pj > 0) {
        pj = next[pj - 1];
        snap('不同，j 回退到 next[j-1] = ' + pj + '，i 不动', 1, ti, pj, false);
      } else {
        ti++;
        snap('不同且 j = 0，文本指针右移', 1, ti, pj, false);
      }
    }
    snap(pj === pattern.length ? '匹配成功，起始下标 ' + (ti - pj) : '文本扫描完，没有匹配', 2, ti, pj, pj === pattern.length);

    return {
      kind: 'cells',
      name: 'KMP 字符串匹配',
      idea: '失配时利用 next 数组把模式右移，文本指针不回退。',
      complexity: '时间 O(n + m) · 空间 O(m)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 3. 单调队列（滑动窗口最大值） ---------- */

  function monotonicQueueFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '1 3 -1 -3 5 3 6 7', { max: 12, min: -99 });
    if (values.length < 4) values = [1, 3, -1, -3, 5, 3, 6, 7];
    var k = clampInt(p.k, 2, values.length, 3);

    var lines = [
      'for i in 0..n-1:',
      '  队尾元素比 a[i] 小就弹出',
      '  队首下标超出窗口就弹出',
      '  a[队首] 就是窗口最大值'
    ];
    var frames = [];
    var dq = [];

    function snap(note, line, i, start, end) {
      frames.push(F([
        R('数组', values.map(function (v, idx) {
          var inWin = end !== undefined && idx >= start && idx <= end;
          return C(v, inWin ? 'is-compare' : '', idx === i ? 'i' : '');
        })),
        R('队列（下标）', dq.map(function (idx) { return C(idx + ':' + values[idx], '', ''); }))
      ], note, line, '窗口 [' + start + ', ' + end + ']'));
    }

    snap('窗口大小 k = ' + k + '，求每个窗口的最大值', 0, -1, 0, k - 1);

    var answers = [];
    for (var i = 0; i < values.length; i++) {
      while (dq.length && values[dq[dq.length - 1]] <= values[i]) {
        var popIdx = dq.pop();
        snap('a[' + i + '] = ' + values[i] + ' 不小于队尾 a[' + popIdx + ']，队尾弹出', 1, i, Math.max(0, i - k + 1), i);
      }
      dq.push(i);
      snap('下标 ' + i + ' 入队', 1, i, Math.max(0, i - k + 1), i);
      if (dq[0] <= i - k) {
        var out = dq.shift();
        snap('队首下标 ' + out + ' 已滑出窗口，弹出', 2, i, i - k + 1, i);
      }
      if (i >= k - 1) {
        answers.push(values[dq[0]]);
        snap('窗口 [' + (i - k + 1) + ', ' + i + '] 的最大值是 a[' + dq[0] + '] = ' + values[dq[0]], 3, i, i - k + 1, i);
      }
    }

    return {
      kind: 'cells',
      name: '单调队列 · 滑动窗口最大值',
      idea: '队列里只留下标，对应值单调递减，队首永远是窗口最大值。',
      complexity: '时间 O(n)（每个下标进出队各一次） · 空间 O(k)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 4. 0-1 背包 DP 填表 ---------- */

  function knapsackFrames(p) {
    p = p || {};
    var weights = A.parseNumbers(p.weights || '2 3 4 5', { max: 5 });
    var values = A.parseNumbers(p.vals || '3 4 5 8', { max: 5 });
    if (weights.length !== values.length || !weights.length) { weights = [2, 3, 4]; values = [3, 4, 5]; }
    var cap = clampInt(p.cap, 4, 12, 8);
    var n = weights.length;

    var lines = [
      'dp[i][j]：前 i 件物品、容量 j 的最大价值',
      '不选：dp[i][j] = dp[i-1][j]',
      '选：dp[i-1][j-w[i]] + v[i]（j ≥ w[i]）',
      '取两者较大值'
    ];
    var frames = [];
    var dp = [];
    for (var i = 0; i <= n; i++) {
      dp.push([]);
      for (var j = 0; j <= cap; j++) dp[i].push(0);
    }

    function snap(note, line, curI, curJ, fromI, fromJ) {
      var rows = [R('j', [C('', '')].concat(Array.apply(null, { length: cap + 1 }).map(function (_, j) { return C(j, 'is-done', ''); })))];
      for (var r = 0; r <= n; r++) {
        rows.push(R(r === 0 ? 'i=0' : 'i=' + r + ' (w' + weights[r - 1] + ',v' + values[r - 1] + ')',
          dp[r].map(function (v, c) {
            var cls = '';
            if (r === curI && c === curJ) cls = 'is-compare';
            else if (r === fromI && c === fromJ) cls = 'is-pivot';
            return C(v, cls, '');
          })));
      }
      frames.push({ kind: 'cells', rows: rows, note: note, line: line, aux: '容量 ' + cap + ' · 物品 ' + n + ' 件' });
    }

    snap('初始化：dp[0][*] = 0，没有物品时价值为 0', 0, -1, -1, -1, -1);

    for (var a = 1; a <= n; a++) {
      for (var b = 0; b <= cap; b++) {
        var w = weights[a - 1];
        var v = values[a - 1];
        if (b < w) {
          dp[a][b] = dp[a - 1][b];
          snap('容量 ' + b + ' 装不下第 ' + a + ' 件（重 ' + w + '），只能不选', 1, a, b, a - 1, b);
        } else {
          var skip = dp[a - 1][b];
          var take = dp[a - 1][b - w] + v;
          snap('容量 ' + b + '：不选 = ' + skip + '，选 = dp[' + (a - 1) + '][' + (b - w) + '] + ' + v + ' = ' + take, 2, a, b, a - 1, b - w);
          dp[a][b] = Math.max(skip, take);
          snap('取较大值 ' + dp[a][b], 3, a, b, a - 1, b - w);
        }
      }
    }

    snap('填表完成，dp[' + n + '][' + cap + '] = ' + dp[n][cap] + ' 就是最大价值', 3, n, cap, -1, -1);

    return {
      kind: 'cells',
      name: '0-1 背包 · DP 填表',
      idea: '每格只依赖上一行同列和上一行左边，逐格算最大值。',
      complexity: '时间 O(n·C) · 空间 O(n·C)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 5. Dijkstra ---------- */

  var WEIGHTED = {
    nodes: [
      { id: 0, label: 'A', x: 50, y: 60 },
      { id: 1, label: 'B', x: 200, y: 40 },
      { id: 2, label: 'C', x: 340, y: 90 },
      { id: 3, label: 'D', x: 80, y: 230 },
      { id: 4, label: 'E', x: 220, y: 200 },
      { id: 5, label: 'F', x: 340, y: 270 }
    ],
    edges: [[0, 1, 4], [0, 3, 2], [1, 2, 5], [1, 3, 1], [3, 4, 3], [2, 4, 1], [4, 5, 6], [2, 5, 8]]
  };

  function dijkstraFrames() {
    var g = WEIGHTED;
    var n = g.nodes.length;
    var adj = {};
    g.nodes.forEach(function (x) { adj[x.id] = []; });
    g.edges.forEach(function (e) {
      adj[e[0]].push({ to: e[1], w: e[2] });
      adj[e[1]].push({ to: e[0], w: e[2] });
    });

    var lines = [
      'dist[A] = 0，其余 ∞',
      '每次取出 dist 最小的未访问点 u',
      '用 u 松弛邻居：dist[v] = min(dist[v], dist[u] + w)'
    ];
    var frames = [];
    var dist = g.nodes.map(function (x) { return x.id === 0 ? 0 : Infinity; });
    var visited = g.nodes.map(function () { return false; });
    var done = [];

    function snap(note, line, current) {
      frames.push({
        kind: 'graph',
        graph: {
          nodes: g.nodes,
          edges: g.edges.map(function (e) { return [e[0], e[1]]; }),
          weights: (function () {
            var w = {};
            g.edges.forEach(function (e) { w[Math.min(e[0], e[1]) + '-' + Math.max(e[0], e[1])] = e[2]; });
            return w;
          })()
        },
        visited: visited.slice(),
        current: current,
        frontier: [],
        treeEdges: [],
        badges: (function () {
          var b = {};
          g.nodes.forEach(function (x) { b[x.id] = dist[x.id] === Infinity ? '∞' : String(dist[x.id]); });
          return b;
        })(),
        frontierLabel: '距离',
        line: line,
        note: note
      });
    }

    snap('初始化：起点 A 距离 0，其余为 ∞', 0, 0);

    for (var step = 0; step < n; step++) {
      var u = -1;
      var best = Infinity;
      for (var i = 0; i < n; i++) {
        if (!visited[i] && dist[i] < best) { best = dist[i]; u = i; }
      }
      if (u === -1) break;
      visited[u] = true;
      snap('取出当前距离最小的点 ' + g.nodes[u].label + '（dist = ' + dist[u] + '）', 1, u);

      adj[u].forEach(function (e) {
        if (visited[e.to]) return;
        var nd = dist[u] + e.w;
        if (nd < dist[e.to]) {
          var old = dist[e.to];
          dist[e.to] = nd;
          snap('松弛 ' + g.nodes[u].label + ' → ' + g.nodes[e.to].label + '：' +
            (old === Infinity ? '∞' : old) + ' → ' + nd + '（' + dist[u] + ' + ' + e.w + '）', 2, u);
        }
      });
    }

    snap('结束：' + g.nodes.map(function (x) { return x.label + '=' + dist[x.id]; }).join('、'), 2, -1);

    var weightMap = {};
    g.edges.forEach(function (e) { weightMap[Math.min(e[0], e[1]) + '-' + Math.max(e[0], e[1])] = e[2]; });

    return {
      kind: 'graph',
      graph: {
        nodes: g.nodes,
        edges: g.edges.map(function (e) { return [e[0], e[1]]; }),
        weights: weightMap
      },
      name: 'Dijkstra 最短路',
      idea: '每次确定一个距离最小的点，再用它去更新邻居，边权非负时不会走回头路。',
      complexity: 'O(V²)（朴素实现） · O((V+E)logV)（堆优化）',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 6. 拓扑排序 ---------- */

  var DAG = {
    nodes: [
      { id: 0, label: 'A', x: 50, y: 50 },
      { id: 1, label: 'B', x: 190, y: 40 },
      { id: 2, label: 'C', x: 330, y: 60 },
      { id: 3, label: 'D', x: 90, y: 200 },
      { id: 4, label: 'E', x: 230, y: 180 },
      { id: 5, label: 'F', x: 330, y: 260 }
    ],
    edges: [[0, 1], [0, 3], [1, 2], [1, 4], [3, 4], [2, 5], [4, 5]]
  };

  function topoFrames() {
    var g = DAG;
    var n = g.nodes.length;
    var indeg = g.nodes.map(function () { return 0; });
    g.edges.forEach(function (e) { indeg[e[1]]++; });

    var lines = [
      '统计每个点的入度',
      '入度为 0 的点入队',
      '取出 u，加入结果；把 u 的邻居入度减 1',
      '邻居入度变 0 就入队；结果长度 < n 则有环'
    ];
    var frames = [];
    var queue = [];
    var order = [];
    var removed = {};

    function snap(note, line, current) {
      frames.push({
        kind: 'graph',
        graph: { nodes: g.nodes, edges: g.edges, directed: true },
        visited: g.nodes.map(function (x) { return order.indexOf(x.id) !== -1; }),
        current: current,
        frontier: queue.slice(),
        treeEdges: [],
        badges: (function () {
          var b = {};
          g.nodes.forEach(function (x) { b[x.id] = '入度 ' + indeg[x.id]; });
          return b;
        })(),
        frontierLabel: '零入度队列',
        line: line,
        note: note
      });
    }

    snap('先统计入度：' + g.nodes.map(function (x) { return x.label + '=' + indeg[x.id]; }).join(' '), 0, null);
    g.nodes.forEach(function (x) { if (indeg[x.id] === 0) queue.push(x.id); });
    snap('入度为 0 的点入队：' + queue.map(function (i) { return g.nodes[i].label; }).join(' '), 1, null);

    while (queue.length) {
      var u = queue.shift();
      order.push(u);
      snap('取出 ' + g.nodes[u].label + '，加入拓扑序列', 2, u);
      g.edges.forEach(function (e) {
        if (e[0] !== u) return;
        indeg[e[1]]--;
        snap('删掉边 ' + g.nodes[u].label + ' → ' + g.nodes[e[1]].label + '，' +
          g.nodes[e[1]].label + ' 入度变为 ' + indeg[e[1]], 2, u);
        if (indeg[e[1]] === 0) {
          queue.push(e[1]);
          snap(g.nodes[e[1]].label + ' 入度变为 0，入队', 3, u);
        }
      });
    }

    var ok = order.length === n;
    snap(ok ? '拓扑序列：' + order.map(function (i) { return g.nodes[i].label; }).join(' → ')
      : '还有结点没处理，图中有环', 3, null);

    return {
      kind: 'graph',
      graph: { nodes: g.nodes, edges: g.edges },
      directed: true,
      name: '拓扑排序',
      idea: '每次拿走一个没有前置依赖的点，剩下的图继续保持无环。',
      complexity: '时间 O(V + E) · 空间 O(V)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 7. AVL 旋转 ---------- */

  function avlFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '30 20 10 40 50 25', { max: 8, unique: true, min: -99 });
    if (values.length < 3) values = [30, 20, 10, 40, 50, 25];

    var lines = [
      '插入后沿路径更新高度',
      '平衡因子 = 左高 - 右高，绝对值 > 1 时旋转',
      'LL：右旋  RR：左旋  LR：先左后右  RL：先右后左'
    ];
    var nodes = [];   // {id, parent}
    var frames = [];
    var rootId = null;

    function height(id) {
      if (id === null || id === undefined) return 0;
      var kids = nodes.filter(function (n) { return n.parent === id; });
      var h = 0;
      kids.forEach(function (k) { h = Math.max(h, height(k.id)); });
      return h + 1;
    }

    function kidsOf(id) {
      var left = null, right = null;
      nodes.forEach(function (n) { if (n.parent === id) { if (n.id < id) left = n.id; else right = n.id; } });
      return { left: left, right: right };
    }

    function snap(note, line, current) {
      var b = {};
      nodes.forEach(function (n) {
        var k = kidsOf(n.id);
        b[n.id] = 'h' + height(n.id) + ' bf' + (height(k.left) - height(k.right));
      });
      frames.push({
        kind: 'tree',
        nodes: nodes.map(function (n) { return { id: n.id, label: String(n.id), parent: n.parent }; }),
        current: current,
        done: [],
        badges: b,
        note: note,
        line: line,
        aux: '结点数 ' + nodes.length
      });
    }

    function findParent(id) {
      var p = null;
      nodes.forEach(function (n) { if (n.id === id) p = n.parent; });
      return p;
    }

    function setParent(id, parent) {
      nodes.forEach(function (n) { if (n.id === id) n.parent = parent; });
    }

    function trackRoot(oldRoot, newRoot) {
      if (rootId === oldRoot) rootId = newRoot;
    }

    function rotateRight(y) {
      var x = kidsOf(y).left;
      if (x === null) return y;
      var t2 = kidsOf(x).right;
      var py = findParent(y);
      setParent(x, py);
      setParent(y, x);
      if (t2 !== null) setParent(t2, y);
      trackRoot(y, x);
      return x;
    }

    function rotateLeft(x) {
      var y = kidsOf(x).right;
      if (y === null) return x;
      var t2 = kidsOf(y).left;
      var px = findParent(x);
      setParent(y, px);
      setParent(x, y);
      if (t2 !== null) setParent(t2, x);
      trackRoot(x, y);
      return y;
    }

    /**
     * 递归插入并就地平衡。返回值是这一层子树的新根。
     * 旋转后父指针会被改写，调用方必须把返回根重新挂到当前结点下。
     */
    function insert(id, key) {
      if (id === null || id === undefined) {
        nodes.push({ id: key, parent: null });
        return key;
      }
      if (key === id) return id;

      var k = kidsOf(id);
      var childRoot;
      if (key < id) {
        childRoot = insert(k.left, key);
        setParent(childRoot, id);
      } else {
        childRoot = insert(k.right, key);
        setParent(childRoot, id);
      }

      var kk = kidsOf(id);
      var bf = height(kk.left) - height(kk.right);

      if (bf > 1) {
        var lk = kidsOf(kk.left);
        if (height(lk.left) < height(lk.right)) {
          snap('结点 ' + id + ' 的 bf = ' + bf + '，左子树右重（LR）→ 先左旋 ' + kk.left, 2, id);
          rotateLeft(kk.left);
          snap('左旋完成，准备右旋 ' + id, 2, id);
        }
        snap('结点 ' + id + ' 的 bf = ' + bf + '，左左失衡（LL）→ 右旋', 2, id);
        return rotateRight(id);
      }

      if (bf < -1) {
        var rk = kidsOf(kk.right);
        if (height(rk.right) < height(rk.left)) {
          snap('结点 ' + id + ' 的 bf = ' + bf + '，右子树左重（RL）→ 先右旋 ' + kk.right, 2, id);
          rotateRight(kk.right);
          snap('右旋完成，准备左旋 ' + id, 2, id);
        }
        snap('结点 ' + id + ' 的 bf = ' + bf + '，右右失衡（RR）→ 左旋', 2, id);
        return rotateLeft(id);
      }

      return id;
    }

    snap('空树，依次插入 ' + values.join('、'), 0, null);

    values.forEach(function (v) {
      if (rootId === null) {
        nodes.push({ id: v, parent: null });
        rootId = v;
        snap(v + ' 成为根结点', 0, v);
        return;
      }

      var exists = false;
      nodes.forEach(function (n) { if (n.id === v) exists = true; });
      if (exists) {
        snap(v + ' 已存在，跳过', 0, v);
        return;
      }

      snap('插入 ' + v + '，沿路径更新高度与平衡因子', 0, v);
      rootId = insert(rootId, v);
      snap('插入 ' + v + ' 完成', 0, v);
    });

    var balanced = true;
    nodes.forEach(function (n) {
      var k = kidsOf(n.id);
      if (Math.abs(height(k.left) - height(k.right)) > 1) balanced = false;
    });
    snap(balanced ? '插入完毕，树保持平衡' : '插入完毕，仍有结点不平衡（本组输入未收敛）', 1, null);

    return {
      kind: 'tree',
      name: 'AVL 树 · 插入与旋转',
      idea: '任意结点左右子树高度差不超过 1，失衡就靠单旋或双旋修正。',
      complexity: '查找 / 插入 O(log n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 8. 凸包（Andrew 单调链） ---------- */

  function convexHullFrames(p) {
    p = p || {};
    var raw = String(p.points || '20,60 60,20 100,50 140,10 180,70 120,100 60,110 150,130').split(/\s+/).filter(Boolean);
    var pts = [];
    raw.slice(0, 12).forEach(function (s, i) {
      var m = s.split(',');
      var x = parseInt(m[0], 10), y = parseInt(m[1], 10);
      if (isFinite(x) && isFinite(y)) pts.push({ x: x, y: y, id: i, label: 'P' + i });
    });
    if (pts.length < 4) pts = [{ x: 20, y: 60, id: 0, label: 'P0' }, { x: 60, y: 20, id: 1, label: 'P1' },
      { x: 100, y: 50, id: 2, label: 'P2' }, { x: 140, y: 10, id: 3, label: 'P3' },
      { x: 180, y: 70, id: 4, label: 'P4' }, { x: 120, y: 100, id: 5, label: 'P5' }];

    var lines = [
      '按 x 排序（x 相同按 y）',
      '维护下凸壳：while 最后两点与当前点左转则弹出',
      '上凸壳同理，拼接后得到凸包'
    ];
    var frames = [];
    var sorted = pts.slice().sort(function (a, b) { return a.x - b.x || a.y - b.y; });
    var labelById = {};
    pts.forEach(function (q) { labelById[q.id] = q.label; });

    function cross(o, a, b) {
      return (a.x - o.x) * (b.y - o.y) - (a.y - o.y) * (b.x - o.x);
    }

    function snap(note, line, hull, active) {
      var vertexCount = 0;
      if (hull.length) {
        vertexCount = hull.length - (hull.length > 1 && hull[0] === hull[hull.length - 1] ? 1 : 0);
      }
      frames.push({
        kind: 'plane',
        points: pts.map(function (q) { return { x: q.x, y: q.y, label: q.label, cls: active === q.id ? 'is-current' : (hull.indexOf(q.id) !== -1 ? 'is-hull' : '') }; }),
        lines: (function () {
          var out = [];
          for (var i = 0; i + 1 < hull.length; i++) {
            var a = labelById[hull[i]], b = labelById[hull[i + 1]];
            if (a !== undefined && b !== undefined) out.push([a, b]);
          }
          return out;
        })(),
        note: note,
        line: line,
        aux: '凸包顶点 ' + vertexCount + ' 个'
      });
    }

    snap('先把点按 x 排序，便于从左到右扫描', 0, [], null);

    var lower = [];
    sorted.forEach(function (q) {
      while (lower.length >= 2 && cross(sorted[lower[lower.length - 2]], sorted[lower[lower.length - 1]], q) <= 0) {
        lower.pop();
        snap('不满足左转，弹出栈顶点', 1, lower.map(function (i) { return sorted[i].id; }), q.id);
      }
      lower.push(sorted.indexOf(q));
      snap('把 ' + q.label + ' 压入下凸壳', 1, lower.map(function (i) { return sorted[i].id; }), q.id);
    });

    var upper = [];
    sorted.slice().reverse().forEach(function (q) {
      while (upper.length >= 2 && cross(sorted[upper[upper.length - 2]], sorted[upper[upper.length - 1]], q) <= 0) {
        upper.pop();
        snap('上凸壳不满足左转，弹出栈顶点', 2, upper.map(function (i) { return sorted[i].id; }), q.id);
      }
      upper.push(sorted.indexOf(q));
      snap('把 ' + q.label + ' 压入上凸壳', 2, upper.map(function (i) { return sorted[i].id; }), q.id);
    });

    var hull = lower.slice(0, -1).concat(upper.slice(0, -1)).map(function (i) { return sorted[i].id; });
    if (hull.length) hull.push(hull[0]);
    snap('下凸壳与上凸壳拼接，得到完整凸包', 2, hull, null);

    return {
      kind: 'plane',
      name: '凸包 · Andrew 单调链',
      idea: '按 x 排序后分别求上下凸壳，用叉积判断转向，非左转就弹栈。',
      complexity: '时间 O(n log n)（排序） · 空间 O(n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 注册 ---------- */

  var MODULES = [
    {
      key: 'tree-traversal', name: '树的遍历', desc: '前序 / 中序 / 后序 / 层序',
      params: [{ key: 'values', label: '建树序列（整数）', value: '50 30 70 20 40 60 80' }],
      algos: [
        { key: 'preorder', name: '前序遍历' }, { key: 'inorder', name: '中序遍历' },
        { key: 'postorder', name: '后序遍历' }, { key: 'level', name: '层序遍历' }
      ]
    },
    {
      key: 'kmp', name: 'KMP', desc: 'next 数组与匹配',
      params: [
        { key: 'text', label: '文本串', value: 'ababcababa' },
        { key: 'pattern', label: '模式串', value: 'ababa' }
      ],
      algos: [{ key: 'kmp', name: '字符串匹配' }]
    },
    {
      key: 'monotonic-queue', name: '单调队列', desc: '滑动窗口最大值',
      params: [
        { key: 'values', label: '数组', value: '1 3 -1 -3 5 3 6 7' },
        { key: 'k', label: '窗口大小', value: '3' }
      ],
      algos: [{ key: 'monotonic-queue', name: '滑动窗口' }]
    },
    {
      key: 'knapsack', name: 'DP 填表', desc: '0-1 背包',
      params: [
        { key: 'weights', label: '物品重量', value: '2 3 4 5' },
        { key: 'vals', label: '物品价值', value: '3 4 5 8' },
        { key: 'cap', label: '背包容量', value: '8' }
      ],
      algos: [{ key: 'knapsack', name: '0-1 背包' }]
    },
    {
      key: 'dijkstra', name: '最短路', desc: 'Dijkstra 松弛',
      params: [], algos: [{ key: 'dijkstra', name: 'Dijkstra' }]
    },
    {
      key: 'topo', name: '拓扑排序', desc: '入度为 0 的推进',
      params: [], algos: [{ key: 'topo', name: '拓扑排序' }]
    },
    {
      key: 'avl', name: 'AVL 树', desc: '失衡与旋转',
      params: [{ key: 'values', label: '插入序列（整数）', value: '30 20 10 40 50 25' }],
      algos: [{ key: 'avl', name: '插入与旋转' }]
    },
    {
      key: 'convex-hull', name: '计算几何', desc: '凸包',
      params: [{ key: 'points', label: '点集（x,y 空格分隔）', value: '20,60 60,20 100,50 140,10 180,70 120,100 60,110 150,130' }],
      algos: [{ key: 'convex-hull', name: '凸包' }]
    }
  ];

  MODULES.forEach(function (m) { A.MODULES.push(m); });

  A.EXTRA2 = {
    'tree-traversal': function (params, algo) { return treeTraversalFrames(params, algo); },
    kmp: kmpFrames,
    'monotonic-queue': monotonicQueueFrames,
    knapsack: knapsackFrames,
    dijkstra: dijkstraFrames,
    topo: topoFrames,
    avl: avlFrames,
    'convex-hull': convexHullFrames
  };

  // 统一入口：优先取三期/四期实现，再取二期实现
  A.buildExtra = function (moduleKey, algoKey, params) {
    if (A.EXTRA2 && A.EXTRA2[moduleKey]) return A.EXTRA2[moduleKey](params || {}, algoKey);
    if (A.EXTRA && A.EXTRA[moduleKey]) return A.EXTRA[moduleKey](params || {});
    return null;
  };
});
