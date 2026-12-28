<?php
/**
 * 主页「学生个人画像 + 为你推荐」的离线测试。
 *
 * 这里不连数据库：用 pdo_query 桩件喂固定数据，验证聚合、强弱判定、
 * 推荐挑选和前置门槛，确认知识地图与主页画像的领域名称、掌握度一致，
 * 并校验画像展示的题目完成百分比。
 */

$GLOBALS['kg_current_user'] = 'alice';
$GLOBALS['kg_query_log'] = array();

// 离线测试不读写真实的 APCu/文件缓存。
function cache_get($key) {
    return false;
}

function cache_set($key, $value, $ttl = 0) {
    return true;
}

function kg_nodes() {
    return array(
        array('id' => 1, 'slug' => 'basic-io', 'name' => '输入输出', 'domain' => '编程基础', 'description' => '', 'sort_order' => 10),
        array('id' => 2, 'slug' => 'loop', 'name' => '循环结构', 'domain' => '编程基础', 'description' => '', 'sort_order' => 20),
        array('id' => 3, 'slug' => 'knapsack', 'name' => '01背包', 'domain' => '动态规划', 'description' => '', 'sort_order' => 10),
        array('id' => 4, 'slug' => 'kmp', 'name' => 'KMP', 'domain' => '字符串算法', 'description' => '', 'sort_order' => 10),
    );
}

function kg_mappings() {
    return array(
        array('node_id' => 1, 'category_id' => 11, 'content-1' => 'C语言', 'content-2' => '输入输出'),
        array('node_id' => 2, 'category_id' => 12, 'content-1' => 'C语言', 'content-2' => '循环'),
        array('node_id' => 3, 'category_id' => 13, 'content-1' => 'DP', 'content-2' => '背包'),
        array('node_id' => 4, 'category_id' => 14, 'content-1' => '字符串', 'content-2' => 'KMP'),
    );
}

function kg_aliases() {
    return array(array('node_id' => 3, 'tag_text' => '动态规划'));
}

function kg_problems() {
    return array(
        array('problem_id' => 100, 'title' => '求和', 'source' => 'C语言-输入输出', 'submit' => 100, 'accepted' => 80),
        array('problem_id' => 101, 'title' => '循环累加', 'source' => 'C语言-循环', 'submit' => 100, 'accepted' => 50),
        array('problem_id' => 102, 'title' => '01背包入门', 'source' => 'DP-背包', 'submit' => 100, 'accepted' => 20),
        array('problem_id' => 103, 'title' => '完全背包', 'source' => 'DP-背包', 'submit' => 100, 'accepted' => 40),
        array('problem_id' => 104, 'title' => 'KMP 匹配', 'source' => '字符串-KMP', 'submit' => 100, 'accepted' => 60),
        array('problem_id' => 105, 'title' => '双重循环', 'source' => 'C语言-循环', 'submit' => 100, 'accepted' => 50),
    );
}

function kg_results($user) {
    if ($user === 'alice') {
        return array(
            array('problem_id' => 100, 'attempts' => 1, 'accepted' => 1, 'last_activity' => '2026-12-01 10:00:00'),
            array('problem_id' => 101, 'attempts' => 2, 'accepted' => 0, 'last_activity' => '2026-12-02 10:00:00'),
            array('problem_id' => 102, 'attempts' => 1, 'accepted' => 0, 'last_activity' => '2026-12-03 10:00:00'),
        );
    }
    if ($user === 'carol') {
        return array(
            array('problem_id' => 100, 'attempts' => 1, 'accepted' => 1, 'last_activity' => '2026-12-04 10:00:00'),
            array('problem_id' => 101, 'attempts' => 1, 'accepted' => 0, 'last_activity' => '2026-12-04 11:00:00'),
            array('problem_id' => 105, 'attempts' => 1, 'accepted' => 0, 'last_activity' => '2026-12-04 12:00:00'),
        );
    }
    return array();
}

function kg_prereq_rows() {
    return array(
        array('source_node_id' => 1, 'target_node_id' => 2),
        array('source_node_id' => 1, 'target_node_id' => 3),
        array('source_node_id' => 1, 'target_node_id' => 4),
    );
}

function kg_public_ids($user) {
    $ids = array(101, 102, 103, 104, 105);
    if ($user === 'alice') array_unshift($ids, 100);
    $rows = array();
    sort($ids);
    foreach ($ids as $id) $rows[] = array('problem_id' => $id);
    return $rows;
}

