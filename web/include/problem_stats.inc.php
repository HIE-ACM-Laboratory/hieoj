<?php
/**
 * 题目提交/通过统计的唯一入口。
 *
 * problem.submit / problem.accepted 是题目表上的历史缓存字段：判题端只重算
 * accepted，submit 不会随每次提交更新，重新导入或清理提交后也不会回落。
 * 题目页、提交页和统计页都直接汇总 solution 表，保证展示口径一致。
 *
 * 统计包含该题的全部提交（与 problemstatus.php 的“总提交/正确”一致）。
 */

/** 没有提交记录时的默认值，避免调用方处理 null。 */
function oj_problem_stats_empty() {
    return array('submit' => 0, 'accepted' => 0, 'users' => 0, 'accepted_users' => 0);
}

/**
 * 批量读取题目的提交统计。
 *
 * @param array $problemIds 题号列表，重复和非法值会被忽略
 * @return array 题号 => array('submit', 'accepted', 'users', 'accepted_users')
 */
function oj_problem_stats_for_ids($problemIds) {
    $ids = array();
    foreach ((array)$problemIds as $problemId) {
        $problemId = intval($problemId);
        if ($problemId > 0) $ids[$problemId] = true;
    }
    if (!count($ids)) return array();

    $idList = implode(',', array_keys($ids));
    $rows = pdo_query(
        "SELECT problem_id,COUNT(*) AS submit,".
        "COALESCE(SUM(CASE WHEN result=4 THEN 1 ELSE 0 END),0) AS accepted,".
        "COUNT(DISTINCT user_id) AS users,".
        "COUNT(DISTINCT CASE WHEN result=4 THEN user_id END) AS accepted_users ".
        "FROM solution WHERE problem_id IN (".$idList.") GROUP BY problem_id"
    );

    $stats = array();
    foreach ((array)$rows as $row) {
        $problemId = intval($row['problem_id']);
        if (!isset($ids[$problemId])) continue;
        $stats[$problemId] = array(
            'submit' => intval($row['submit']),
            'accepted' => intval($row['accepted']),
            'users' => intval($row['users']),
            'accepted_users' => intval($row['accepted_users']),
        );
    }
    foreach (array_keys($ids) as $problemId) {
        if (!isset($stats[$problemId])) $stats[$problemId] = oj_problem_stats_empty();
    }
    return $stats;
}

/** 单个题目的提交统计；题号不存在或没有提交时返回全 0。 */
function oj_problem_stats($problemId) {
    $problemId = intval($problemId);
    if ($problemId <= 0) return oj_problem_stats_empty();
    $stats = oj_problem_stats_for_ids(array($problemId));
    return isset($stats[$problemId]) ? $stats[$problemId] : oj_problem_stats_empty();
}
