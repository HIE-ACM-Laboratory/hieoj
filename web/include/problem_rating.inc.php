<?php
/**
 * 题库列表展示用的 5 星难度：按全站正确率（通过 / 提交）折算。
 * 1 星最容易、5 星最难；提交数不足 $min_submissions 时返回 0，页面显示「—」。
 *
 * 注意：知识地图内部仍使用 kg_problem_difficulty() 的 3 档口径做掌握度加权，
 * 本函数只负责列表展示，不参与掌握度计算。
 */
function oj_problem_star_rating($accepted, $submitted, $min_submissions = 10) {
    $submitted = intval($submitted);
    if ($submitted < max(1, intval($min_submissions))) return 0;

    $rate = intval($accepted) / $submitted;
    if ($rate >= 0.80) return 1;
    if ($rate >= 0.60) return 2;
    if ($rate >= 0.40) return 3;
    if ($rate >= 0.20) return 4;
    return 5;
}
