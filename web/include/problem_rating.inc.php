<?php
/**
 * 题库列表展示用的 5 星难度：按全站通过率（AC 提交 / 总提交）折算。
 *
 * 口径与知识地图的 3 档（kg_problem_difficulty）保持一致：
 *   1–2★ = 基础（通过率 ≥60%）
 *   3–4★ = 进阶（30%–60%）
 *   5★   = 困难（<30%）
 * 两个档内细分点取各自区间的中点（100%–60% → 80%，60%–30% → 45%），
 * 同一道题不会出现「题库 4★、知识地图却判为困难」这种互相矛盾的结论。
 *
 * 阈值、样本门槛和表头说明只在这里定义一份，模板通过
 * oj_problem_star_note() / oj_problem_star_min_submissions() 取用，
 * 避免「改了算法忘了改提示」。
 *
 * 口径说明：problem.accepted / problem.submit 由判题端按「AC 提交数」统计
 * （core/judge_client/judge_client.cc、web/admin/problem_judge.php 都是
 * count(*)，没有 DISTINCT user），同一用户重复提交 AC 会略微抬高通过率。
 * 列表页直接复用 problem 表的计数是为了避免在热门列表上扫 solution 表；
 * 若将来要改成「AC 人数 / 尝试人数」，需要另做聚合查询并评估索引。
 */

/** 少于这个提交数不出星级，避免新题被一两次提交定性。 */
function oj_problem_star_min_submissions() {
    return 10;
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

/** 1–5 星；样本不足返回 0，页面显示「—」。 */
function oj_problem_star_rating($accepted, $submitted) {
    $submitted = intval($submitted);
    if ($submitted < max(1, oj_problem_star_min_submissions())) return 0;

    $rate = intval($accepted) / $submitted;
    foreach (oj_problem_star_tiers() as $tier) {
        if ($rate >= $tier[0]) return $tier[1];
    }
    return 5;
}

/** 表头提示：由阈值表生成，改阈值时不用再同步改模板文案。 */
function oj_problem_star_note() {
    $parts = array();
    foreach (oj_problem_star_tiers() as $tier) {
        $parts[] = '≥'.intval(round($tier[0] * 100)).'% '.$tier[1].'★';
    }
    return '按全站通过率折算：'.implode('，', $parts).'，其余 5★；'
        .'提交少于 '.oj_problem_star_min_submissions().' 次暂不判定难度';
}
