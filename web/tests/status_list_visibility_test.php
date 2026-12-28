<?php
/**
 * 状态列表可见性的离线回归：不需要数据库。
 *
 * 匿名和登录用户必须读取同一批提交；测试运行（problem_id=0）不能被
 * 旧过滤条件排除，否则最新提交里会出现“看不到”的记录。
 * 内存、耗时、语言和代码长度对所有用户可见（包括比赛进行中的他人提交），
 * 但源代码链接仍只对本人和 source_browser 授权查看者开放。
 *
 * 运行：php web/tests/status_list_visibility_test.php
 */

$source = file_get_contents(dirname(__FILE__).'/../status.php');
if ($source === false) {
    fwrite(STDERR, "FAIL: cannot read status.php\n");
    exit(1);
}

function expect_true($value, $message) {
    if ($value !== true) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

function status_runtime_block($src) {
    $begin = '/* OJ_STATUS_RUNTIME_BEGIN';
    $end = '/* OJ_STATUS_RUNTIME_END */';
    $start = strpos($src, $begin);
    if ($start === false) throw new RuntimeException('runtime render block marker missing');
    $start = strpos($src, '*/', $start);
    if ($start === false) throw new RuntimeException('runtime render block marker not closed');
    $start += 2;
    $finish = strpos($src, $end, $start);
    if ($finish === false) throw new RuntimeException('runtime render block end marker missing');
    return substr($src, $start, $finish - $start);
}

function status_runtime_render($block, array $session, array $rowOverrides = array()) {
    $OJ_NAME = 'oj';
    $i = 0;
    $_SESSION = $session;
    $language_name = array(0 => 'C');
    $statusAdventureQuery = '';
    $row = array_merge(array(
        'result' => 4,
        'memory' => 1024,
        'time' => 5,
        'solution_id' => 777,
        'user_id' => 'author',
        'language' => 0,
        'problem_id' => 1000,
        'contest_id' => 0,
        'num' => -1,
        'code_length' => 123,
    ), $rowOverrides);
    $view_status = array(0 => array());
    eval($block);
    return $view_status[0];
}

expect_true(strpos($source, 'WHERE solution.problem_id>0') === false, '状态查询不能再按 problem_id>0 过滤测试运行');
expect_true(substr_count($source, '$sql="WHERE 1 ";') >= 2, '匿名和登录用户都使用不排除测试运行的查询');
expect_true(strpos($source, "intval(\$row['problem_id']) > 0") !== false, '普通题目仍生成题目链接');
expect_true(strpos($source, 'htmlspecialchars($oj_test_run_label') !== false, '测试运行记录有可读的兜底标题');
expect_true(strpos($source, '$is_running_flag') === false, '不再按比赛进行中隐藏内存、耗时、语言和代码长度');
expect_true(strpos($source, 'if ($flag)') === false, '不再为不同登录状态保留隐藏分支');

$block = status_runtime_block($source);

// 匿名访客：即使查看比赛进行中的他人提交，运行信息也完整展示，但没有源代码链接。
$anonymous = status_runtime_render($block, array(), array('contest_id' => 7, 'num' => 1));
expect_true(strpos($anonymous[6], '1024') !== false, '匿名访客能看到内存');
expect_true(strpos($anonymous[7], '>5<') !== false, '匿名访客能看到耗时');
expect_true($anonymous[8] === 'C', '匿名访客能看到语言名称');
expect_true(strpos($anonymous[8], 'showsource.php') === false, '匿名访客没有他人源代码链接');
expect_true(strpos($anonymous[9], '123 B') !== false, '匿名访客能看到代码长度');

// 已登录的普通用户：查看比赛进行中的他人提交，运行信息同样可见，但源代码仍不可见。
$other = status_runtime_render($block, array('oj_user_id' => 'viewer'), array('contest_id' => 7, 'num' => 1));
expect_true(strpos($other[6], '1024') !== false, '登录用户能看到他人的内存');
expect_true(strpos($other[7], '>5<') !== false, '登录用户能看到他人的耗时');
expect_true($other[8] === 'C', '登录用户能看到他人的语言名称');
expect_true(strpos($other[8], 'showsource.php') === false, '登录用户不能打开他人的源代码链接');
expect_true(strpos($other[9], '123 B') !== false, '登录用户能看到他人的代码长度');

// 本人和 source_browser 仍保留源代码入口。
$owner = status_runtime_render($block, array('oj_user_id' => 'author'));
expect_true(strpos($owner[8], 'showsource.php?id=777') !== false, '本人仍能看到自己的源代码链接');
$sourceBrowser = status_runtime_render($block, array('oj_source_browser' => true));
expect_true(strpos($sourceBrowser[8], 'showsource.php?id=777') !== false, 'source_browser 仍能看到源代码链接');

echo "PASS: status list shows runtime details to everyone while source code stays permission-gated\n";
