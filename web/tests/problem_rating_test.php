<?php
/**
 * 题库难度星级的离线测试：不需要数据库。
 *
 * 覆盖样本门槛、通过率/通过数两个信号、提交量权重、表头文案，
 * 并用线上题库的典型样本校验：入门题不会被初学者的重复错误拉高，
 * 通过数很少的难题仍然保持高星。
 *
 * 运行：php web/tests/problem_rating_test.php
 */

require_once(dirname(__FILE__).'/../include/problem_rating.inc.php');

function expect_equal($actual, $expected, $message) {
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: $message\nExpected: ".var_export($expected, true)."\nActual:   ".var_export($actual, true)."\n");
        exit(1);
    }
}

// ---------- 样本门槛：少于 100 次提交不出星级 ----------
expect_equal(oj_problem_star_min_submissions(), 100, '样本门槛是 100 次提交');
expect_equal(oj_problem_star_rating(0, 99), 0, '99 次提交仍属样本不足');
expect_equal(oj_problem_star_rating(99, 99), 0, '少于 100 次即使全过也不判定');
expect_equal(oj_problem_star_rating(90, 100), 1, '刚好 100 次提交且有 90% 通过率是一星');
expect_equal(oj_problem_star_rating(0, 100), 5, '100 次提交零通过是五星');

// ---------- 通过率信号（100 次提交时通过数权重为 0） ----------
expect_equal(oj_problem_star_rate_stars(80, 100), 1, '80% 是一星');
expect_equal(oj_problem_star_rate_stars(79, 100), 2, '79% 是二星');
expect_equal(oj_problem_star_rate_stars(60, 100), 2, '60% 是二星');
expect_equal(oj_problem_star_rate_stars(59, 100), 3, '59% 是三星');
expect_equal(oj_problem_star_rate_stars(45, 100), 3, '45% 是三星');
expect_equal(oj_problem_star_rate_stars(44, 100), 4, '44% 是四星');
expect_equal(oj_problem_star_rate_stars(30, 100), 4, '30% 是四星');
expect_equal(oj_problem_star_rate_stars(29, 100), 5, '29% 是五星');

// ---------- 通过数信号：通过数越多，题越容易 ----------
expect_equal(oj_problem_star_solve_stars(1000), 1, '通过数 1000 是一星');
expect_equal(oj_problem_star_solve_stars(999), 2, '通过数 999 是二星');
expect_equal(oj_problem_star_solve_stars(500), 2, '通过数 500 是二星');
expect_equal(oj_problem_star_solve_stars(499), 3, '通过数 499 是三星');
expect_equal(oj_problem_star_solve_stars(200), 3, '通过数 200 是三星');
expect_equal(oj_problem_star_solve_stars(199), 4, '通过数 199 是四星');
expect_equal(oj_problem_star_solve_stars(100), 4, '通过数 100 是四星');
expect_equal(oj_problem_star_solve_stars(99), 5, '通过数 99 是五星');

// ---------- 提交量权重：100 次只看通过率，10000 次起只看通过数 ----------
expect_equal(oj_problem_star_volume_weight(100), 0.0, '100 次提交时通过数权重为 0');
expect_equal(abs(oj_problem_star_volume_weight(1000) - 0.5) < 1e-9, true, '1000 次提交时通过数权重为 0.5');
expect_equal(oj_problem_star_volume_weight(10000), 1.0, '10000 次提交时通过数权重为 1');
expect_equal(oj_problem_star_volume_weight(20000), 1.0, '超过 10000 次权重封顶为 1');

// ---------- 线上典型样本：入门题不再被大量错误提交拉高 ----------
expect_equal(oj_problem_star_rating(2835, 5415), 1, '1000 按要求输出信息(1)：52.4% 通过率仍是 1 星');
expect_equal(oj_problem_star_rating(2181, 4375), 1, '1001 按要求输出信息(2)：1 星');
expect_equal(oj_problem_star_rating(1542, 5627), 1, '1010 我是圆：提交多、通过数多，1 星');
expect_equal(oj_problem_star_rating(1496, 6857), 1, '1023 阶乘和：21.8% 通过率但通过数约 1500，1 星');

// ---------- 线上典型样本：通过数很少的难题保持高星 ----------
expect_equal(oj_problem_star_rating(15, 126), 5, '1065 金额的中文大写：1 星通过数不足 100，5 星');
expect_equal(oj_problem_star_rating(31, 598), 5, '4265 斐波那契数列：31 次通过，5 星');
expect_equal(oj_problem_star_rating(80, 737), 5, '1103 表达式求值(Easy Version)：80 次通过，5 星');
expect_equal(oj_problem_star_rating(57, 744), 5, '4676 黑衣剑士的激烈战斗：57 次通过，5 星');

// ---------- 中间档位：通过率与通过数共同决定 ----------
expect_equal(oj_problem_star_rating(166, 209), 2, '1066 复数加法：79.4% 通过率，2 星');
expect_equal(oj_problem_star_rating(515, 2494), 3, '1115 质数：通过数 515，3 星');
expect_equal(oj_problem_star_rating(704, 2716), 3, '4205 棋盘覆盖问题：通过数 704，3 星');
expect_equal(oj_problem_star_rating(125, 287), 4, '1064 判断升序：通过数 125，4 星');

// ---------- 异常数据：通过数大于提交数时按提交数封顶 ----------
expect_equal(oj_problem_star_rating(120, 100), 1, '通过数大于提交数仍是一星');
expect_equal(oj_problem_star_rating(-5, 100), 5, '负通过数按零处理，不会出现越界星级');

// ---------- 表头文案由同一份阈值表生成 ----------
$note = oj_problem_star_note();
expect_equal(strpos($note, '通过率 ≥80% 1★') !== false, true, '提示里包含通过率 80% 阈值');
expect_equal(strpos($note, '通过率 ≥80% 1★，≥60% 2★') !== false, true, '提示里包含通过率 60% 阈值');
expect_equal(strpos($note, '≥45% 3★') !== false, true, '提示里包含通过率 45% 阈值');
expect_equal(strpos($note, '≥30% 4★') !== false, true, '提示里包含通过率 30% 阈值');
expect_equal(strpos($note, '通过数 ≥1000 1★') !== false, true, '提示里包含通过数 1000 阈值');
expect_equal(strpos($note, '≥500 2★') !== false, true, '提示里包含通过数 500 阈值');
expect_equal(strpos($note, '≥200 3★') !== false, true, '提示里包含通过数 200 阈值');
expect_equal(strpos($note, '≥100 4★') !== false, true, '提示里包含通过数 100 阈值');
expect_equal(strpos($note, '少于 100 次') !== false, true, '提示里包含样本门槛');

echo "problem rating logic: OK\n";
?>
