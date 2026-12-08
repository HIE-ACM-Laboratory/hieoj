<?php
/**
 * 算法可视化实验室（/viz/）与题库的桥接。
 *
 * 设计取舍：
 * - 映射表写在文件里，不做数据库迁移，现有库升级时只需替换文件；
 * - 题目先经 knowledge_node 的标签/分类映射到知识点 slug，再决定用本地动画还是外链；
 * - 本地动画优先，没有本地模块的知识点回退到 VisuAlgo 对应页面（新标签打开）。
 *
 * 新增本地动画：在 viz_local_modules() 里加一项，并把知识点 slug 加进 viz_slug_to_key()。
 * 新增外链：在 viz_visualgo_paths() 里加一项，路径要先确认能用。
 */

/* ---------- 本地动画模块（对应 web/viz/ 里的 module） ---------- */
function viz_local_modules()
{
    return array(
        'sorting' => array(
            'module' => 'sorting',
            'algo'   => 'bubble',
            'title'  => '排序动画',
            'desc'   => '冒泡 / 选择 / 插入 / 快速排序，可单步对照伪代码',
        ),
        'bst' => array(
            'module' => 'bst',
            'algo'   => 'bst',
            'title'  => '二叉搜索树动画',
            'desc'   => '插入建树与查找路径，含命中与未命中两种结果',
        ),
        'graph' => array(
            'module' => 'graph',
            'algo'   => 'bfs',
            'title'  => '图遍历动画',
            'desc'   => 'BFS 队列扩散与 DFS 递归调用栈',
        ),
        'stack' => array(
            'module' => 'stack',
            'algo'   => 'stack',
            'title'  => '栈动画',
            'desc'   => '括号匹配：压栈、出栈与配对',
        ),
        'queue' => array(
            'module' => 'queue',
            'algo'   => 'queue',
            'title'  => '队列动画',
            'desc'   => '入队与出队，先进先出',
        ),
        'list' => array(
            'module' => 'list',
            'algo'   => 'list',
            'title'  => '链表动画',
            'desc'   => '指针改向完成插入与删除',
        ),
        'binary-search' => array(
            'module' => 'binary-search',
            'algo'   => 'binary-search',
            'title'  => '二分查找动画',
            'desc'   => '区间折半，看 lo / mid / hi 收缩',
        ),
        'two-pointers' => array(
            'module' => 'two-pointers',
            'algo'   => 'two-pointers',
            'title'  => '双指针动画',
            'desc'   => '有序数组两数之和',
        ),
        'prefix-sum' => array(
            'module' => 'prefix-sum',
            'algo'   => 'prefix-sum',
            'title'  => '前缀和动画',
            'desc'   => '预处理前缀和，O(1) 回答区间和',
        ),
        'monotonic-stack' => array(
            'module' => 'monotonic-stack',
            'algo'   => 'monotonic-stack',
            'title'  => '单调栈动画',
            'desc'   => '下一个更大元素',
        ),
        'hash' => array(
            'module' => 'hash',
            'algo'   => 'hash',
            'title'  => '哈希表动画',
            'desc'   => '拉链法处理冲突',
        ),
        'heap' => array(
            'module' => 'heap',
            'algo'   => 'heap',
            'title'  => '堆动画',
            'desc'   => '插入上浮与删除下沉',
        ),
        'union-find' => array(
            'module' => 'union-find',
            'algo'   => 'union-find',
            'title'  => '并查集动画',
            'desc'   => '合并集合与路径压缩',
        ),
        'kmp' => array(
            'module' => 'kmp',
            'algo'   => 'kmp',
            'title'  => 'KMP 动画',
            'desc'   => 'next 数组求法与失配回退',
        ),
        'monotonic-queue' => array(
            'module' => 'monotonic-queue',
            'algo'   => 'monotonic-queue',
            'title'  => '单调队列动画',
            'desc'   => '滑动窗口最大值',
        ),
        'knapsack' => array(
            'module' => 'knapsack',
            'algo'   => 'knapsack',
            'title'  => 'DP 填表动画',
            'desc'   => '0-1 背包逐格填表',
        ),
        'convex-hull' => array(
            'module' => 'convex-hull',
            'algo'   => 'convex-hull',
            'title'  => '凸包动画',
            'desc'   => 'Andrew 单调链求凸包',
        ),
        'tree-traversal' => array(
            'module' => 'tree-traversal',
            'algo'   => 'inorder',
            'title'  => '树的遍历',
            'desc'   => '前序 / 中序 / 后序 / 层序',
        ),
        'avl' => array(
            'module' => 'avl',
            'algo'   => 'avl',
            'title'  => 'AVL 旋转',
            'desc'   => '失衡判断与旋转',
        ),
        'dijkstra' => array(
            'module' => 'dijkstra',
            'algo'   => 'dijkstra',
            'title'  => '最短路 Dijkstra',
            'desc'   => '按距离从小到大松弛',
        ),
        'topo' => array(
            'module' => 'topo',
            'algo'   => 'topo',
            'title'  => '拓扑排序',
            'desc'   => '入度为 0 的推进',
        ),
    );
}

