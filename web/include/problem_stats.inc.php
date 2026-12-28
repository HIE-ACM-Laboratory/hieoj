<?php
/**
 * 题目提交/通过统计的唯一入口。
 *
 * problem.submit / problem.accepted 是题目表上的历史缓存字段：判题端只重算
 * accepted，submit 不会随每次提交更新，重新导入或清理提交后也不会回落。
 * 题目页、提交页、统计页、题库列表、管理题目列表、知识地图和冒险路线都直接汇总
 * solution 表，保证展示口径一致。
 *
 * 所有页面共用同一个缓存桶（见 cache_layer.php 的 oj_problem_stats_cache_ttl），
 * 每个桶只生成一份全站题目统计快照，因此同一时刻各页面看到的数字严格一致；
 * 查询失败不写缓存，下一次请求会重试。
 */

require_once(dirname(__FILE__).'/problem_rating.inc.php');
require_once(dirname(__FILE__).'/cache_layer.php');

/** 没有提交记录时的默认值，避免调用方处理 null。 */
function oj_problem_stats_empty() {
    return array('submit' => 0, 'accepted' => 0, 'users' => 0, 'accepted_users' => 0);
}

/**
 * 当前缓存桶内所有题目的统计快照。
 *
 * 同一桶内所有页面共用这一份数据；刷新时一次聚合全部题目，避免不同页面按
 * 各自的题号集合在不同时间点刷新，出现同一道题数字不一致。
 *
 * @return array|false 题号 => array('submit', 'accepted', 'users', 'accepted_users')；查询失败返回 false
 */
function oj_problem_stats_snapshot() {
    static $memo = null;
    if (is_array($memo)) return $memo;

    global $OJ_NAME;
    $cacheKey = 'oj_problem_stats_snapshot_v2_'
        .(isset($OJ_NAME) ? $OJ_NAME : '').'_'
        .(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '').'_'
        .oj_problem_stats_cache_bucket();
    $cached = cache_get($cacheKey);
    if (is_array($cached)) {
        $memo = $cached;
        return $memo;
    }

    $problemRows = pdo_query("SELECT problem_id FROM problem");
    if (!is_array($problemRows)) {
        $GLOBALS['OJ_PROBLEM_STATS_SNAPSHOT_FAILED'] = true;
        return false;
    }
    $ids = array();
    foreach ($problemRows as $row) {
        if (!is_array($row)) continue;
        $problemId = intval($row['problem_id']);
        if ($problemId > 0) $ids[$problemId] = true;
    }
    if (!count($ids)) {
        $memo = array();
        cache_set($cacheKey, $memo, oj_problem_stats_cache_ttl());
        return $memo;
    }

    $rows = pdo_query(
        "SELECT s.problem_id,COUNT(*) AS submit,".
        "COALESCE(SUM(CASE WHEN s.result=4 THEN 1 ELSE 0 END),0) AS accepted,".
        "COUNT(DISTINCT s.user_id) AS users,".
        "COUNT(DISTINCT CASE WHEN s.result=4 THEN s.user_id END) AS accepted_users ".
        "FROM solution s WHERE s.problem_id>0 AND ".oj_problem_star_contest_filter_sql('s').
        " GROUP BY s.problem_id"
    );
    if (!is_array($rows)) {
        $GLOBALS['OJ_PROBLEM_STATS_SNAPSHOT_FAILED'] = true;
        return false;
    }

    $stats = array();
    foreach (array_keys($ids) as $problemId) $stats[$problemId] = oj_problem_stats_empty();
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
    cache_set($cacheKey, $stats, oj_problem_stats_cache_ttl());
    $memo = $stats;
    return $memo;
}

/**
 * 批量读取指定题目的统计，数据来自当前缓存桶的统一快照。
 *
 * @param array $problemIds 题号列表，重复和非法值会被忽略
 * @return array|false 题号 => array('submit', 'accepted', 'users', 'accepted_users')；查询失败返回 false
 */
function oj_problem_stats_for_ids($problemIds) {
    $ids = array();
    foreach ((array)$problemIds as $problemId) {
        $problemId = intval($problemId);
        if ($problemId > 0) $ids[$problemId] = true;
    }
    if (!count($ids)) return array();

    $snapshot = oj_problem_stats_snapshot();
    if ($snapshot === false) return false;
    $stats = array();
    foreach (array_keys($ids) as $problemId) {
        $stats[$problemId] = isset($snapshot[$problemId]) ? $snapshot[$problemId] : oj_problem_stats_empty();
    }
    return $stats;
}

/** 单个题目的提交统计；题号不存在或没有提交时返回全 0，查询失败返回 false。 */
function oj_problem_stats($problemId) {
    $problemId = intval($problemId);
    if ($problemId <= 0) return oj_problem_stats_empty();
    $stats = oj_problem_stats_for_ids(array($problemId));
    if ($stats === false) return false;
    return isset($stats[$problemId]) ? $stats[$problemId] : oj_problem_stats_empty();
}
