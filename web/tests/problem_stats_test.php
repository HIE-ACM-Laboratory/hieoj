<?php
/**
 * 题目提交统计口径的离线测试：不需要数据库。
 *
 * 所有页面必须读取同一个缓存桶内的统一快照，同一道题在同一时刻的数字
 * 不能因为页面各自缓存而不同。统计快照来自 solution 表，口径统一排除
 * 进行中的 contest_type & 16 比赛题目。
 *
 * 运行：php web/tests/problem_stats_test.php
 */

$GLOBALS['problem_stats_queries'] = array();
$GLOBALS['problem_stats_fail_solution_query'] = false;
$GLOBALS['problem_stats_cache_sets'] = 0;
$GLOBALS['problem_stats_cache'] = array();

function pdo_query($sql) {
    $GLOBALS['problem_stats_queries'][] = $sql;
    if ($GLOBALS['problem_stats_fail_solution_query'] && stripos($sql, 'FROM solution') !== false) {
        return false;
    }
    if (stripos(ltrim($sql), 'SELECT problem_id FROM problem') === 0) {
        return array(array('problem_id' => 4219), array('problem_id' => 5000));
    }
    return array(
        array(
            'problem_id' => 4219,
            'submit' => '1848',
            'accepted' => '980',
            'users' => '850',
            'accepted_users' => '831',
        ),
    );
}

function cache_get($key) {
    return isset($GLOBALS['problem_stats_cache'][$key]) ? $GLOBALS['problem_stats_cache'][$key] : false;
}

function cache_set($key, $value, $ttl = 0) {
    $GLOBALS['problem_stats_cache_sets']++;
    $GLOBALS['problem_stats_cache'][$key] = $value;
    return true;
}

require_once(dirname(__FILE__).'/../include/problem_stats.inc.php');
require_once(dirname(__FILE__).'/../include/knowledge_graph.inc.php');

function expect_equal($actual, $expected, $message) {
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: $message\nExpected: ".var_export($expected, true)."\nActual:   ".var_export($actual, true)."\n");
        exit(1);
    }
}

$expectedStats = array('submit'=>1848, 'accepted'=>980, 'users'=>850, 'accepted_users'=>831);

// 聚合失败必须和“没有提交”区分开，且失败结果不能写入共享快照缓存。
$GLOBALS['problem_stats_fail_solution_query'] = true;
$GLOBALS['problem_stats_cache_sets'] = 0;
expect_equal(kg_problem_stats_map(), array(), '聚合查询失败时知识地图不返回全 0 统计');
expect_equal($GLOBALS['problem_stats_cache_sets'], 0, '聚合查询失败时不写共享统计快照');
expect_equal(count($GLOBALS['problem_stats_queries']), 2, '失败前只读取题号并尝试聚合一次');
expect_equal(oj_problem_stats(4219), false, '聚合查询失败时单题统计返回 false');
expect_equal($GLOBALS['problem_stats_cache_sets'], 0, '失败结果不会缓存成全 0');
$GLOBALS['problem_stats_fail_solution_query'] = false;

// 成功读取后所有页面共享同一份快照。
$GLOBALS['problem_stats_queries'] = array();
$GLOBALS['problem_stats_cache_sets'] = 0;
$stats = oj_problem_stats(4219);
expect_equal($stats, $expectedStats, '单题统计返回整数且与统计页口径一致');
expect_equal($GLOBALS['problem_stats_cache_sets'], 1, '成功统计写入共享快照缓存');
expect_equal(count($GLOBALS['problem_stats_queries']), 2, '首次成功只读取题号并聚合一次');
expect_equal(strpos($GLOBALS['problem_stats_queries'][0], 'SELECT problem_id FROM problem') !== false, true, '先读取全部题号构造快照');
expect_equal(strpos($GLOBALS['problem_stats_queries'][1], 'FROM solution s WHERE s.problem_id>0') !== false, true, '统计直接汇总 solution 表');
expect_equal(strpos($GLOBALS['problem_stats_queries'][1], 'contest_type & 16') !== false, true, '统计排除进行中的 contest_type & 16 比赛题目');

$keys = array_keys($GLOBALS['problem_stats_cache']);
expect_equal(count($keys), 1, '一个缓存桶只保存一份全站统计快照');
expect_equal(strpos($keys[0], '_'.oj_problem_stats_cache_bucket()) !== false, true, '统计快照缓存键包含统一缓存桶');