/* ---------- 知识点 slug → 本地模块 ---------- */
function viz_slug_to_keys()
{
    return array(
        'sorting'          => array('sorting'),
        'tree'             => array('bst', 'tree-traversal', 'avl'),
        'graph'            => array('graph', 'dijkstra', 'topo'),
        'search'           => array('graph'),
        'stack'            => array('stack'),
        'queue'            => array('queue'),
        'linked-list'      => array('list'),
        'linear-list'      => array('list'),
        'hash-table'       => array('hash'),
        'heap'             => array('heap'),
        'union-find'       => array('union-find'),
        'monotonic-stack'  => array('monotonic-stack'),
        'monotonic-queue'  => array('monotonic-queue'),
        'binary-search'    => array('binary-search'),
        'prefix-sum'       => array('prefix-sum'),
        'two-pointers'     => array('two-pointers'),
        'string-matching'  => array('kmp'),
        'kmp'              => array('kmp'),
        'dynamic-programming' => array('knapsack'),
        'knapsack'         => array('knapsack'),
        'computational-geometry' => array('convex-hull'),
        'convex-hull'      => array('convex-hull'),
    );
}

/* ---------- 知识点 slug → VisuAlgo 路径（仅收录已确认可访问的） ---------- */
function viz_visualgo_paths()
{
    return array(
        'sorting'                => array('/zh/sorting', 'VisuAlgo 排序'),
        'stack'                  => array('/zh/list?mode=Stack', 'VisuAlgo 栈'),
        'queue'                  => array('/zh/list?mode=Queue', 'VisuAlgo 队列'),
        'linked-list'            => array('/zh/list', 'VisuAlgo 链表'),
        'linear-list'            => array('/zh/list', 'VisuAlgo 链表'),
        'hash-table'             => array('/zh/hashtable', 'VisuAlgo 哈希表'),
        'heap'                   => array('/zh/heap', 'VisuAlgo 堆'),
        'tree'                   => array('/zh/bst', 'VisuAlgo 二叉搜索树'),
        'graph'                  => array('/zh/graphds', 'VisuAlgo 图结构'),
        'search'                 => array('/zh/dfsbfs', 'VisuAlgo 图遍历'),
        'union-find'             => array('/zh/ufds', 'VisuAlgo 并查集'),
        'recursion'              => array('/zh/recursion', 'VisuAlgo 递归'),
        'monotonic-stack'        => array('/zh/list?mode=Stack', 'VisuAlgo 栈'),
        'computational-geometry' => array('/zh/convexhull', 'VisuAlgo 凸包'),
        'advanced-data-structures' => array('/zh/segmenttree', 'VisuAlgo 线段树'),
    );
}

/**
 * 知识点标签索引：tag_text → slug 列表。
 * 与知识地图使用同一套映射（knowledge_node_tag_alias + knowledge_node_category），
 * 因此题目标签匹配规则与知识地图保持一致。
 */
function viz_tag_index()
{
    static $index = null;
    if ($index !== null) return $index;

    $cache_key = 'viz_tag_index_' . (isset($GLOBALS['OJ_NAME']) ? $GLOBALS['OJ_NAME'] : 'default');
    if (function_exists('cache_get')) {
        $cached = cache_get($cache_key);
        if (is_array($cached)) {
            $index = $cached;
            return $index;
        }
    }

    $index = array();
    if (!function_exists('kg_category_key')) {
        require_once(__DIR__ . '/knowledge_graph.inc.php');
    }
    if (!kg_schema_ready()) return $index;

    $rows = pdo_query(
        "SELECT n.slug, a.tag_text FROM knowledge_node n
         JOIN knowledge_node_tag_alias a ON a.node_id = n.id
         WHERE n.status = 1"
    );
    if ($rows) {
        foreach ($rows as $row) {
            $tag = trim($row['tag_text']);
            if ($tag === '') continue;
            $index[$tag][] = $row['slug'];
        }
    }

    $rows = pdo_query(
        "SELECT n.slug, c.`content-1`, c.`content-2` FROM knowledge_node n
         JOIN knowledge_node_category m ON m.node_id = n.id
         JOIN category c ON c.id = m.category_id AND c.status = 0
         WHERE n.status = 1"
    );
    if ($rows) {
        foreach ($rows as $row) {
            $tag = kg_category_key($row['content-1'], $row['content-2']);
            if ($tag === '') continue;
            $index[$tag][] = $row['slug'];
        }
    }

    // 兜底：知识点名称本身也当作标签（题目标「栈」「队列」「图」这种简单写法时仍能命中）
    $rows = pdo_query("SELECT slug, name FROM knowledge_node WHERE status = 1");
    if ($rows) {
        foreach ($rows as $row) {
            $name = trim($row['name']);
            if ($name === '') continue;
            $index[$name][] = $row['slug'];
        }
    }

    if (function_exists('cache_set') && count($index)) {
        cache_set($cache_key, $index, 60);
    }
    return $index;
}

