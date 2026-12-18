<?php
/**
 * 题库列表展示用的 5 星难度。
 *
 * 旧口径只看通过率（AC 提交 / 总提交）。入门题会被初学者反复提交错误，
 * 通过率被拉低，从而误判成高难；而做的人很少的难题又缺少区分。
 * 新口径同时使用两个信号：
 *   1. 通过率星级：通过率 ≥80%/60%/45%/30% 分别为 1/2/3/4★，否则 5★；
 *   2. 通过人数星级：通过人数（去重后的 AC 用户）≥1000/500/200/100
 *      分别为 1/2/3/4★，否则 5★。通过人数越多，说明做出来的人越多，题越容易。
 *
 * 最终星级 = round((1 - w) * 通过率星级 + w * 通过人数星级)。
 * 权重 w 随提交量增长：可信门槛（100 次）时 w=0（只看通过率），
 * 每增加 10 倍提交量 w+0.5，10000 次及以上 w=1（完全采用通过人数信号）。
 *
 * 样本处理：
 *   - 少于 10 次提交暂不判定（页面显示「—」）；
 *   - 10–99 次提交给出参考星级，提示「样本较少，仅供参考」；
 *   - 100 次提交起视为可信样本，同时作为权重起点。
 *
 * 通过人数由调用方传入：题库列表按当前页题目从 solution 表聚合去重 AC 用户，
 * 知识地图共用同一份统计并缓存。未传入时退回 problem.accepted，便于离线函数
 * 和旧调用继续工作。problem.accepted 是 AC 提交次数（判题端维护），同一用户重复
 * AC 会重复计数，所以它只适合作为通过率分子，不适合作为「通过人数」。
 *
 * 知识地图通过 kg_problem_difficulty() 复用本文件的三档映射：
 * 1–2★ 基础、3–4★ 进阶、5★ 困难；样本不足按 medium 处理。
 */

/** 少于这个提交数不出星级，避免新题被一两次提交定性。 */
function oj_problem_star_min_submissions() {
    return 10;
}

/** 达到这个提交数后统计视为可信，同时是权重起点。 */
function oj_problem_star_reliable_submissions() {
    return 100;
}

/** 通过人数信号权重达到 1 的提交数。 */
function oj_problem_star_full_weight_submissions() {
    return oj_problem_star_reliable_submissions() * 100;
}

/** 是否样本较少（星级仅作参考）。 */
function oj_problem_star_is_low_sample($submitted) {
    return intval($submitted) < oj_problem_star_reliable_submissions();
}

/**
 * 与判题端更新 problem.accepted 时的过滤保持一致：
 * 进行中的比赛（contest_type & 16）里的题目不计入站点通过统计。
 * 返回可直接拼进 WHERE 的 SQL 片段，$alias 是 solution 表别名。
 */
function oj_problem_star_contest_filter_sql($alias = 's') {
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $alias)) $alias = 's';
    return $alias.'.problem_id NOT IN ('
        .'SELECT cp.problem_id FROM contest_problem cp '
        .'JOIN contest c ON c.contest_id=cp.contest_id '
        .'WHERE (c.contest_type & 16) > 0 AND c.end_time > NOW())';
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

/** 通过人数下限（从高到低）=> 星级。通过人数越多，题越容易。 */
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

/** 只看通过人数给出的星级；通过人数越多越容易。 */
function oj_problem_star_solve_stars($acceptedUsers) {
    $acceptedUsers = intval($acceptedUsers);
    foreach (oj_problem_star_solve_tiers() as $tier) {
        if ($acceptedUsers >= $tier[0]) return $tier[1];
    }
    return 5;
}

/**
 * 通过人数信号在最终结果中的权重。
 * 可信门槛 N 次为 0，100N 次为 1；分母按两个门槛推导，改门槛不用改系数。
 */
function oj_problem_star_volume_weight($submitted) {
    $submitted = intval($submitted);
    $base = max(1, oj_problem_star_reliable_submissions());
    $full = max($base + 1, oj_problem_star_full_weight_submissions());
    if ($submitted <= $base) return 0.0;
    $weight = log10($submitted / $base) / log10($full / $base);
    if ($weight < 0) return 0.0;
    if ($weight > 1) return 1.0;
    return $weight;
}

/**
 * 1–5 星；样本不足返回 0，页面显示「—」。
 *
 * $accepted      是 AC 提交数，用作通过率分子。
 * $acceptedUsers 是去重后的 AC 用户数，用作「通过人数」信号；缺省时退回 $accepted。
 */
function oj_problem_star_rating($accepted, $submitted, $acceptedUsers = null) {
    $submitted = intval($submitted);
    $accepted = intval($accepted);
    if ($submitted < max(1, oj_problem_star_min_submissions())) return 0;
    if ($accepted < 0) $accepted = 0;
    if ($accepted > $submitted) $accepted = $submitted;

    if ($acceptedUsers === null) {
        $acceptedUsers = $accepted;
    } else {
        $acceptedUsers = intval($acceptedUsers);
        if ($acceptedUsers < 0) $acceptedUsers = 0;
        // 去重人数不应超过 AC 提交数；数据异常时以较小值为准，避免越界星级。
        if ($acceptedUsers > $accepted) $acceptedUsers = $accepted;
    }

    $rateStars = oj_problem_star_rate_stars($accepted, $submitted);
    $solveStars = oj_problem_star_solve_stars($acceptedUsers);
    $weight = oj_problem_star_volume_weight($submitted);
    $stars = intval(round((1 - $weight) * $rateStars + $weight * $solveStars));
    if ($stars < 1) return 1;
    if ($stars > 5) return 5;
    return $stars;
}

/** 表头提示：阈值、门槛和权重拐点都从本文件的定义生成，避免改了算法忘改文案。 */
function oj_problem_star_note() {
    $min = intval(oj_problem_star_min_submissions());
    $reliable = intval(oj_problem_star_reliable_submissions());
    $full = intval(oj_problem_star_full_weight_submissions());
    $parts = array();
    foreach (oj_problem_star_tiers() as $tier) {
        $parts[] = '≥'.intval(round($tier[0] * 100)).'% '.$tier[1].'★';
    }
    $solveParts = array();
    foreach (oj_problem_star_solve_tiers() as $tier) {
        $solveParts[] = '≥'.intval($tier[0]).' '.intval($tier[1]).'★';
    }
    return '综合通过率与通过人数折算：通过率 '.implode('，', $parts)
        .'；通过人数 '.implode('，', $solveParts)
        .'；提交越多越以通过人数为准（'.$reliable.' 次时只看通过率，'.$full.' 次起完全看通过人数）。'
        .'提交少于 '.$min.' 次暂不判定难度，'.$min.'–'.($reliable - 1).' 次仅作参考';
}
