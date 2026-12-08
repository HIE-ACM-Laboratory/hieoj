/*!
 * HnieOJ 可视化实验室 —— 帧生成器
 *
 * 设计要点：算法只负责把执行过程展开成「帧序列」，不碰 DOM。
 * 播放器拿到帧序列后只做渲染，因此新增动画 = 新增一个 *Frames() 函数。
 * 浏览器中挂到 window.VizAlgos；Node 中可以直接 require，便于测试。
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.VizAlgos = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  var MAX_FRAMES = 900;

  /* ---------- 输入处理 ---------- */

  function parseNumbers(text, opt) {
    opt = opt || {};
    var max = opt.max || 12;
    var hi = opt.hi || 99;
    var min = opt.min === undefined ? 1 : opt.min;
    var unique = opt.unique === true;
    var seen = {};
    var out = [];
    // 保留符号；是否允许 0/负数由各模块通过 opt.min 决定。
    var tokens = String(text == null ? '' : text).match(/-?\d+/g) || [];
    tokens.forEach(function (tok) {
      if (out.length >= max) return;
      var v = parseInt(tok, 10);
      if (!isFinite(v) || v < min || v > hi) return;
      if (unique && seen[v]) return;
      seen[v] = true;
      out.push(v);
    });
    return out;
  }

  function randomNumbers(n, opt) {
    opt = opt || {};
    var hi = opt.hi || 99;
    n = Math.max(0, Math.min(parseInt(n, 10) || 0, hi));
    var out = [];
    var seen = {};
    while (out.length < n) {
      var v = 1 + Math.floor(Math.random() * hi);
      if (seen[v]) continue;
      seen[v] = true;
      out.push(v);
    }
    return out;
  }

  /* ---------- 排序 ---------- */

  var SORT_PSEUDO = {
    bubble: [
      'for i ← 0 to n-2',
      '  for j ← 0 to n-2-i',
      '    if a[j] > a[j+1]',
      '      swap(a[j], a[j+1])',
      '  // a[n-1-i] 已就位'
    ],
    selection: [
      'for i ← 0 to n-2',
      '  min ← i',
      '  for j ← i+1 to n-1',
      '    if a[j] < a[min] then min ← j',
      '  swap(a[i], a[min])'
    ],
    insertion: [
      'for i ← 1 to n-1',
      '  key ← a[i]; j ← i-1',
      '  while j ≥ 0 and a[j] > key',
      '    a[j+1] ← a[j]; j ← j-1',
      '  a[j+1] ← key'
    ],
    quick: [
      'quickSort(l, r):',
      '  if l ≥ r then return',
      '  p ← a[r]; i ← l',
      '  for j ← l to r-1',
      '    if a[j] < p then swap(a[i], a[j]); i ← i+1',
      '  swap(a[i], a[r])',
      '  quickSort(l, i-1); quickSort(i+1, r)'
    ]
  };

  var SORT_META = {
    bubble: { name: '冒泡排序', complexity: '时间 O(n²) · 空间 O(1) · 稳定', idea: '相邻两两比较，每轮把最大值「冒」到末尾。' },
    selection: { name: '选择排序', complexity: '时间 O(n²) · 空间 O(1) · 不稳定', idea: '每轮在未排序区选出最小值，放到已排序区末尾。' },
    insertion: { name: '插入排序', complexity: '时间 O(n²) · 空间 O(1) · 稳定', idea: '把当前元素插入到左侧已有序区间的正确位置。' },
    quick: { name: '快速排序', complexity: '平均 O(n log n) · 最坏 O(n²) · 不稳定', idea: '选基准分区，左侧都小、右侧都大，再递归处理两半。' }
  };

  function sortFrames(algo, input) {
    var meta = SORT_META[algo] || SORT_META.bubble;
    var arr = (input && input.length ? input.slice() : [8, 3, 5, 1, 9, 2, 7, 4]);
    var n = arr.length;
    var done = arr.map(function () { return false; });
    var frames = [];
    var compares = 0;
    var swaps = 0;

    function push(note, line, extra) {
      if (frames.length >= MAX_FRAMES) return;
      extra = extra || {};
      frames.push({
        arr: arr.slice(),
        done: done.slice(),
        compare: extra.compare || null,
        swap: extra.swap || null,
        pivot: extra.pivot === undefined ? null : extra.pivot,
        line: line,
        note: note,
        compares: compares,
        swaps: swaps
      });
    }

    function swapAt(i, j) {
      var t = arr[i];
      arr[i] = arr[j];
      arr[j] = t;
      swaps++;
    }

    push('准备开始：' + meta.name + '，共 ' + n + ' 个元素', 0);

    if (algo === 'selection') {
      for (var i = 0; i < n - 1; i++) {
        var min = i;
        push('第 ' + (i + 1) + ' 轮：假定 a[' + i + ']=' + arr[i] + ' 最小', 1, { compare: [i] });
        for (var j = i + 1; j < n; j++) {
          compares++;
          push('比较 a[' + j + ']=' + arr[j] + ' 与当前最小 a[' + min + ']=' + arr[min], 3, { compare: [min, j] });
          if (arr[j] < arr[min]) {
            min = j;
            push('发现更小值 ' + arr[j] + '，最小值下标更新为 ' + j, 3, { compare: [min] });
          }
        }
        if (min !== i) {
          push('把最小值 ' + arr[min] + ' 换到位置 ' + i, 4, { swap: [i, min] });
          swapAt(i, min);
        }
        done[i] = true;
        push('位置 ' + i + ' 确定为 ' + arr[i], 4);
      }
      done[n - 1] = true;
      push('排序完成', 4);
    } else if (algo === 'insertion') {
      done[0] = true;
      for (var k = 1; k < n; k++) {
        var key = arr[k];
        push('取出 a[' + k + ']=' + key + '，插入左侧有序区', 1, { compare: [k] });
        var p = k - 1;
        while (p >= 0 && arr[p] > key) {
          compares++;
          push('a[' + p + ']=' + arr[p] + ' > ' + key + '，右移一位', 3, { compare: [p, p + 1] });
          arr[p + 1] = arr[p];
          swaps++;
          p--;
        }
        if (p >= 0) compares++;
        arr[p + 1] = key;
        for (var d = 0; d <= k; d++) done[d] = true;
        push('把 ' + key + ' 放到位置 ' + (p + 1), 4, { compare: [p + 1] });
      }
      push('排序完成', 4);
    } else if (algo === 'quick') {
      (function quick(l, r) {
        if (l > r) return;
        if (l === r) {
          done[l] = true;
          push('区间只剩 a[' + l + ']=' + arr[l] + '，天然有序', 1, { compare: [l] });
          return;
        }
        var pivot = arr[r];
        push('处理区间 [' + l + ', ' + r + ']，选 a[' + r + ']=' + pivot + ' 为基准', 2, { pivot: r });
        var store = l;
        for (var j = l; j < r; j++) {
          compares++;
          push('比较 a[' + j + ']=' + arr[j] + ' 与基准 ' + pivot, 4, { compare: [j], pivot: r });
          if (arr[j] < pivot) {
            if (store !== j) {
              push('小于基准，交换到左区位置 ' + store, 4, { swap: [store, j], pivot: r });
              swapAt(store, j);
            }
            store++;
          }
        }
        if (store !== r) {
          push('基准归位：与位置 ' + store + ' 交换', 5, { swap: [store, r] });
          swapAt(store, r);
        }
        done[store] = true;
        push('基准 ' + pivot + ' 落定在 ' + store, 5, { compare: [store] });
        quick(l, store - 1);
        quick(store + 1, r);
      })(0, n - 1);
      push('排序完成', 6);
    } else {
      for (var i2 = 0; i2 < n - 1; i2++) {
        var swapped = false;
        for (var j2 = 0; j2 < n - 1 - i2; j2++) {
          compares++;
          push('比较 a[' + j2 + ']=' + arr[j2] + ' 与 a[' + (j2 + 1) + ']=' + arr[j2 + 1], 2, { compare: [j2, j2 + 1] });
          if (arr[j2] > arr[j2 + 1]) {
            push('左边更大，交换', 3, { swap: [j2, j2 + 1] });
            swapAt(j2, j2 + 1);
            swapped = true;
          }
        }
        done[n - 1 - i2] = true;
        push('第 ' + (i2 + 1) + ' 轮结束：a[' + (n - 1 - i2) + ']=' + arr[n - 1 - i2] + ' 已就位', 4);
        if (!swapped) {
          for (var d2 = 0; d2 < n; d2++) done[d2] = true;
          push('本轮没有发生交换，序列已有序，提前结束', 4);
          break;
        }
      }
      for (var d3 = 0; d3 < n; d3++) done[d3] = true;
      push('排序完成', 4);
    }

    return {
      kind: 'sorting',
      name: meta.name,
      idea: meta.idea,
      complexity: meta.complexity,
      lines: SORT_PSEUDO[algo] || SORT_PSEUDO.bubble,
      frames: frames
    };
  }

  /* ---------- 二叉搜索树 ---------- */

  var BST_PSEUDO = [
    'insert(root, k):',
    '  if root = null then 新建结点 k',
    '  if k < root.key then 进入左子树',
    '  else if k > root.key then 进入右子树',
    '  else 已存在，忽略',
    'search(root, k):',
    '  while root ≠ null',
    '    if k = root.key then 找到',
    '    else k < root.key ? 左 : 右'
  ];

  function bstFrames(keys, target) {
    var list = keys && keys.length ? keys.slice() : [50, 30, 70, 20, 40, 60, 80];
    var nodes = [];
    var frames = [];

    function push(extra) {
      if (frames.length >= MAX_FRAMES) return;
      frames.push({
        nodes: nodes.map(function (nd) { return { key: nd.key, parent: nd.parent, side: nd.side }; }),
        path: (extra.path || []).slice(),
        inserted: extra.inserted === undefined ? null : extra.inserted,
        found: extra.found === undefined ? null : extra.found,
        line: extra.line,
        note: extra.note
      });
    }

    push({ line: 0, note: '空树，准备依次插入 ' + list.length + ' 个关键字' });

    list.forEach(function (key) {
      if (nodes.length === 0) {
        nodes.push({ key: key, parent: -1, side: '' });
        push({ line: 1, note: key + ' 作为根结点', inserted: key, path: [key] });
        return;
      }
      var cur = 0;
      var path = [nodes[0].key];
      push({ line: 0, note: '插入 ' + key + '：从根结点 ' + nodes[0].key + ' 开始比较', path: path.slice() });
      for (;;) {
        if (key === nodes[cur].key) {
          push({ line: 4, note: key + ' 已存在，跳过', path: path.slice() });
          return;
        }
        var left = key < nodes[cur].key;
        push({
          line: left ? 2 : 3,
          note: key + (left ? ' < ' : ' > ') + nodes[cur].key + '，进入' + (left ? '左' : '右') + '子树',
          path: path.slice()
        });
        var childIndex = -1;
        for (var i = 0; i < nodes.length; i++) {
          if (nodes[i].parent === cur && nodes[i].side === (left ? 'L' : 'R')) { childIndex = i; break; }
        }
        if (childIndex === -1) {
          nodes.push({ key: key, parent: cur, side: left ? 'L' : 'R' });
          path.push(key);
          push({
            line: left ? 2 : 3,
            note: '子树为空，' + key + ' 成为 ' + nodes[cur].key + ' 的' + (left ? '左' : '右') + '孩子',
            inserted: key,
            path: path.slice()
          });
          return;
        }
        cur = childIndex;
        path.push(nodes[cur].key);
      }
    });

    var targetKey = target;
    if (targetKey === null || targetKey === undefined) {
      targetKey = nodes[Math.floor(nodes.length / 2)].key;
    }

    var walk = [nodes[0].key];
    push({ line: 6, note: '查找 ' + targetKey + '：从根结点开始', path: walk.slice() });
    var idx = 0;
    for (;;) {
      if (nodes[idx].key === targetKey) {
        push({ line: 7, note: '命中：' + targetKey + ' = ' + nodes[idx].key, found: targetKey, path: walk.slice() });
        break;
      }
      var goLeft = targetKey < nodes[idx].key;
      push({
        line: 8,
        note: targetKey + (goLeft ? ' < ' : ' > ') + nodes[idx].key + '，向' + (goLeft ? '左' : '右') + '走',
        path: walk.slice()
      });
      var next = -1;
      for (var m = 0; m < nodes.length; m++) {
        if (nodes[m].parent === idx && nodes[m].side === (goLeft ? 'L' : 'R')) { next = m; break; }
      }
      if (next === -1) {
        push({ line: 6, note: '走到空指针，' + targetKey + ' 不在树中', path: walk.slice() });
        break;
      }
      idx = next;
      walk.push(nodes[idx].key);
    }

    return {
      kind: 'bst',
      name: '二叉搜索树',
      idea: '左子树全部小于根、右子树全部大于根；插入与查找都沿一条路径下降。',
      complexity: '查找 / 插入平均 O(log n)，最坏 O(n)（退化成链）',
      lines: BST_PSEUDO,
      frames: frames,
      target: targetKey
    };
  }

  /* ---------- 图遍历 ---------- */

  var GRAPH = {
    nodes: [
      { id: 0, label: 'A', x: 60, y: 60 },
      { id: 1, label: 'B', x: 200, y: 40 },
      { id: 2, label: 'C', x: 340, y: 70 },
      { id: 3, label: 'D', x: 70, y: 190 },
      { id: 4, label: 'E', x: 200, y: 170 },
      { id: 5, label: 'F', x: 340, y: 200 },
      { id: 6, label: 'G', x: 150, y: 290 }
    ],
    edges: [[0, 1], [0, 3], [1, 2], [1, 4], [2, 5], [3, 4], [4, 5], [4, 6]]
  };

  var GRAPH_PSEUDO = {
    bfs: [
      'queue ← [start]; visited[start] ← true',
      'while queue 非空',
      '  u ← queue.dequeue()',
      '  for each v in adj[u]',
      '    if not visited[v] then',
      '      visited[v] ← true; queue.enqueue(v)'
    ],
    dfs: [
      'dfs(u):',
      '  visited[u] ← true；记录访问',
      '  for each v in adj[u]（按编号升序）',
      '    if not visited[v] then',
      '      dfs(v)；深入下一层',
      '  // 邻居都处理完，回溯上层'
    ]
  };

  function buildAdj() {
    var adj = {};
    GRAPH.nodes.forEach(function (nd) { adj[nd.id] = []; });
    GRAPH.edges.forEach(function (e) {
      adj[e[0]].push(e[1]);
      adj[e[1]].push(e[0]);
    });
    Object.keys(adj).forEach(function (k) {
      adj[k].sort(function (a, b) { return a - b; });
    });
    return adj;
  }

  function labelOf(id) { return GRAPH.nodes[id].label; }

  function graphBfsFrames() {
    var adj = buildAdj();
    var visited = GRAPH.nodes.map(function () { return false; });
    var treeEdges = [];
    var frames = [];
    var order = [];
    var start = 0;

    function push(extra) {
      if (frames.length >= MAX_FRAMES) return;
      frames.push({
        visited: visited.slice(),
        current: extra.current === undefined ? null : extra.current,
        frontier: (extra.frontier || []).slice(),
        treeEdges: treeEdges.map(function (e) { return e.slice(); }),
        line: extra.line,
        note: extra.note
      });
    }

    var frontier = [start];
    visited[start] = true;
    push({ line: 0, note: '起点 A 入队，标记为已访问', frontier: frontier.slice(), current: start });

    while (frontier.length) {
      var u = frontier.shift();
      order.push(u);
      push({ line: 2, note: '出队：' + labelOf(u), frontier: frontier.slice(), current: u });

      adj[u].forEach(function (v) {
        if (visited[v]) {
          push({ line: 4, note: labelOf(v) + ' 已访问，跳过', frontier: frontier.slice(), current: u });
          return;
        }
        visited[v] = true;
        frontier.push(v);
        treeEdges.push([u, v]);
        push({ line: 5, note: '发现 ' + labelOf(v) + '，入队', frontier: frontier.slice(), current: u });
      });
    }

    push({
      line: 1,
      note: '遍历结束，访问顺序：' + order.map(labelOf).join(' → '),
      frontier: []
    });

    return {
      kind: 'graph',
      name: '广度优先遍历 BFS',
      idea: '用队列按层扩散，先访问距离起点更近的顶点。',
      complexity: '时间 O(V + E) · 空间 O(V)',
      lines: GRAPH_PSEUDO.bfs,
      frames: frames,
      graph: GRAPH,
      frontierLabel: '队列'
    };
  }

  function graphDfsFrames() {
    var adj = buildAdj();
    var visited = GRAPH.nodes.map(function () { return false; });
    var treeEdges = [];
    var frames = [];
    var callStack = [];
    var order = [];
    var start = 0;

    function push(extra) {
      if (frames.length >= MAX_FRAMES) return;
      frames.push({
        visited: visited.slice(),
        current: extra.current === undefined ? null : extra.current,
        frontier: callStack.slice(),
        treeEdges: treeEdges.map(function (e) { return e.slice(); }),
        line: extra.line,
        note: extra.note
      });
    }

    function visit(u) {
      visited[u] = true;
      order.push(u);
      callStack.push(u);
      push({ line: 1, note: '访问 ' + labelOf(u) + '（递归深度 ' + callStack.length + '）', current: u });

      adj[u].forEach(function (v) {
        if (visited[v]) {
          push({ line: 3, note: labelOf(v) + ' 已访问，跳过', current: u });
          return;
        }
        treeEdges.push([u, v]);
        push({ line: 4, note: '从 ' + labelOf(u) + ' 深入 ' + labelOf(v), current: u });
        visit(v);
      });

      callStack.pop();
      push({
        line: 5,
        note: labelOf(u) + ' 的邻居处理完，回溯到上一层',
        current: callStack.length ? callStack[callStack.length - 1] : null
      });
    }

    push({ line: 0, note: '从 A 开始递归', current: null });
    visit(start);
    push({ line: 2, note: '遍历结束，访问顺序：' + order.map(labelOf).join(' → '), current: null });

    return {
      kind: 'graph',
      name: '深度优先遍历 DFS',
      idea: '按编号顺序一路深入，走不通再回溯到上一层。',
      complexity: '时间 O(V + E) · 空间 O(V)（递归栈）',
      lines: GRAPH_PSEUDO.dfs,
      frames: frames,
      graph: GRAPH,
      frontierLabel: '调用栈'
    };
  }

  /* ---------- 模块清单（供界面使用） ---------- */

  var MODULES = [
    {
      key: 'sorting',
      name: '排序',
      desc: '比较、交换与分区',
      algos: [
        { key: 'bubble', name: '冒泡排序' },
        { key: 'selection', name: '选择排序' },
        { key: 'insertion', name: '插入排序' },
        { key: 'quick', name: '快速排序' }
      ]
    },
    {
      key: 'bst',
      name: '二叉搜索树',
      desc: '插入路径与查找',
      algos: [{ key: 'bst', name: '插入 + 查找' }]
    },
    {
      key: 'graph',
      name: '图遍历',
      desc: '队列与递归栈',
      algos: [
        { key: 'bfs', name: '广度优先 BFS' },
        { key: 'dfs', name: '深度优先 DFS' }
      ]
    }
  ];

  return {
    MAX_FRAMES: MAX_FRAMES,
    GRAPH: GRAPH,
    MODULES: MODULES,
    parseNumbers: parseNumbers,
    randomNumbers: randomNumbers,
    sortFrames: sortFrames,
    bstFrames: bstFrames,
    graphFrames: function (algo) {
      return algo === 'dfs' ? graphDfsFrames() : graphBfsFrames();
    }
  };
});
