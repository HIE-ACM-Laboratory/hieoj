/*!
 * HnieOJ 可视化实验室 —— 扩展模块（栈 / 队列 / 链表 / 哈希 / 堆 / 并查集 / 单调栈 / 二分 / 双指针 / 前缀和）
 *
 * 复用 algos.js 的约定：只产出帧序列，不碰 DOM。
 * 这些模块统一使用 cells 视图：若干行“格子”，格子上可带角标（i / lo / head）。
 * 加载顺序：algos.js → viz-modules.js → app.js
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

  /* ---------- 帧构造小工具 ---------- */

  function C(text, cls, mark) {
    return { text: String(text), cls: cls || '', mark: mark || '' };
  }

  function R(label, items, arrows) {
    return { label: label, items: items, arrows: !!arrows };
  }

  function F(rows, note, line, aux) {
    return { kind: 'cells', rows: rows, note: note, line: line, aux: aux || '' };
  }

  function clampInt(value, min, max, fallback) {
    var n = parseInt(value, 10);
    if (!isFinite(n)) n = fallback;
    if (!isFinite(n)) n = min;
    return Math.max(min, Math.min(max, n));
  }

  /* ---------- 1. 栈：括号匹配 ---------- */

  var PAIRS = { ')': '(', ']': '[', '}': '{' };

  function stackFrames(p) {
    p = p || {};
    var text = String(p.text || '([{}])').replace(/[^()\[\]{}]/g, '').slice(0, 16) || '([{}])';
    var lines = [
      'for ch in s:',
      '  if ch 是左括号: push(ch)',
      '  else if 栈非空且栈顶配对: pop()',
      '  else: 返回 false',
      'return 栈为空'
    ];
    var frames = [];
    var stack = [];
    var ok = true;

    function snap(note, line, at, cls) {
      frames.push(F([
        R('输入', text.split('').map(function (ch, k) {
          var state = k < at ? 'is-done' : (k === at ? (cls || 'is-compare') : '');
          return C(ch, state);
        })),
        R('栈', stack.map(function (ch, k) {
          return C(ch, '', k === stack.length - 1 ? '栈顶' : '');
        }))
      ], note, line, '栈内元素 ' + stack.length));
    }

    snap('准备扫描：' + text, 0, -1, '');

    for (var i = 0; i < text.length && ok; i++) {
      var ch = text[i];
      if (ch === '(' || ch === '[' || ch === '{') {
        stack.push(ch);
        snap('遇到左括号 ' + ch + '，压栈', 1, i);
      } else {
        if (!stack.length) {
          snap('遇到 ' + ch + '，但栈已空，匹配失败', 3, i, 'is-swap');
          ok = false;
          break;
        }
        var top = stack[stack.length - 1];
        if (top !== PAIRS[ch]) {
          snap('栈顶是 ' + top + '，与 ' + ch + ' 不配对，失败', 3, i, 'is-swap');
          ok = false;
          break;
        }
        stack.pop();
        snap('遇到 ' + ch + '，与栈顶 ' + top + ' 配对，出栈', 2, i);
      }
    }

    if (ok) {
      snap(stack.length
        ? '扫描结束，栈里还剩 ' + stack.length + ' 个左括号，不匹配'
        : '扫描结束且栈为空，括号匹配', 4, text.length, '');
    }

    return {
      kind: 'cells',
      name: '栈 · 括号匹配',
      idea: '左括号压栈，右括号与栈顶配对；后进先出正好对应括号的嵌套结构。',
      complexity: '时间 O(n) · 空间 O(n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 2. 队列：入队与出队 ---------- */

  function queueFrames(p) {
    p = p || {};
    var ops = String(p.ops || '1 2 3 - - 4 -').trim().split(/\s+/).filter(Boolean).slice(0, 12);
    if (!ops.length) ops = ['1', '2', '-'];
    var lines = [
      'enqueue(x): a[tail++] = x',
      'dequeue(): x = a[head++]',
      '// 先进先出：队头出，队尾进'
    ];
    var frames = [];
    var q = [];

    function snap(note, line) {
      frames.push(F([
        R('队列', q.map(function (v, k) {
          var mark = '';
          if (k === 0) mark = '队头';
          if (k === q.length - 1) mark = mark ? '队头/队尾' : '队尾';
          return C(v, '', mark);
        }))
      ], note, line, '长度 ' + q.length));
    }

    snap('空队列，准备执行：' + ops.join(' '), 2);

    for (var i = 0; i < ops.length; i++) {
      var op = ops[i];
      if (op === '-' || op === 'out' || op === 'dequeue') {
        if (!q.length) {
          snap('执行出队，但队列已空（下溢）', 1);
          continue;
        }
        var out = q.shift();
        snap('出队 ' + out + '：从队头取走，后面的元素前移', 1);
      } else {
        q.push(op);
        snap('入队 ' + op + '：放到队尾', 0);
      }
    }

    snap('执行完毕，队列里还有 ' + q.length + ' 个元素', 2);

    return {
      kind: 'cells',
      name: '队列 · 先进先出',
      idea: '入队发生在队尾，出队发生在队头，先来的先走。',
      complexity: '入队 / 出队 O(1) · 空间 O(n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 3. 链表：中间插入与删除 ---------- */

  function listFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '3 7 9 12', { max: 7 });
    if (values.length < 2) values = [3, 7, 9, 12];
    var insertValue = clampInt(p.insert, 1, 99, 5);
    var position = clampInt(p.pos, 1, values.length, 2);
    var removeValue = clampInt(p.remove, 1, 99, values[2] || values[0]);

    var lines = [
      'p ← head',
      'while p ≠ null and count < pos-1: p ← p.next',
      'new.next ← p.next; p.next ← new',
      '// 删除：prev.next ← cur.next'
    ];
    var frames = [];
    var list = values.slice();

    function snap(note, line, marks) {
      frames.push(F([
        R('链表', list.map(function (v, k) {
          return C(v, '', (marks && marks[k]) || '');
        }), true)
      ], note, line, '结点数 ' + list.length));
    }

    snap('建链：头指针指向第一个结点 ' + list[0], 0, { 0: '头' });

    var prev = 0;
    for (var i = 1; i < position && i < list.length; i++) {
      var walkMarks = {};
      walkMarks[prev] = '前驱';
      walkMarks[i] = '当前';
      snap('沿 next 走到第 ' + (i + 1) + ' 个结点 ' + list[i], 1, walkMarks);
      prev = i;
    }

    var insertAt = Math.min(position, list.length);
    list.splice(insertAt, 0, insertValue);
    snap('把 ' + insertValue + ' 插入到位置 ' + insertAt + '：新结点指向原后继，前驱改指向新结点', 2, (function () {
      var m = {};
      m[insertAt] = '新结点';
      return m;
    })());

    var removeAt = list.indexOf(removeValue);
    if (removeAt === -1) {
      snap('没找到要删除的值 ' + removeValue + '，链表不变', 3, {});
    } else {
      snap('找到要删除的结点 ' + removeValue + '，让前驱直接指向它的后继', 3, (function () {
        var m = {};
        m[removeAt] = '待删';
        return m;
      })());
      list.splice(removeAt, 1);
      snap('删除完成，链表长度变为 ' + list.length, 3, {});
    }

    snap('遍历结束：' + list.join(' → '), 3, {});

    return {
      kind: 'cells',
      name: '链表 · 插入与删除',
      idea: '链表靠指针串联，插入和删除只改相邻两个指针，不需要搬移元素。',
      complexity: '查找 O(n) · 插入/删除 O(1)（已知前驱时）',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 4. 二分查找 ---------- */

  function binarySearchFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '2 5 8 12 16 23 38 56', { max: 12 }).sort(function (a, b) { return a - b; });
    if (values.length < 3) values = [2, 5, 8, 12, 16, 23, 38, 56];
    var target = clampInt(p.target, 1, 99, values[Math.floor(values.length / 2)]);

    var lines = [
      'lo ← 0; hi ← n-1',
      'while lo ≤ hi',
      '  mid ← (lo + hi) / 2',
      '  if a[mid] = target then 返回 mid',
      '  else if a[mid] < target then lo ← mid+1',
      '  else hi ← mid-1'
    ];
    var frames = [];
    var lo = 0;
    var hi = values.length - 1;

    function snap(note, line, mid, found) {
      frames.push(F([
        R('数组', values.map(function (v, k) {
          var cls = '';
          if (mid === k) cls = found ? 'is-found' : 'is-compare';
          if (k < lo || k > hi) cls = cls || 'is-done';
          var mark = '';
          if (k === lo) mark = 'lo';
          if (k === mid) mark = mark ? mark + '/mid' : 'mid';
          if (k === hi) mark = mark ? mark + '/hi' : 'hi';
          return C(v, cls, mark);
        }))
      ], note, line, '区间 [' + lo + ', ' + hi + ']'));
    }

    snap('在有序数组中查找 ' + target + '，当前区间 [0, ' + hi + ']', 0, -1, false);

    var found = -1;
    var guard = 0;
    while (lo <= hi && guard++ < 30) {
      var mid = Math.floor((lo + hi) / 2);
      snap('取中点 mid = ' + mid + '，a[' + mid + '] = ' + values[mid], 2, mid, false);
      if (values[mid] === target) {
        snap('a[' + mid + '] = ' + target + '，找到目标，返回下标 ' + mid, 3, mid, true);
        found = mid;
        break;
      }
      if (values[mid] < target) {
        lo = mid + 1;
        snap('a[' + mid + '] < ' + target + '，目标在右半边，lo 移到 ' + lo, 4, mid, false);
      } else {
        hi = mid - 1;
        snap('a[' + mid + '] > ' + target + '，目标在左半边，hi 移到 ' + hi, 5, mid, false);
      }
    }

    if (found === -1) snap('区间为空，' + target + ' 不在数组中，返回 -1', 1, -1, false);

    return {
      kind: 'cells',
      name: '二分查找',
      idea: '每次把查找区间砍掉一半，用中点与目标比较决定往哪边继续。',
      complexity: '时间 O(log n) · 空间 O(1)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 5. 双指针：有序数组两数之和 ---------- */

  function twoPointersFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '1 3 4 6 8 11', { max: 12 }).sort(function (a, b) { return a - b; });
    if (values.length < 3) values = [1, 3, 4, 6, 8, 11];
    var target = clampInt(p.target, 2, 198, 10);

    var lines = [
      'l ← 0; r ← n-1',
      'while l < r',
      '  sum ← a[l] + a[r]',
      '  if sum = target then 找到',
      '  else if sum < target then l ← l+1',
      '  else r ← r-1'
    ];
    var frames = [];
    var l = 0;
    var r = values.length - 1;

    function snap(note, line, found) {
      frames.push(F([
        R('数组', values.map(function (v, k) {
          var cls = '';
          if (k === l || k === r) cls = found ? 'is-found' : 'is-compare';
          var mark = '';
          if (k === l) mark = 'l';
          if (k === r) mark = mark ? 'l/r' : 'r';
          return C(v, cls, mark);
        }))
      ], note, line, 'a[l]+a[r] = ' + values[l] + ' + ' + values[r] + ' = ' + (values[l] + values[r])));
    }

    snap('左右指针分别指向两端，要在有序数组里找和为 ' + target + ' 的两个数', 0, false);

    var guard = 0;
    while (l < r && guard++ < 30) {
      var sum = values[l] + values[r];
      snap('计算 a[' + l + '] + a[' + r + '] = ' + sum, 2, false);
      if (sum === target) {
        snap('和正好等于 ' + target + '，找到 a[' + l + '] 与 a[' + r + ']', 3, true);
        return {
          kind: 'cells',
          name: '双指针 · 两数之和',
          idea: '数组有序时，两端指针根据和的大小单向移动，避免两层循环。',
          complexity: '时间 O(n) · 空间 O(1)',
          lines: lines,
          frames: frames
        };
      }
      if (sum < target) {
        l++;
        snap('和太小，左指针右移一位，让和变大', 4, false);
      } else {
        r--;
        snap('和太大，右指针左移一位，让和变小', 5, false);
      }
    }

    snap('两指针相遇，没有和为 ' + target + ' 的组合', 1, false);

    return {
      kind: 'cells',
      name: '双指针 · 两数之和',
      idea: '数组有序时，两端指针根据和的大小单向移动，避免两层循环。',
      complexity: '时间 O(n) · 空间 O(1)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 6. 前缀和 ---------- */

  function prefixSumFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '3 1 4 1 5 9', { max: 12, min: -99 });
    if (values.length < 3) values = [3, 1, 4, 1, 5, 9];
    var n = values.length;
    var l = clampInt(p.l, 1, n, 2);
    var r = clampInt(p.r, l, n, Math.min(n, 5));

    var lines = [
      'pre[0] ← 0',
      'for i ← 1 to n: pre[i] ← pre[i-1] + a[i-1]',
      '区间和(l, r) = pre[r] - pre[l-1]'
    ];
    var frames = [];
    var pre = [0];

    function snap(note, line, markL, markR) {
      frames.push(F([
        R('原数组', values.map(function (v, k) {
          var active = (markL !== undefined && markR !== undefined && k >= markL - 1 && k <= markR - 1);
          return C(v, active ? 'is-compare' : '', '');
        })),
        R('前缀和', pre.map(function (v, k) {
          var mark = '';
          if (k === markL - 1) mark = 'l-1';
          if (k === markR) mark = 'r';
          return C(v, (k === markL - 1 || k === markR) ? 'is-compare' : '', mark);
        }))
      ], note, line, 'pre 长度 ' + pre.length));
    }

    snap('先算前缀和：pre[0] = 0', 0);

    for (var i = 1; i <= n; i++) {
      pre[i] = pre[i - 1] + values[i - 1];
      snap('pre[' + i + '] = pre[' + (i - 1) + '] + a[' + (i - 1) + '] = ' + pre[i], 1);
    }

    snap('现在回答区间 [' + l + ', ' + r + '] 的和', 2, l, r);

    var sum = pre[r] - pre[l - 1];
    snap('直接相减：pre[' + r + '] - pre[' + (l - 1) + '] = ' + pre[r] + ' - ' + pre[l - 1] + ' = ' + sum + '，不用重新累加', 2, l, r);

    return {
      kind: 'cells',
      name: '前缀和 · 区间查询',
      idea: '预处理出前 i 项之和，任意区间和 = 两个前缀和相减，查询 O(1)。',
      complexity: '预处理 O(n) · 单次查询 O(1) · 空间 O(n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 7. 单调栈：下一个更大元素 ---------- */

  function monotonicStackFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '2 1 4 3 5', { max: 10, min: -99 });
    if (values.length < 3) values = [2, 1, 4, 3, 5];
    var n = values.length;

    var lines = [
      'for i ← 0 to n-1:',
      '  while 栈非空 and a[栈顶] < a[i]:',
      '    ans[栈顶] ← a[i]; pop()',
      '  push(i)',
      '// 栈内下标对应的值单调不增'
    ];
    var frames = [];
    var stack = [];
    var ans = values.map(function () { return null; });

    function snap(note, line, current) {
      frames.push(F([
        R('数组', values.map(function (v, k) {
          var cls = '';
          if (k === current) cls = 'is-compare';
          else if (ans[k] !== null) cls = 'is-found';
          var mark = '';
          if (stack.indexOf(k) !== -1) mark = '在栈中';
          return C(v, cls, mark);
        })),
        R('栈（下标）', stack.map(function (k) { return C(k, '', ''); })),
        R('答案', ans.map(function (v) { return C(v === null ? '-' : v, v === null ? '' : 'is-found', ''); }))
      ], note, line, '栈深 ' + stack.length));
    }

    snap('找每个元素右边第一个更大的数；栈里存下标', 0, -1);

    for (var i = 0; i < n; i++) {
      while (stack.length && values[stack[stack.length - 1]] < values[i]) {
        var top = stack.pop();
        ans[top] = values[i];
        snap('a[' + i + '] = ' + values[i] + ' 比栈顶 a[' + top + '] = ' + values[top] + ' 大，' +
          '所以 a[' + top + '] 的下一个更大元素是 ' + values[i] + '，弹栈', 2, i);
      }
      stack.push(i);
      snap('把下标 ' + i + '（值 ' + values[i] + '）压栈', 3, i);
    }

    snap('扫描结束，栈里剩下的元素右边都没有更大的数', 4, -1);

    return {
      kind: 'cells',
      name: '单调栈 · 下一个更大元素',
      idea: '栈里维护一个从底到顶递减的下标序列，遇到更大的数就弹栈结算答案。',
      complexity: '时间 O(n)（每个下标进出栈各一次） · 空间 O(n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 8. 哈希表：拉链法 ---------- */

  function hashFrames(p) {
    p = p || {};
    var keys = A.parseNumbers(p.keys || '15 11 27 8 22 19', { max: 8 });
    if (keys.length < 3) keys = [15, 11, 27, 8, 22, 19];
    var size = clampInt(p.size, 3, 11, 7);

    var lines = [
      'h ← key mod size',
      'if bucket[h] 为空: 直接放入',
      'else: 追加到该桶的链尾（拉链法处理冲突）'
    ];
    var frames = [];
    var buckets = [];
    for (var b = 0; b < size; b++) buckets.push([]);

    function snap(note, line, active) {
      frames.push(F(buckets.map(function (chain, idx) {
        return R('桶 ' + idx, chain.map(function (v) {
          return C(v, active === idx ? 'is-compare' : '', '');
        }), true);
      }), note, line, '共 ' + size + ' 个桶'));
    }

    snap('空表：' + size + ' 个桶，准备插入 ' + keys.length + ' 个关键字', 0, -1);

    for (var i = 0; i < keys.length; i++) {
      var key = keys[i];
      var h = key % size;
      if (!buckets[h].length) {
        buckets[h].push(key);
        snap(key + ' mod ' + size + ' = ' + h + '，桶 ' + h + ' 是空的，直接放入', 1, h);
      } else {
        buckets[h].push(key);
        snap(key + ' mod ' + size + ' = ' + h + '，桶 ' + h + ' 已有元素，追加到链尾（冲突处理）', 2, h);
      }
    }

    var maxChain = 0;
    buckets.forEach(function (c) { maxChain = Math.max(maxChain, c.length); });
    snap('插入完成，最长的一条链有 ' + maxChain + ' 个元素', 0, -1);

    return {
      kind: 'cells',
      name: '哈希表 · 拉链法',
      idea: '先用 key mod size 算桶号，冲突时把同桶元素挂在一条链上。',
      complexity: '平均 O(1) · 最坏 O(n)（全部冲突到同一个桶）',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 9. 堆：插入上浮与删除下沉 ---------- */

  function heapFrames(p) {
    p = p || {};
    var values = A.parseNumbers(p.values || '5 3 8 1 9 2', { max: 9, min: -99 });
    if (values.length < 3) values = [5, 3, 8, 1, 9, 2];

    var lines = [
      '插入：放到数组末尾，然后不断与父结点比较上浮',
      '父下标 = (i - 1) / 2',
      '删除堆顶：末尾元素移到根，再与较小的孩子交换下沉'
    ];
    var frames = [];
    var heap = [];

    function snap(note, line, current, parent, child) {
      frames.push(F([
        R('堆（数组）', heap.map(function (v, k) {
          var cls = '';
          if (k === current) cls = 'is-compare';
          else if (k === parent) cls = 'is-pivot';
          else if (k === child) cls = 'is-swap';
          return C(v, cls, k === 0 ? '根' : '');
        }))
      ], note, line, 'size = ' + heap.length));
    }

    snap('空堆，依次插入 ' + values.join('、'), 0, -1, -1, -1);

    for (var i = 0; i < values.length; i++) {
      heap.push(values[i]);
      var idx = heap.length - 1;
      snap('把 ' + values[i] + ' 放到数组末尾（下标 ' + idx + '）', 0, idx, -1, -1);
      while (idx > 0) {
        var par = Math.floor((idx - 1) / 2);
        if (heap[par] <= heap[idx]) break;
        snap('子结点 ' + heap[idx] + ' 比父结点 ' + heap[par] + ' 小，交换（上浮）', 1, idx, par, -1);
        var t = heap[par];
        heap[par] = heap[idx];
        heap[idx] = t;
        idx = par;
      }
    }

    snap('堆已建好，堆顶是最小值 ' + heap[0], 0, -1, -1, -1);

    if (heap.length > 1) {
      var last = heap.pop();
      var top = heap[0];
      heap[0] = last;
      snap('删除堆顶 ' + top + '：把末尾的 ' + last + ' 移到根，准备下沉', 2, 0, -1, -1);

      var i2 = 0;
      var guard = 0;
      while (guard++ < 20) {
        var left = i2 * 2 + 1;
        var right = left + 1;
        var small = i2;
        if (left < heap.length && heap[left] < heap[small]) small = left;
        if (right < heap.length && heap[right] < heap[small]) small = right;
        if (small === i2) break;
        snap('父结点 ' + heap[i2] + ' 比孩子 ' + heap[small] + ' 大，交换（下沉）', 2, i2, -1, small);
        var tmp = heap[i2];
        heap[i2] = heap[small];
        heap[small] = tmp;
        i2 = small;
      }
      snap('下沉结束，新堆顶是 ' + heap[0], 2, -1, -1, -1);
    }

    return {
      kind: 'cells',
      name: '堆 · 插入与删除',
      idea: '用数组存完全二叉树，插入从上往下沉不破坏堆序，删除堆顶后让末尾元素下沉。',
      complexity: '插入 O(log n) · 删除堆顶 O(log n) · 取最值 O(1)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 10. 并查集 ---------- */

  function unionFindFrames(p) {
    p = p || {};
    var rawText = String(p.pairs || '1-2 3-4 2-3 5-6').slice(0, 200);
    var raw = rawText.match(/\d+\s*-\s*\d+/g) || [];
    var pairs = [];
    var maxNode = 6;
    raw.slice(0, 6).forEach(function (s) {
      var m = s.split('-');
      var a = parseInt(m[0], 10);
      var b = parseInt(m[1], 10);
      if (!isFinite(a) || !isFinite(b)) return;
      pairs.push([a, b]);
      maxNode = Math.max(maxNode, a, b);
    });
    if (!pairs.length) pairs = [[1, 2], [3, 4], [2, 3], [5, 6]];
    maxNode = Math.min(maxNode, 12);

    var lines = [
      'find(x): while parent[x] ≠ x: x ← parent[x]',
      'find 时把路径上的点直接挂到根（路径压缩）',
      'union(a, b): parent[find(a)] ← find(b)'
    ];
    var frames = [];
    var parent = [];
    for (var i = 0; i <= maxNode; i++) parent.push(i);

    function snap(note, line, active) {
      frames.push(F([
        R('parent', parent.slice(1).map(function (v, k) {
          var node = k + 1;
          var mark = parent[node] === node ? '根' : '';
          return C(v, active === node ? 'is-compare' : '', mark);
        }))
      ], note, line, '结点 1..' + maxNode));
    }

    function find(x, trace) {
      var path = [];
      var cur = x;
      var guard = 0;
      while (parent[cur] !== cur && guard++ < 30) {
        path.push(cur);
        cur = parent[cur];
      }
      if (trace) path.forEach(function (n) { parent[n] = cur; });
      return cur;
    }

    snap('初始：每个结点自成一个集合，parent[i] = i', 0, -1);

    pairs.forEach(function (pair) {
      var a = pair[0];
      var b = pair[1];
      if (a > maxNode || b > maxNode) return;
      snap('处理边 ' + a + ' - ' + b + '：先找两个端点所在集合的根', 0, a);
      var ra = find(a, false);
      var rb = find(b, false);
      snap('find(' + a + ') = ' + ra + '，find(' + b + ') = ' + rb, 1, a);
      if (ra === rb) {
        snap(a + ' 和 ' + b + ' 已经在同一个集合，跳过', 2, a);
        return;
      }
      parent[ra] = rb;
      snap('合并：把根 ' + ra + ' 挂到根 ' + rb + ' 下面', 2, ra);
      find(a, true);
      snap('顺带路径压缩：把路径上的点直接挂到根 ' + rb, 1, a);
    });

    var groups = {};
    for (var k = 1; k <= maxNode; k++) groups[find(k, false)] = true;
    snap('处理完毕，共 ' + Object.keys(groups).length + ' 个连通块', 2, -1);

    return {
      kind: 'cells',
      name: '并查集 · 合并与路径压缩',
      idea: '每个集合用一棵树表示，只关心根是谁；查根时顺便把路径压平。',
      complexity: '近似 O(1)（路径压缩 + 按秩合并） · 空间 O(n)',
      lines: lines,
      frames: frames
    };
  }

  /* ---------- 注册模块 ---------- */

  var MODULES = [
    {
      key: 'stack',
      name: '栈',
      desc: '括号匹配：后进先出',
      params: [{ key: 'text', label: '括号序列', value: '([{}])' }],
      algos: [{ key: 'stack', name: '括号匹配' }]
    },
    {
      key: 'queue',
      name: '队列',
      desc: '入队出队：先进先出',
      params: [{ key: 'ops', label: '操作序列（- 表示出队）', value: '1 2 3 - - 4 -' }],
      algos: [{ key: 'queue', name: '基本操作' }]
    },
    {
      key: 'list',
      name: '链表',
      desc: '指针改向，不搬元素',
      params: [
        { key: 'values', label: '初始结点', value: '3 7 9 12' },
        { key: 'insert', label: '插入的值', value: '5' },
        { key: 'pos', label: '插入位置', value: '2' },
        { key: 'remove', label: '删除的值', value: '9' }
      ],
      algos: [{ key: 'list', name: '插入与删除' }]
    },
    {
      key: 'binary-search',
      name: '二分查找',
      desc: '每次砍掉一半区间',
      params: [
        { key: 'values', label: '有序数组', value: '2 5 8 12 16 23 38 56' },
        { key: 'target', label: '查找目标', value: '23' }
      ],
      algos: [{ key: 'binary-search', name: '二分查找' }]
    },
    {
      key: 'two-pointers',
      name: '双指针',
      desc: '有序数组两数之和',
      params: [
        { key: 'values', label: '有序数组', value: '1 3 4 6 8 11' },
        { key: 'target', label: '目标和', value: '10' }
      ],
      algos: [{ key: 'two-pointers', name: '两数之和' }]
    },
    {
      key: 'prefix-sum',
      name: '前缀和',
      desc: 'O(1) 回答区间和',
      params: [
        { key: 'values', label: '数组', value: '3 1 4 1 5 9' },
        { key: 'l', label: '区间左端 l', value: '2' },
        { key: 'r', label: '区间右端 r', value: '5' }
      ],
      algos: [{ key: 'prefix-sum', name: '区间查询' }]
    },
    {
      key: 'monotonic-stack',
      name: '单调栈',
      desc: '下一个更大元素',
      params: [{ key: 'values', label: '数组', value: '2 1 4 3 5' }],
      algos: [{ key: 'monotonic-stack', name: '下一个更大元素' }]
    },
    {
      key: 'hash',
      name: '哈希表',
      desc: '拉链法处理冲突',
      params: [
        { key: 'keys', label: '关键字', value: '15 11 27 8 22 19' },
        { key: 'size', label: '桶数量', value: '7' }
      ],
      algos: [{ key: 'hash', name: '拉链法' }]
    },
    {
      key: 'heap',
      name: '堆',
      desc: '上浮与下沉',
      params: [{ key: 'values', label: '插入序列', value: '5 3 8 1 9 2' }],
      algos: [{ key: 'heap', name: '插入与删除' }]
    },
    {
      key: 'union-find',
      name: '并查集',
      desc: '合并与路径压缩',
      params: [{ key: 'pairs', label: '合并的边（如 1-2 3-4）', value: '1-2 3-4 2-3 5-6' }],
      algos: [{ key: 'union-find', name: '合并与路径压缩' }]
    }
  ];

  MODULES.forEach(function (m) { A.MODULES.push(m); });

  A.EXTRA = {
    stack: stackFrames,
    queue: queueFrames,
    list: listFrames,
    'binary-search': binarySearchFrames,
    'two-pointers': twoPointersFrames,
    'prefix-sum': prefixSumFrames,
    'monotonic-stack': monotonicStackFrames,
    hash: hashFrames,
    heap: heapFrames,
    'union-find': unionFindFrames
  };
});