$GLOBALS['problem_stats_queries'] = array();
$GLOBALS['problem_stats_cache_sets'] = 0;
$batch = oj_problem_stats_for_ids(array(4219, 0, -1, 'bad', 4219, 5000));
expect_equal(array_keys($batch), array(4219, 5000), '批量统计按题号去重并忽略非法值');
expect_equal($batch[4219], $expectedStats, '批量统计保留已有题目数据');
expect_equal($batch[5000], array('submit'=>0, 'accepted'=>0, 'users'=>0, 'accepted_users'=>0), '没有提交的题目返回全 0');
expect_equal(count($GLOBALS['problem_stats_queries']), 0, '同一缓存桶内批量查询复用共享快照');
expect_equal($GLOBALS['problem_stats_cache_sets'], 0, '复用快照不重复写缓存');

expect_equal(oj_problem_stats(0), array('submit'=>0, 'accepted'=>0, 'users'=>0, 'accepted_users'=>0), '非法题号返回全 0 且不查询数据库');
expect_equal(oj_problem_stats_for_ids(array()), array(), '空题号列表直接返回空数组');
expect_equal(count($GLOBALS['problem_stats_queries']), 0, '非法题号和空列表不产生查询');

expect_equal(kg_problem_stats_map(), $GLOBALS['problem_stats_cache'][$keys[0]], '知识地图复用同一份统计快照');
expect_equal(count($GLOBALS['problem_stats_queries']), 0, '知识地图不再单独查询统计');

$problemSource = file_get_contents(dirname(__FILE__).'/../problem.php');
$submitSource = file_get_contents(dirname(__FILE__).'/../submitpage.php');
$statusSource = file_get_contents(dirname(__FILE__).'/../problemstatus.php');
$problemsetSource = file_get_contents(dirname(__FILE__).'/../problemset.php');
$userinfoSource = file_get_contents(dirname(__FILE__).'/../userinfo.php');
$knowledgeSource = file_get_contents(dirname(__FILE__).'/../include/knowledge_graph.inc.php');
$adminSource = file_get_contents(dirname(__FILE__).'/../admin/problem_list.php');
$adventureRouteSource = file_get_contents(dirname(__FILE__).'/../include/adventure_route.inc.php');
$adventureSource = file_get_contents(dirname(__FILE__).'/../include/adventure.inc.php');
$cacheStartSource = file_get_contents(dirname(__FILE__).'/../include/cache_start.php');
$cacheEndSource = file_get_contents(dirname(__FILE__).'/../include/cache_end.php');
expect_equal(strpos($problemSource, 'oj_problem_stats($id)') !== false, true, '题目页使用实时统计');
expect_equal(strpos($problemSource, '$OJ_CACHE_ALIGN_PROBLEM_STATS = true') !== false, true, '题目页缓存对齐统计桶');
expect_equal(strpos($submitSource, 'oj_problem_stats($problem_id)') !== false, true, '提交页使用实时统计');
expect_equal(strpos($statusSource, 'oj_problem_stats($id)') !== false, true, '统计页使用同一实时统计入口');
expect_equal(strpos($statusSource, '$OJ_CACHE_ALIGN_PROBLEM_STATS = true') !== false, true, '统计页缓存对齐统计桶');
expect_equal(strpos($problemsetSource, 'oj_problem_stats_for_ids(array_keys($page_problem_ids))') !== false, true, '题库列表使用实时统计');
expect_equal(strpos($userinfoSource, '$OJ_CACHE_ALIGN_PROBLEM_STATS = true') !== false, true, '个人画像页缓存对齐统计桶');
expect_equal(strpos($knowledgeSource, 'oj_problem_stats_snapshot') !== false, true, '知识地图使用统一统计快照');
expect_equal(strpos($knowledgeSource, 'kg_problem_stats_v1') === false, true, '知识地图不再保留独立统计缓存');
expect_equal(strpos($adminSource, 'oj_problem_stats_for_ids') !== false, true, '管理题目列表使用实时统计');
expect_equal(strpos($adventureRouteSource, 'oj_problem_stats_for_ids') !== false, true, '冒险路线使用实时统计');
expect_equal(strpos($adventureSource, 'p.accepted,p.submit') === false, true, '冒险公开题清单不再读取题表旧统计字段');
expect_equal(strpos($cacheStartSource, 'oj_problem_stats_cache_bucket') !== false, true, '页面缓存按统计桶失效');
expect_equal(strpos($cacheEndSource, 'cache_store_key') !== false, true, 'Memcache 页面缓存使用统计桶键');
expect_equal(strpos($cacheEndSource, 'OJ_PROBLEM_STATS_SNAPSHOT_FAILED') !== false, true, '统计快照失败时不写入页面缓存');

echo "PASS: problem statistics share one live solution snapshot per cache bucket\n";
