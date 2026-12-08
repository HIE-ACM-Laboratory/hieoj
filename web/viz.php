<?php
/**
 * 算法动画选择页：/viz.php?slug=tree&pid=1000
 *
 * 题目页点「可视化讲解」后先到这里，列出该知识点能用的全部动画，
 * 学生选一个再进实验室；带 pid 时会把本题样例数据带进动画并保留返回入口。
 */
$cache_time = 0;
$OJ_CACHE_SHARE = false;
require_once('./include/cache_start.php');
require_once('./include/db_info.inc.php');
require_once('./include/setlang.php');
require_once('./include/viz.inc.php');

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$pid  = isset($_GET['pid']) ? intval($_GET['pid']) : 0;

$node = null;
if ($slug !== '') {
    $rows = pdo_query("SELECT slug,name,domain,description FROM knowledge_node WHERE slug=? AND status=1", $slug);
    if ($rows) $node = $rows[0];
}

$problem = null;
if ($pid > 0) {
    $rows = pdo_query("SELECT problem_id,title,source,sample_input FROM problem WHERE problem_id=?", $pid);
    if ($rows) $problem = $rows[0];
}

$specs = $node ? viz_slug_specs($node['slug'], $problem) : array();
$view_title = $node ? ('算法动画 - ' . $node['name']) : '算法动画';

require('template/' . $OJ_TEMPLATE . '/viz_choose.php');
if (file_exists('./include/cache_end.php')) require_once('./include/cache_end.php');
