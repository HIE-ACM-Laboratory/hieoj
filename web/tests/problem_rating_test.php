<?php
/**
 * 题库难度星级的离线测试：不需要数据库，只验证阈值、样本门槛和表头文案。
 *
 * 运行：php web/tests/problem_rating_test.php
 */

require_once(dirname(__FILE__).'/../include/problem_rating.inc.php');

function expect_equal($actual, $expected, $message) {
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: $message\nExpected: ".var_export($expected, true)."\nActual: ".var_export($actual, true)."\n");
        exit(1);
    }
}

// 样本门槛：少于 10 次提交不出星级
expect_equal(oj_problem_star_rating(0, 9), 0, '九次提交仍属样本不足');
expect_equal(oj_problem_star_rating(9, 9), 0, '十次以下即使全过也不判定');

// 五个档位的边界
expect_equal(oj_problem_star_rating(10, 10), 1, '十次提交全部通过是一星');
expect_equal(oj_problem_star_rating(80, 100), 1, '80% 是一星');
expect_equal(oj_problem_star_rating(79, 100), 2, '79% 是二星');
expect_equal(oj_problem_star_rating(60, 100), 2, '60% 是二星');
expect_equal(oj_problem_star_rating(59, 100), 3, '59% 是三星');
expect_equal(oj_problem_star_rating(45, 100), 3, '45% 是三星');
expect_equal(oj_problem_star_rating(44, 100), 4, '44% 是四星');
expect_equal(oj_problem_star_rating(30, 100), 4, '30% 是四星');
expect_equal(oj_problem_star_rating(29, 100), 5, '29% 是五星');
expect_equal(oj_problem_star_rating(0, 100), 5, '零通过是五星');

// 与知识地图三档对齐：1–2★ 基础、3–4★ 进阶、5★ 困难
expect_equal(oj_problem_star_rating(25, 100) === 5, true, '25% 低于 30%，与知识地图的困难档一致');
expect_equal(oj_problem_star_rating(70, 100) <= 2, true, '70% 高于 60%，与知识地图的基础档一致');

// 异常数据：通过数大于提交数时按最高一星处理，不产生越界星级
expect_equal(oj_problem_star_rating(120, 100), 1, '通过数大于提交数仍是一星');

// 表头文案由同一份阈值表生成
$note = oj_problem_star_note();
expect_equal(strpos($note, '≥80% 1★') !== false, true, '提示里包含 80% 阈值');
expect_equal(strpos($note, '≥60% 2★') !== false, true, '提示里包含 60% 阈值');
expect_equal(strpos($note, '≥45% 3★') !== false, true, '提示里包含 45% 阈值');
expect_equal(strpos($note, '≥30% 4★') !== false, true, '提示里包含 30% 阈值');
expect_equal(strpos($note, '少于 10 次') !== false, true, '提示里包含样本门槛');

echo "problem rating logic: OK\n";
?>