function pdo_query($sql, ...$args) {
    $flat = trim(preg_replace('/\s+/', ' ', $sql));
    $GLOBALS['kg_query_log'][] = $flat;
    $user = isset($args[0]) ? $args[0] : null;
    $GLOBALS['kg_current_user'] = $user;
    if (strpos($flat, 'information_schema.tables') !== false) return array(array(4));
    if (strpos($flat, 'FROM knowledge_node WHERE status=1') !== false) return kg_nodes();
    if (strpos($flat, 'FROM knowledge_node_category m') !== false) return kg_mappings();
    if (strpos($flat, 'FROM knowledge_node_tag_alias a') !== false) return kg_aliases();
    if (strpos($flat, "relation='prerequisite'") !== false) {
        if (!empty($GLOBALS['kg_prereq_fail'])) return false;
        return kg_prereq_rows();
    }
    if (strpos($flat, 'FROM knowledge_edge e') !== false) {
        $rows = array();
        foreach (kg_prereq_rows() as $row) $rows[] = $row + array('relation' => 'prerequisite');
        return $rows;
    }
    if (strpos($flat, 'SELECT p.problem_id FROM problem p WHERE') !== false) return kg_public_ids($user);
    if (strpos($flat, 'FROM solution WHERE user_id=? GROUP BY problem_id') !== false) return kg_results($user);
    // 题目实时统计快照：返回与题目夹具一致的提交/通过数据，避免把成功读取误当成无数据。
    if (strpos($flat, 'SELECT problem_id FROM problem') === 0) {
        $ids = array();
        foreach (kg_problems() as $problem) $ids[] = array('problem_id' => $problem['problem_id']);
        return $ids;
    }
    if (strpos($flat, 'FROM solution s WHERE s.problem_id>0') !== false) {
        $rows = array();
        foreach (kg_problems() as $problem) {
            $rows[] = array(
                'problem_id' => $problem['problem_id'],
                'submit' => $problem['submit'],
                'accepted' => $problem['accepted'],
                'users' => $problem['submit'],
                'accepted_users' => $problem['accepted'],
            );
        }
        return $rows;
    }
    if (strpos($flat, 'FROM problem WHERE defunct') !== false) return kg_problems();
    fwrite(STDERR, "UNSTUBBED QUERY: $flat\n");
    return array();
}

require_once(dirname(__FILE__).'/../include/knowledge_graph.inc.php');

$failures = 0;
function check($actual, $expected, $message) {
    global $failures;
    if ($actual !== $expected) {
        $failures++;
        fwrite(STDERR, "FAIL: $message\nExpected: ".var_export($expected, true)."\nActual:   ".var_export($actual, true)."\n");
    }
}
function check_true($value, $message) {
    global $failures;
    if (!$value) {
        $failures++;
        fwrite(STDERR, "FAIL: $message\n");
    }
}
function domain_row($profile, $name) {
    foreach ($profile['domains'] as $row) if ($row['name'] === $name) return $row;
    return null;
}

// ---------- 索引：同一个题目挂在两个知识点上只算一次 ----------
$nodeIndex = kg_index_nodes(kg_nodes());
$tagIndex = kg_index_tags(kg_mappings(), kg_aliases(), $nodeIndex['nodes'], $nodeIndex['nodeIdToSlug']);
check(count($tagIndex['tagToNodes']['动态规划']), 1, '别名也能把题目映射到知识点');
check(isset($tagIndex['tagToNodes']['DP-背包']), true, '分类映射保留两级标签');

// ---------- alice：两个领域各做过一点，都不满 3 题 ----------
$alice = kg_student_profile('alice');
check(count($alice['domains']), 3, '只出现真实存在的三个领域');
$basic = domain_row($alice, '编程基础');
check($basic['problem_count'], 3, '编程基础关联 3 道题');
check($basic['attempted'], 2, '编程基础做过 2 道');
check($basic['accepted'], 1, '编程基础通过 1 道');
check($basic['mastery'], 50, '领域掌握度是知识点掌握度的简单平均');
check($basic['completion'], 33, '领域百分比 = 做完（已通过）题数 ÷ 关联题总数');
check($basic['state'], 'thin', '样本不足 3 题记为 thin');
$dp = domain_row($alice, '动态规划');
check($dp['mastery'], 0, '动态规划还没有通过记录');
check($dp['completion'], 0, '没通过的领域百分比为 0');
check(domain_row($alice, '字符串算法')['state'], 'untouched', '没做过的领域记为 untouched');

