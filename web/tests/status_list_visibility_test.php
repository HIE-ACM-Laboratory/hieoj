<?php
/**
 * 状态列表可见性的离线回归：不需要数据库。
 *
 * 匿名和登录用户必须读取同一批提交；测试运行（problem_id=0）不能被
 * 旧过滤条件排除，否则最新提交里会出现“看不到”的记录。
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

expect_true(strpos($source, 'WHERE solution.problem_id>0') === false, '状态查询不能再按 problem_id>0 过滤测试运行');
expect_true(substr_count($source, '$sql="WHERE 1 ";') >= 2, '匿名和登录用户都使用不排除测试运行的查询');
expect_true(strpos($source, "intval(\$row['problem_id']) > 0") !== false, '普通题目仍生成题目链接');
expect_true(strpos($source, 'htmlspecialchars($oj_test_run_label') !== false, '测试运行记录有可读的兜底标题');

echo "PASS: status list keeps test runs for logged-in and anonymous users\n";
