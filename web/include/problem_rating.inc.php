<?php
/**
 * 题库列表展示用的 5 星难度。
 *
 * 旧口径只看通过率（AC 提交 / 总提交）。入门题会被初学者反复提交错误，
 * 通过率被拉低，从而误判成高难；而做的人很少的难题又缺少区分。
 * 新口径同时使用两个信号：
 *   1. 通过率星级：通过率 ≥80%/60%/45%/30% 分别为 1/2/3/4★，否则 5★；
 *   2. 通过数星级：通过数（problem.accepted，AC 提交数）≥1000/500/200/100
 *      分别为 1/2/3/4★，否则 5★。通过数越多，说明做出来的人越多，题越容易。
 *
 * 最终星级 = round((1 - w) * 通过率星级 + w * 通过数星级)。
 * 权重 w 随提交量增长：100 次时 w=0（只看通过率），每增加 10 倍提交量 w+0.5，
 * 10000 次及以上 w=1（完全采用通过数信号）。这样高提交量的入门题不会再被
 * 大量重复错误“拉难”，而提交量少、通过数也少的难题仍会得到高星。
 * 通过数使用 problem.accepted 作为“做出来的人数”的近似，避免在热门列表上
 * 扫描 solution 表统计 DISTINCT user_id。
 *
 * 样本门槛：提交少于 100 次暂不判定，页面显示「—」。
 * 知识地图仍使用自己的 kg_problem_difficulty() 三档口径计算掌握度；
 * 本函数只负责题库列表展示。
 */

/** 少于这个提交数不出星级，避免新题被少量提交定性。 */
function oj_problem_star_min_submissions() {
    return 100;
}

/** 通过率下限（从高到低）=> 星级。 */
function oj_problem_star_tiers() {
    return array(
        array(0.80, 1),
        array(0.60, 2),
        array(0.45, 3),
        array(0.30, 4),
    );
}

/** 通过数下限（从高到低）=> 星级。通过数越多，题越容易。 */
function oj_problem_star_solve_tiers() {
    return array(
        array(1000, 1),
        array(500, 2),
        array(200, 3),
        array(100, 4),
    );
}

/** 只看通过率给出的星级；样本门槛由 oj_problem_star_rating() 负责。 */
function oj_problem_star_rate_stars($accepted, $submitted) {
    $submitted = intval($submitted);
    if ($submitted <= 0) return 5;
    $rate = intval($accepted) / $submitted;
    foreach (oj_problem_star_tiers() as $tier) {
        if ($rate >= $tier[0]) return $tier[1];
    }
    return 5;
}

/** 只看通过数给出的星级；通过数越多越容易。 */
function oj_problem_star_solve_stars($accepted) {
    $accepted = intval($accepted);
    foreach (oj_problem_star_solve_tiers() as $tier) {
        if ($accepted >= $tier[0]) return $tier[1];
    }
    return 5;
}

/**
 * 通过数信号在最终结果中的权重。
 * 100 次提交为 0，1000 次为 0.5，10000 次及以上为 1。
 */
function oj_problem_star_volume_weight($submitted) {
    $submitted = intval($submitted);
    $min = max(1, oj_problem_star_min_submissions());
    if ($submitted <= $min) return 0.0;
    $weight = log10($submitted / $min) / 2;
    if ($weight < 0) return 0.0;
    if ($weight > 1) return 1.0;
    return $weight;
}

/** 1–5 星；样本不足返回 0，页面显示「—」。 */
function oj_problem_star_rating($accepted, $submitted) {
    $submitted = intval($submitted);
    $accepted = intval($accepted);
    if ($submitted < max(1, oj_problem_star_min_submissions())) return 0;
    if ($accepted < 0) $accepted = 0;
    if ($accepted > $submitted) $accepted = $submitted;

    $rateStars = oj_problem_star_rate_stars($accepted, $submitted);
    $solveStars = oj_problem_star_solve_stars($accepted);
    $weight = oj_problem_star_volume_weight($submitted);
    $stars = intval(round((1 - $weight) * $rateStars + $weight * $solveStars));
    if ($stars < 1) return 1;
    if ($stars > 5) return 5;
    return $stars;
}

/** 表头提示：由阈值表生成，改阈值时不用再同步改模板文案。 */
function oj_problem_star_note() {
    $parts = array();
    foreach (oj_problem_star_tiers() as $tier) {
        $parts[] = '≥'.intval(round($tier[0] * 100)).'% '.$tier[1].'★';
    }
    $solveParts = array();
    foreach (oj_problem_star_solve_tiers() as $tier) {
        $solveParts[] = '≥'.intval($tier[0]).' '.intval($tier[1]).'★';
    }
    return '综合通过率与通过数折算：通过率 '.implode('，', $parts)
        .'；通过数 '.implode('，', $solveParts)
        .'；提交越多越以通过数为准（100 次时只看通过率，10000 次起完全看通过数）。'
        .'提交少于 '.oj_problem_star_min_submissions().' 次暂不判定难度';
}