// ---------- 同一道题挂在同领域两个知识点上，领域统计按 problem_id 去重 ----------
$dedupeSummary = kg_domain_summary(
    array(
        'a' => array('domain' => '编程基础'),
        'b' => array('domain' => '编程基础'),
    ),
    array(
        'a' => array(
            'problem_count' => 2, 'attempted_count' => 2, 'accepted_count' => 1, 'mastery' => 50,
            'problems' => array(
                array('id' => 1, 'user_status' => 'accepted'),
                array('id' => 2, 'user_status' => 'attempted'),
            ),
        ),
        'b' => array(
            'problem_count' => 2, 'attempted_count' => 2, 'accepted_count' => 1, 'mastery' => 50,
            'problems' => array(
                array('id' => 2, 'user_status' => 'attempted'),
                array('id' => 3, 'user_status' => 'unseen'),
            ),
        ),
    ),
    array('编程基础' => 2)
);
check($dedupeSummary[0]['problem_count'], 3, '同领域跨知识点重复的题目只算一次');
check($dedupeSummary[0]['attempted'], 2, '重复题目的尝试状态合并后只算一次');
check($dedupeSummary[0]['accepted'], 1, '重复题目的通过状态只算一次');
check($dedupeSummary[0]['completion'], 33, '领域完成百分比按去重后的题目计算');

check($alice['verdict']['sampled_count'], 0, '都不满 3 题时没有可判定的样本');
check($alice['verdict']['weak'], null, '样本不足时不下强弱结论');
check($alice['verdict']['drawn_count'], 2, '两个领域有做题记录，会画进雷达');
check($alice['verdict']['domain_count'], 3, '徽标分母是全部领域数');

// ---------- 推荐：落在最低掌握度的领域，新题优先，再战最后 ----------
check($alice['recommend_domain'], '动态规划', '推荐落在掌握度最低且有题的领域');
check($alice['gated'], true, '前置都满足时走门槛内的推荐');
$recIds = array_map(function ($r) { return array($r['id'], $r['status']); }, $alice['recommendations']);
check($recIds, array(array(103, 'new'), array(102, 'retry')), '先新题后再战，且排除已通过的题');

// ---------- 两张页面必须给出同一个掌握度 ----------
$graph = kg_load_graph('alice');
check($graph['governance']['mapped_problem_count'], 6, '六道题都命中了知识点');
check(count($graph['edges']), 3, '知识关系照常输出');
$firstNode = $graph['nodes'][0];
check_true(array_key_exists('viz', $firstNode), '知识节点仍然带可视化规格');
check_true(count($firstNode['tags']) > 0 || count($firstNode['aliases']) > 0, '知识节点仍然带标签映射');
foreach ($graph['domains'] as $graphDomain) {
    $profileDomain = domain_row($alice, $graphDomain['name']);
    check_true($profileDomain !== null, '知识地图的领域在画像里也存在：'.$graphDomain['name']);
    if ($profileDomain) {
        check($profileDomain['mastery'], $graphDomain['mastery'], '主页与知识地图的领域掌握度一致：'.$graphDomain['name']);
    }
}
$graphAnonymous = kg_load_graph(null);
check($graphAnonymous['authenticated'], false, '未登录访问知识地图仍然匿名');
check($graphAnonymous['domains'][0]['mastery'], null, '匿名时不给领域掌握度');

// ---------- bob：全部领域被前置门槛挡住，要有兜底 ----------
$bob = kg_student_profile('bob');
check_true(count($bob['recommendations']) > 0, '门槛挡住全部领域时不会留空白');
check($bob['gated'], false, '兜底推荐会标记为未过门槛');
check($bob['recommend_domain'], '编程基础', '兜底后落在题量最大、掌握度同样为 0 的领域');
foreach ($bob['recommendations'] as $rec) {
    check_true($rec['id'] !== 100, '非公开题不会进入推荐');
}

// ---------- 门槛本身 ----------
$prereq = array('kmp' => array('knapsack'));
check(kg_prereq_ready('kmp', $prereq, array('knapsack' => 59)), false, '前置掌握度 59 不放行');
check(kg_prereq_ready('kmp', $prereq, array('knapsack' => 60)), true, '前置掌握度 60 放行');
check(kg_prereq_ready('loop', $prereq, array()), true, '没有前置的节点直接放行');

// ---------- 排序：最多 3 道，2 新 1 再战，缺一类就用另一类补 ----------
$candidates = array();
for ($i = 1; $i <= 5; $i++) {
    $candidates[] = array('id' => $i, 'title' => 'P'.$i, 'difficulty' => 'easy', 'status' => 'new',
        'node_name' => 'n', 'node_attempted' => 0, 'last_activity' => '');
}
$picked = kg_rank_problems($candidates, 3);
check(count($picked), 3, '没有再战题时用新题补满 3 道');
$candidates[] = array('id' => 9, 'title' => 'R', 'difficulty' => 'easy', 'status' => 'retry',
    'node_name' => 'n', 'node_attempted' => 0, 'last_activity' => '');
