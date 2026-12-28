<?php
/**
 * 题目提交/通过统计的唯一入口。
 *
 * problem.submit / problem.accepted 是题目表上的历史缓存字段：判题端只重算
 * accepted，submit 不会随每次提交更新，重新导入或清理提交后也不会回落。
 * 题目页、提交页、统计页、题库列表、管理题目列表、知识地图和冒险路线都直接汇总
 * solution 表，保证展示口径一致；高频页面可传短 TTL 缓存，避免每次请求都扫表。
 *
 * 统计遵循站点“通过统计”口径：进行中的 contest_type & 16 比赛中的题目
 * 不计入（与 problem_rating.inc.php 及判题端更新 problem.accepted 的过滤一致）。
 */

require_once(dirname(__FILE__).'/problem_rating.inc.php');
require_once(dirname(__FILE__).'/cache_layer.php');

/** 没有提交记录时的默认值，避免调用方处理 null。 */
function oj_problem_stats_empty() {
    return array('submit' => 0, 'accepted' => 0, 'users' => 0, 'accepted_users' => 0);
}

/**
 * 批量读取题目的提交统计。
 *
 * @param array $problemIds 题号列表，重复和非法值会被忽略
 * @param int $cacheTtl 允许短时间缓存结果（秒）；0 表示不缓存，查询失败永远不缓存
 * @return array|false 题号 => array('submit', 'accepted', 'users', 'accepted_users')；查询失败返回 false
 */
function oj_problem_stats_for_ids($problemIds, $cacheTtl = 0) {
    $ids = array();
    foreach ((array)$problemIds as $problemId) {
        $problemId = intval($problemId);
        if ($problemId > 0) $ids[$problemId] = true;
    }
    if (!count($ids)) return array();

    $cacheTtl = intval($cacheTtl);
    $cacheKey = null;
    if ($cacheTtl > 0) {
        global $OJ_NAME;
        $sortedIds = array_keys($ids);
        sort($sortedIds);
        $cacheKey = 'oj_problem_stats_v1_'
            .(isset($OJ_NAME) ? $OJ_NAME : '').'_'
            .(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '').'_'
            .md5(implode(',', $sortedIds));
        $cached = cache_get($cacheKey);
        if (is_array($cached)) return $cached;
    }

    $idList = implode(',', array_keys($ids));
    $rows = pdo_query(
        "SELECT s.problem_id,COUNT(*) AS submit,".
        "COALESCE(SUM(CASE WHEN s.result=4 THEN 1 ELSE 0 END),0) AS accepted,".
        "COUNT(DISTINCT s.user_id) AS users,".
        "COUNT(DISTINCT CASE WHEN s.result=4 THEN s.user_id END) AS accepted_users ".
        "FROM solution s WHERE s.problem_id IN (".$idList.") AND ".oj_problem_star_contest_filter_sql('s').
        " GROUP BY s.problem_id"
    );

    // 查询失败不能伪装成“没有提交”，否则调用方会把全 0 写入缓存。
    if (!is_array($rows)) return false;
    $stats = array();
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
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
    if ($cacheKey !== null) cache_set($cacheKey, $stats, $cacheTtl);
    return $stats;
}

/** 单个题目的提交统计；题号不存在或没有提交时返回全 0，查询失败返回 false。 */
function oj_problem_stats($problemId, $cacheTtl = 0) {
    $problemId = intval($problemId);
    if ($problemId <= 0) return oj_problem_stats_empty();
    $stats = oj_problem_stats_for_ids(array($problemId), $cacheTtl);
    if ($stats === false) return false;
    return isset($stats[$problemId]) ? $stats[$problemId] : oj_problem_stats_empty();
}
