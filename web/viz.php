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

$slug = (isset($_GET['slug']) && is_string($_GET['slug'])) ? trim($_GET['slug']) : '';
$pid  = (isset($_GET['pid']) && is_scalar($_GET['pid'])) ? intval($_GET['pid']) : 0;

$node = null;
if ($slug !== '') {
    $rows = pdo_query("SELECT slug,name,domain,description FROM knowledge_node WHERE slug=? AND status=1", $slug);
    if ($rows) $node = $rows[0];
}

/*
 * 只允许把「普通用户本来就能看到的题目」的样例带进动画。
 * 不能只按 problem_id 查：那样会绕过 problem.php 的 defunct 和比赛可见性判断，
 * 把隐藏题/进行中比赛题的 sample_input 拼进 data= 链接。
 */
$problem = null;
if ($pid > 0) {
    $viz_privileged = isset($_SESSION[$OJ_NAME . '_administrator'])
        || isset($_SESSION[$OJ_NAME . '_problem_verifiter'])
        || isset($_SESSION[$OJ_NAME . '_contest_creator'])
        || isset($_SESSION[$OJ_NAME . '_problem_editor']);
    if ($viz_privileged) {
        $rows = pdo_query(
            "SELECT problem_id,sample_input FROM problem WHERE problem_id=?",
            $pid
        );
    } elseif (empty($OJ_FREE_PRACTICE)) {
        $now = date("Y-m-d H:i", time());
        $rows = pdo_query(
            "SELECT problem_id,sample_input FROM problem
             WHERE problem_id=? AND defunct='N'
               AND problem_id NOT IN (
                 SELECT problem_id FROM contest_problem WHERE contest_id IN (
                   SELECT contest_id FROM contest
                   WHERE (end_time > ? AND defunct='N') OR `private`='1'
                 )
               )",
            $pid,
            $now
        );
    } else {
        $rows = pdo_query(
            "SELECT problem_id,sample_input FROM problem WHERE problem_id=? AND defunct='N'",
            $pid
        );
    }
    if ($rows) $problem = $rows[0];
}

$specs = $node ? viz_slug_specs($node['slug'], $problem) : array();
$viz_title  = $node ? ('算法动画 - ' . $node['name']) : '算法动画';
$show_title = htmlspecialchars($viz_title, ENT_QUOTES, 'UTF-8');
$view_title = $show_title;

// 只允许已知模板目录，找不到时回退到 syzoj，避免 ?tp= 拼接路径导致 fatal/LFI。
$viz_template = (isset($OJ_TEMPLATE) && is_string($OJ_TEMPLATE)) ? $OJ_TEMPLATE : 'syzoj';
if (!preg_match('/^[A-Za-z0-9_-]+$/', $viz_template)) {
    $viz_template = 'syzoj';
}
$viz_template_file = __DIR__ . '/template/' . $viz_template . '/viz_choose.php';
if (!is_file($viz_template_file)) {
    $viz_template = 'syzoj';
    $viz_template_file = __DIR__ . '/template/syzoj/viz_choose.php';
}
if (!is_file($viz_template_file)) {
    http_response_code(500);
    exit('visualization template unavailable');
}
$OJ_TEMPLATE = $viz_template;
require $viz_template_file;
if (file_exists('./include/cache_end.php')) require_once('./include/cache_end.php');