$picked = kg_rank_problems($candidates, 3);
check(array_map(function ($r) { return $r['id']; }, $picked), array(1, 2, 9), '有再战题时保留 2 新 1 再战');

// ---------- 领域名称与顺序：与知识地图共用同一份八领域 ----------
check(kg_domain_order(), array('编程基础', '基础算法', '数据结构', '搜索', '动态规划', '数学', '字符串算法', '进阶专题'), '画像与知识地图使用同样的八个领域原名与顺序');
$ordered = kg_sort_domains(array(
    array('name' => '字符串算法'), array('name' => '编程基础'), array('name' => '动态规划'),
));
check(array_map(function ($d) { return $d['name']; }, $ordered), array('编程基础', '动态规划', '字符串算法'), '领域按站点约定排序');

// ---------- 单领域 / 并列掌握度：不下强弱结论 ----------
$carol = kg_student_profile('carol');
check($carol['verdict']['sampled_count'], 1, '单领域有足够样本');
check($carol['verdict']['weak'], null, '单领域主页不显示弱项');
check($carol['verdict']['strong'], null, '单领域主页不显示强项');

$oneDomainVerdict = kg_profile_verdict(array(
    array('name' => 'A', 'attempted' => 6, 'mastery' => 100, 'problem_count' => 6),
));
check($oneDomainVerdict['weak'], null, '单领域 100% 不标成最该练');
check($oneDomainVerdict['strong'], null, '单领域 100% 不标成最强项');
$tieVerdict = kg_profile_verdict(array(
    array('name' => 'A', 'attempted' => 5, 'mastery' => 80, 'problem_count' => 10),
    array('name' => 'B', 'attempted' => 5, 'mastery' => 80, 'problem_count' => 20),
));
check($tieVerdict['weak'], null, '并列掌握度不判定弱项');
check($tieVerdict['strong'], null, '并列掌握度不判定强项');
$distinctVerdict = kg_profile_verdict(array(
    array('name' => 'A', 'attempted' => 5, 'mastery' => 40, 'problem_count' => 10),
    array('name' => 'B', 'attempted' => 5, 'mastery' => 90, 'problem_count' => 20),
));
check($distinctVerdict['weak']['name'], 'A', '低掌握度领域是弱项');
check($distinctVerdict['strong']['name'], 'B', '高掌握度领域是强项');
$masteredVerdict = kg_profile_verdict(array(
    array('name' => 'A', 'attempted' => 5, 'mastery' => 70, 'problem_count' => 10),
    array('name' => 'B', 'attempted' => 5, 'mastery' => 90, 'problem_count' => 20),
));
check($masteredVerdict['weak'], null, '最低分达到 60% 时不标成最该练');

// ---------- 匿名访客不计算推荐，也不跑公开题/前置关系查询 ----------
$GLOBALS['kg_query_log'] = array();
$anon = kg_student_profile('alice', false);
check($anon['recommendations'], array(), '未登录访客没有推荐');
check($anon['recommend_domain'], null, '未登录访客没有推荐领域');
$anonSql = implode("\n", $GLOBALS['kg_query_log']);
check_true(strpos($anonSql, 'SELECT p.problem_id FROM problem p WHERE') === false, '未登录不查公开题');
check_true(strpos($anonSql, "relation='prerequisite'") === false, '未登录不查前置关系');

// ---------- 登录后看任何人的主页都能拿到推荐 ----------
check_true(count($carol['recommendations']) > 0, '只有再战题的领域也会给出推荐');
check(array_map(function ($r) { return $r['id']; }, $carol['recommendations']), array(101, 105), '再战名额用完后第二轮会补满');
foreach ($carol['recommendations'] as $rec) {
    check_true(in_array($rec['id'], array(101, 102, 103, 104, 105), true), '推荐只会来自公开练习题');
}

// ---------- 前置 SQL 失败：走无门槛兜底，不假称已通过 ----------
$GLOBALS['kg_prereq_fail'] = true;
$fallback = kg_student_profile('alice');
check($fallback['gated'], false, '前置关系读取失败时标记为未过门槛');
check_true(count($fallback['recommendations']) > 0, '前置关系读取失败时仍有兜底推荐');
$GLOBALS['kg_prereq_fail'] = false;

if ($failures) {
    fwrite(STDERR, "\n$failures 项失败\n");
    exit(1);
}
echo "knowledge profile: OK\n";
?>
