<?php
/**
 * 题目提交统计口径的离线测试：不需要数据库。
 *
 * problem / solution 的统计必须来自同一份实时汇总，题目页、提交页、统计页、
 * 题库列表和知识地图都通过 problem_stats.inc.php 读取，避免再出现题表缓存与
 * 统计页对不上的情况。统计遵循站点口径，排除进行中的 contest_type & 16 比赛题目。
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
    if (stripos(ltrim($sql), 'SELECT problem_id FROM problem WHERE defunct') === 0) {
        return array(array('problem_id' => 4219));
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

function expect_equal($actual, $expected, $message) {
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: $message\nExpected: ".var_export($expected, true)."\nActual:   ".var_export($actual, true)."\n");
        exit(1);
    }
}

$stats = oj_problem_stats(4219);
expect_equal($stats, array('submit'=>1848, 'accepted'=>980, 'users'=>850, 'accepted_users'=>831), '单题统计返回整数且与统计页口径一致');
expect_equal(count($GLOBALS['problem_stats_queries']), 1, '单题统计只查询一次');
expect_equal(strpos($GLOBALS['problem_stats_queries'][0], 'FROM solution s WHERE s.problem_id IN (4219)') !== false, true, '统计直接汇总 solution 表');
expect_equal(strpos($GLOBALS['problem_stats_queries'][0], 'contest_type & 16') !== false, true, '统计排除进行中的 contest_type & 16 比赛题目');

$batch = oj_problem_stats_for_ids(array(4219, 0, -1, 'bad', 4219, 5000));
expect_equal(array_keys($batch), array(4219, 5000), '批量统计按题号去重并忽略非法值');
expect_equal($batch[4219], array('submit'=>1848, 'accepted'=>980, 'users'=>850, 'accepted_users'=>831), '批量统计保留已有题目数据');
expect_equal($batch[5000], array('submit'=>0, 'accepted'=>0, 'users'=>0, 'accepted_users'=>0), '没有提交的题目返回全 0');
expect_equal(strpos($GLOBALS['problem_stats_queries'][1], 'problem_id IN (4219,5000)') !== false, true, '批量统计合并为一次查询');
expect_equal(strpos($GLOBALS['problem_stats_queries'][1], 'contest_type & 16') !== false, true, '批量统计同样遵循站点口径');

expect_equal(oj_problem_stats(0), array('submit'=>0, 'accepted'=>0, 'users'=>0, 'accepted_users'=>0), '非法题号返回全 0 且不查询数据库');
expect_equal(count($GLOBALS['problem_stats_queries']), 2, '非法题号不产生查询');
expect_equal(oj_problem_stats_for_ids(array()), array(), '空题号列表直接返回空数组');

// 热路径可开启短缓存：首次查询写入，命中后不再查库；失败结果不缓存。
$GLOBALS['problem_stats_cache_sets'] = 0;
$cachedStats = oj_problem_stats(4219, 5);
expect_equal($cachedStats, array('submit'=>1848, 'accepted'=>980, 'users'=>850, 'accepted_users'=>831), '短缓存首次仍返回正确统计');
expect_equal($GLOBALS['problem_stats_cache_sets'], 1, '成功的短缓存结果写入缓存');
expect_equal(count($GLOBALS['problem_stats_queries']), 3, '短缓存首次查询一次数据库');
oj_problem_stats(4219, 5);
expect_equal(count($GLOBALS['problem_stats_queries']), 3, '短缓存命中后不再查询数据库');

$GLOBALS['problem_stats_fail_solution_query'] = true;
expect_equal(oj_problem_stats(9999, 5), false, '开启短缓存时查询失败仍返回 false');
expect_equal(count($GLOBALS['problem_stats_queries']), 4, '开启短缓存时失败场景查询一次');
expect_equal($GLOBALS['problem_stats_cache_sets'], 1, '失败结果不写入短缓存');
$GLOBALS['problem_stats_fail_solution_query'] = false;

// 聚合查询失败必须和“没有提交”区分开，否则调用方会把全 0 结果写入缓存。
$GLOBALS['problem_stats_fail_solution_query'] = true;
expect_equal(oj_problem_stats(4219), false, '聚合查询失败时单题统计返回 false');
expect_equal(oj_problem_stats_for_ids(array(4219)), false, '聚合查询失败时批量统计返回 false');
expect_equal(count($GLOBALS['problem_stats_queries']), 6, '失败场景各自只查询一次');
$GLOBALS['problem_stats_fail_solution_query'] = false;

require_once(dirname(__FILE__).'/../include/knowledge_graph.inc.php');
$GLOBALS['problem_stats_fail_solution_query'] = true;
$GLOBALS['problem_stats_cache_sets'] = 0;
expect_equal(kg_problem_stats_map(), array(), '聚合查询失败时知识地图不返回全 0 统计');
expect_equal($GLOBALS['problem_stats_cache_sets'], 0, '聚合查询失败时不写 5 分钟缓存');

$GLOBALS['problem_stats_fail_solution_query'] = false;
$statsMap = kg_problem_stats_map();
expect_equal(isset($statsMap[4219]), true, '失败后下一次请求会重新聚合并返回数据');
expect_equal($statsMap[4219], array('submit'=>1848, 'accepted'=>980, 'users'=>850, 'accepted_users'=>831), '重试成功后统计数据正确');
expect_equal($GLOBALS['problem_stats_cache_sets'], 1, '只有重试成功后才写入缓存');

$problemSource = file_get_contents(dirname(__FILE__).'/../problem.php');
$submitSource = file_get_contents(dirname(__FILE__).'/../submitpage.php');
$statusSource = file_get_contents(dirname(__FILE__).'/../problemstatus.php');
$problemsetSource = file_get_contents(dirname(__FILE__).'/../problemset.php');
$knowledgeSource = file_get_contents(dirname(__FILE__).'/../include/knowledge_graph.inc.php');
$adminSource = file_get_contents(dirname(__FILE__).'/../admin/problem_list.php');
$adventureRouteSource = file_get_contents(dirname(__FILE__).'/../include/adventure_route.inc.php');
$adventureSource = file_get_contents(dirname(__FILE__).'/../include/adventure.inc.php');
expect_equal(strpos($problemSource, 'oj_problem_stats($id)') !== false, true, '题目页使用实时统计');
expect_equal(strpos($submitSource, 'oj_problem_stats($problem_id, 5)') !== false, true, '提交页使用实时统计并开启短缓存');
expect_equal(strpos($statusSource, 'oj_problem_stats($id)') !== false, true, '统计页使用同一实时统计入口');
expect_equal(strpos($problemsetSource, 'oj_problem_stats_for_ids(array_keys($page_problem_ids), 5)') !== false, true, '题库列表使用实时统计并开启短缓存');
expect_equal(strpos($knowledgeSource, 'oj_problem_stats_for_ids') !== false, true, '知识地图使用实时统计');
expect_equal(strpos($adminSource, 'oj_problem_stats_for_ids') !== false, true, '管理题目列表使用实时统计');
expect_equal(strpos($adventureRouteSource, 'oj_problem_stats_for_ids') !== false, true, '冒险路线使用实时统计');
expect_equal(strpos($adventureSource, 'p.accepted,p.submit') === false, true, '冒险公开题清单不再读取题表旧统计字段');

echo "PASS: problem statistics share one live solution aggregate\n";