/** 从题目的样例输入里取一行数字，给排序动画当初始数据。 */
function viz_sample_numbers($text, $limit = 12)
{
    $text = trim((string)$text);
    if ($text === '') return array();

    $lines = preg_split('/\R/', $text);
    $best  = array();

    // 常见格式有两种：「5 9 1 7 3」和第一行给个数、第二行才是数据，所以看前两行。
    foreach (array_slice($lines, 0, 2) as $line) {
        $numbers = array();
        // 保留负号后再过滤，避免把 -5 拆成 5 带进排序动画。
        $parts = array();
        if (preg_match_all('/-?\d+/', trim($line), $matches)) {
            $parts = $matches[0];
        }
        $line_ok = true;
        foreach ($parts as $part) {
            $value = intval($part);
            if ($value < 1 || $value > 99) {
                // 有负数/0/超大值时整行都不带入，避免只取一部分却宣称“初始状态就是输入”。
                $line_ok = false;
                continue;
            }
            $numbers[] = $value;
            if (count($numbers) >= $limit) break;
        }
        if (!$line_ok) continue;
        if (count($numbers) >= 2) return $numbers;
        if (count($numbers) > count($best)) $best = $numbers;
    }

    return count($best) >= 2 ? $best : array();
}

/** slug → 该知识点可用的全部动画（0 个或多个）。 */
function viz_slug_specs($slug, $problem = null)
{
    $slug = trim((string)$slug);
    if ($slug === '') return array();

    $local = viz_local_modules();
    $keyMap = viz_slug_to_keys();
    $specs = array();

    if (isset($keyMap[$slug])) {
        foreach ($keyMap[$slug] as $key) {
            if (!isset($local[$key])) continue;
            $module = $local[$key];
            $query = array(
                'module' => $module['module'],
                'algo'   => $module['algo'],
            );
            if ($module['module'] === 'sorting' && is_array($problem)) {
                $sample = viz_sample_numbers(isset($problem['sample_input']) ? $problem['sample_input'] : '');
                if (count($sample) >= 2) $query['data'] = implode(',', $sample);
            }
            if (is_array($problem) && intval($problem['problem_id']) > 0) {
                $query['back'] = intval($problem['problem_id']);
            }
            $specs[] = array(
                'kind'     => 'local',
                'key'      => $key,
                'title'    => $module['title'],
                'desc'     => $module['desc'],
                'url'      => 'viz/?' . http_build_query($query),
                'node'     => $slug,
                'has_data' => isset($query['data']),
            );
        }
    }

    // VisuAlgo 上有对应页面的，再附一个外链（与本地动画并存，作为延伸阅读）
    $paths = viz_visualgo_paths();
    if (isset($paths[$slug])) {
        $specs[] = array(
            'kind'     => 'external',
            'key'      => $slug,
            'title'    => $paths[$slug][1],
            'desc'     => '在 VisuAlgo 中查看该知识点的交互动画（外部站点）',
            'url'      => 'https://visualgo.net' . $paths[$slug][0],
            'node'     => $slug,
            'has_data' => false,
        );
    }

    return $specs;
}

/** 兼容旧调用：只取第一个动画。 */
function viz_slug_spec($slug, $problem = null)
{
    $specs = viz_slug_specs($slug, $problem);
    return count($specs) ? $specs[0] : null;
}

/** 题目行 → 可视化规格；没有匹配到知识点时返回 null。 */
function viz_problem_spec($problem)
{
    if (!is_array($problem) || empty($problem['source'])) return null;

    if (!function_exists('kg_split_problem_tags')) {
        require_once(__DIR__ . '/knowledge_graph.inc.php');
    }
    $tags = kg_split_problem_tags($problem['source']);
    if (count($tags) === 0) return null;

    $index = viz_tag_index();
    foreach ($tags as $tag) {
        if (empty($index[$tag])) continue;
        foreach ($index[$tag] as $slug) {
            $specs = viz_slug_specs($slug, $problem);
            if (!count($specs)) continue;
            $spec = $specs[0];
            // 有多个动画时先到选择页，让用户挑一个；只有一个时直接进动画
            if (count($specs) > 1) {
                $problemId = intval($problem['problem_id']);
                $spec['url'] = 'viz.php?slug=' . urlencode($slug) . ($problemId > 0 ? '&pid=' . $problemId : '');
                $spec['title'] = '可视化讲解';
                $spec['desc'] = '这道题涉及的知识点有 ' . count($specs) . ' 个动画/延伸阅读可选';
            }
            return $spec;
        }
    }
    return null;
}
