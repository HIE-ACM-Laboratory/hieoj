<?php

// 难度口径与题库星级共用 problem_rating.inc.php，避免两个页面给出不同结论。
require_once(dirname(__FILE__).'/problem_rating.inc.php');
require_once(dirname(__FILE__).'/problem_stats.inc.php');

function kg_category_key($primary, $secondary) {
    $primary = trim((string)$primary);
    $secondary = trim((string)$secondary);
    return $secondary === '' ? $primary : $primary.'-'.$secondary;
}

function kg_split_problem_tags($source) {
    $source = trim((string)$source);
    if ($source === '') return array();
    $parts = preg_split('/\s+/u', $source, -1, PREG_SPLIT_NO_EMPTY);
    $tags = array();
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') $tags[$part] = true;
    }
    return array_keys($tags);
}

function kg_match_tag_nodes($tags, $tagToNodes) {
    $matched = array();
    foreach ($tags as $tag) {
        if (!isset($tagToNodes[$tag])) continue;
        foreach ($tagToNodes[$tag] as $slug => $_) $matched[$slug] = true;
    }
    return $matched;
}

function kg_schema_ready() {
    $rows = pdo_query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('knowledge_node','knowledge_edge','knowledge_node_category','knowledge_node_tag_alias')");
    return $rows !== false && intval($rows[0][0]) === 4;
}

/**
 * 知识地图的三档难度与题库星级同源：1–2★ 基础、3–4★ 进阶、5★ 困难。
 * 样本不足（星数为 0）时维持旧口径，按 medium 处理。
 */
function kg_problem_difficulty($accepted, $submitted, $acceptedUsers = null) {
    $stars = oj_problem_star_rating($accepted, $submitted, $acceptedUsers);
    if ($stars === 0) return 'medium';
    if ($stars <= 2) return 'easy';
    if ($stars <= 4) return 'medium';
    return 'hard';
}

function kg_user_node_progress($problems, $userResults) {
    $tiers = array(
        'easy' => array('total' => 0, 'accepted' => 0, 'weight' => 0.40),
        'medium' => array('total' => 0, 'accepted' => 0, 'weight' => 0.40),
        'hard' => array('total' => 0, 'accepted' => 0, 'weight' => 0.20),
    );
    $acceptedCount = 0;
    $attemptedCount = 0;
    $lastActivity = null;
    $recommendations = array();

    foreach ($problems as &$problem) {
        $pid = intval($problem['id']);
        $result = isset($userResults[$pid]) ? $userResults[$pid] : null;
        $problem['user_status'] = 'unseen';
        $problem['attempts'] = 0;
        if ($result) {
            $attemptedCount++;
            $problem['attempts'] = intval($result['attempts']);
            $problem['user_status'] = $result['accepted'] ? 'accepted' : 'attempted';
            if ($result['accepted']) $acceptedCount++;
            if ($lastActivity === null || $result['last_activity'] > $lastActivity) $lastActivity = $result['last_activity'];
        }
        $tier = $problem['difficulty'];
        $tiers[$tier]['total']++;
        if ($problem['user_status'] === 'accepted') $tiers[$tier]['accepted']++;
        if ($problem['user_status'] !== 'accepted') $recommendations[] = $problem;
    }
    unset($problem);

    $weightTotal = 0.0;
    $mastery = 0.0;
    foreach ($tiers as &$tier) {
        $tier['score'] = $tier['total'] ? intval(round(100 * $tier['accepted'] / $tier['total'])) : null;
        if ($tier['total']) {
            $weightTotal += $tier['weight'];
            $mastery += ($tier['accepted'] / $tier['total']) * $tier['weight'];
        }
    }
    unset($tier);
    $mastery = $weightTotal > 0 ? intval(round(100 * $mastery / $weightTotal)) : 0;
    $completion = count($problems) ? intval(round(100 * $acceptedCount / count($problems))) : 0;

    usort($recommendations, function ($a, $b) {
        $statusRank = array('attempted' => 0, 'unseen' => 1);
        $difficultyRank = array('easy' => 0, 'medium' => 1, 'hard' => 2);
        $sa = isset($statusRank[$a['user_status']]) ? $statusRank[$a['user_status']] : 3;
        $sb = isset($statusRank[$b['user_status']]) ? $statusRank[$b['user_status']] : 3;
        if ($sa !== $sb) return $sa - $sb;
        $da = $difficultyRank[$a['difficulty']];
        $db = $difficultyRank[$b['difficulty']];
        if ($da !== $db) return $da - $db;
        return intval($a['id']) - intval($b['id']);
    });

    if (!count($problems)) $state = 'empty';
    else if ($attemptedCount === 0) $state = 'unseen';
    else if ($mastery >= 80) $state = 'skilled';
    else if ($mastery >= 60) $state = 'mastered';
    else $state = 'learning';

    return array(
        'problem_count' => count($problems),
        'attempted_count' => $attemptedCount,
        'accepted_count' => $acceptedCount,
        'completion' => $completion,
        'mastery' => $mastery,
        'state' => $state,
        'last_activity' => $lastActivity,
        'tiers' => $tiers,
        'recommendations' => array_slice($recommendations, 0, 6),
        'problems' => $problems,
    );
}

// 领域顺序是站点约定；知识地图和主页画像必须用同一份。
function kg_domain_order() {
    return array('编程基础', '基础算法', '数据结构', '搜索', '动态规划', '数学', '字符串算法', '进阶专题');
}

// 领域掌握度 = 下辖知识点掌握度的简单平均（无知识点的节点不计入）。
// 知识地图与主页画像共用这一处舍入，避免两页显示不同的数字。
function kg_domain_mastery($scores) {
    return count($scores) ? intval(round(array_sum($scores) / count($scores))) : 0;
}

function kg_sort_domains($domains) {
    $order = kg_domain_order();
    usort($domains, function ($a, $b) use ($order) {
        $ai = array_search($a['name'], $order, true);
        $bi = array_search($b['name'], $order, true);
        $ai = $ai === false ? count($order) : $ai;
        $bi = $bi === false ? count($order) : $bi;
        if ($ai === $bi) return strcmp($a['name'], $b['name']);
        return $ai - $bi;
    });
    return $domains;
}

// ---------- 目录索引：把四张表的原始行整理成节点视角的结构 ----------

function kg_index_nodes($nodeRows) {
    $nodes = array();
    $nodeIdToSlug = array();
    $domainCounts = array();
    foreach ((array)$nodeRows as $row) {
        $slug = $row['slug'];
        $nodes[$slug] = array(
            'id' => intval($row['id']), 'slug' => $slug, 'name' => $row['name'],
            'domain' => $row['domain'], 'description' => $row['description'],
            'sort_order' => intval($row['sort_order']), 'tags' => array(), 'aliases' => array(),
        );
        $nodeIdToSlug[intval($row['id'])] = $slug;
        if (!isset($domainCounts[$row['domain']])) $domainCounts[$row['domain']] = 0;
        $domainCounts[$row['domain']]++;
    }
    return array('nodes' => $nodes, 'nodeIdToSlug' => $nodeIdToSlug, 'domainCounts' => $domainCounts);
}

function kg_index_tags($mappingRows, $aliasRows, $nodes, $nodeIdToSlug) {
    $tagToNodes = array();
    $catalogTags = array();
    foreach ((array)$mappingRows as $row) {
        $nodeId = intval($row['node_id']);
        if (!isset($nodeIdToSlug[$nodeId])) continue;
        $slug = $nodeIdToSlug[$nodeId];
        $tag = kg_category_key($row['content-1'], $row['content-2']);
        $nodes[$slug]['tags'][] = array('id' => intval($row['category_id']), 'name' => $tag);
        if (!isset($tagToNodes[$tag])) $tagToNodes[$tag] = array();
        $tagToNodes[$tag][$slug] = true;
        $catalogTags[$tag] = true;
    }
    foreach ((array)$aliasRows as $row) {
        $nodeId = intval($row['node_id']);
        if (!isset($nodeIdToSlug[$nodeId])) continue;
        $slug = $nodeIdToSlug[$nodeId];
        $tag = trim($row['tag_text']);
        if ($tag === '') continue;
        $nodes[$slug]['aliases'][] = $tag;
        if (!isset($tagToNodes[$tag])) $tagToNodes[$tag] = array();
        $tagToNodes[$tag][$slug] = true;
        $catalogTags[$tag] = true;
    }
    return array('nodes' => $nodes, 'tagToNodes' => $tagToNodes, 'catalogTags' => $catalogTags);
}

function kg_index_problems($problemRows, $tagToNodes, $slugs, $acceptedUsers = array()) {
    $nodeProblems = array();
    foreach ($slugs as $slug) $nodeProblems[$slug] = array();
    $allObservedTags = array();
    $mappedProblemCount = 0;
    $blankTagProblemCount = 0;
    $unmappedProblems = array();
    foreach ((array)$problemRows as $row) {
        $pid = intval($row['problem_id']);
        $problem = array(
            'id' => $pid, 'title' => $row['title'],
            'accepted' => intval($row['accepted']), 'submitted' => intval($row['submit']),
            'difficulty' => kg_problem_difficulty(
                $row['accepted'], $row['submit'],
                isset($acceptedUsers[$pid]) ? intval($acceptedUsers[$pid]) : null
            ),
        );
        $problemTags = kg_split_problem_tags($row['source']);
        if (!count($problemTags)) $blankTagProblemCount++;
        foreach ($problemTags as $tag) {
            $allObservedTags[$tag] = isset($allObservedTags[$tag]) ? $allObservedTags[$tag] + 1 : 1;
        }
        $matched = kg_match_tag_nodes($problemTags, $tagToNodes);
        if (count($matched)) $mappedProblemCount++;
        else $unmappedProblems[] = array('id' => intval($row['problem_id']), 'title' => $row['title'], 'tags' => $problemTags);
        foreach ($matched as $slug => $_) $nodeProblems[$slug][] = $problem;
    }
    return array(
        'nodeProblems' => $nodeProblems,
        'allObservedTags' => $allObservedTags,
        'mappedProblemCount' => $mappedProblemCount,
        'blankTagProblemCount' => $blankTagProblemCount,
        'unmappedProblems' => $unmappedProblems,
    );
}

// ---------- 数据库读取 ----------

// 四张表的原始行。知识点目录和题目清单整站共用，主页画像每个访客都会读一次，
// 所以允许按需缓存（知识地图/管理页仍然每次读最新数据，方便改完标签立刻生效）。
function kg_load_catalog_rows($useCache = false) {
    // 缓存键带上站点名和域名，和页缓存一样避免同机多站点互相污染。
    global $OJ_NAME;
    $cacheKey = 'kg_catalog_v1_'.(isset($OJ_NAME) ? $OJ_NAME : '').'_'.(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    if ($useCache && function_exists('cache_get')) {
        $cached = cache_get($cacheKey);
        if (is_array($cached) && count($cached) === 4) return $cached;
    }
    $problemRows = pdo_query("SELECT problem_id,title,source,submit,accepted FROM problem WHERE defunct='N' ORDER BY problem_id");
    if (is_array($problemRows)) {
        $problemStats = kg_problem_stats_map();
        foreach ($problemRows as &$problemRow) {
            $pid = intval($problemRow['problem_id']);
            if (!isset($problemStats[$pid])) continue;
            $problemRow['submit'] = $problemStats[$pid]['submit'];
            $problemRow['accepted'] = $problemStats[$pid]['accepted'];
        }
        unset($problemRow);
    }
    $rows = array(
        pdo_query("SELECT id,slug,name,domain,description,sort_order FROM knowledge_node WHERE status=1 ORDER BY domain,sort_order,id"),
        pdo_query("SELECT m.node_id,c.id category_id,c.`content-1`,c.`content-2` FROM knowledge_node_category m JOIN category c ON c.id=m.category_id AND c.status=0 JOIN knowledge_node n ON n.id=m.node_id AND n.status=1 ORDER BY m.node_id,c.priority,c.id"),
        pdo_query("SELECT a.node_id,a.tag_text FROM knowledge_node_tag_alias a JOIN knowledge_node n ON n.id=a.node_id AND n.status=1 ORDER BY a.tag_text,a.node_id"),
        $problemRows,
    );
    // 只要有一条读失败就不写缓存，避免把一次数据库抖动固定 60 秒。
    foreach ($rows as $row) {
        if ($row === false) return $rows;
    }
    if ($useCache && function_exists('cache_set')) cache_set($cacheKey, $rows, 60);
    return $rows;
}

// 所有题目的实时提交统计（含去重 AC 用户数）。与题目页、题库列表共用同一口径，
// 按站点缓存 5 分钟，避免知识地图/主页画像每次请求都扫一遍 solution 表。
function kg_problem_stats_map() {
    static $memo = null;
    if ($memo !== null) return $memo;
    global $OJ_NAME;
    $cacheKey = 'kg_problem_stats_v1_'.(isset($OJ_NAME) ? $OJ_NAME : '').'_'.(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    if (function_exists('cache_get')) {
        $cached = cache_get($cacheKey);
        if (is_array($cached)) {
            $memo = $cached;
            return $memo;
        }
    }
    $problemRows = pdo_query("SELECT problem_id FROM problem WHERE defunct='N'");
    if (!is_array($problemRows)) return array();
    $ids = array();
    foreach ($problemRows as $row) {
        $pid = intval($row['problem_id']);
        if ($pid > 0) $ids[$pid] = true;
    }
    $stats = oj_problem_stats_for_ids(array_keys($ids));
    // 聚合失败时不写缓存，也不记住空结果，让下一次请求重新尝试。
    if ($stats === false) return array();
    if (function_exists('cache_set')) cache_set($cacheKey, $stats, 300);
    $memo = $stats;
    return $memo;
}

// 每道题去重后的 AC 用户数；数据来自 kg_problem_stats_map()，与题库列表同口径。
function kg_problem_accepted_user_counts() {
    $counts = array();
    foreach (kg_problem_stats_map() as $problemId => $stats) {
        $counts[intval($problemId)] = intval($stats['accepted_users']);
    }
    return $counts;
}

function kg_user_results($userId) {
    $userResults = array();
    if ($userId === null || $userId === '') return $userResults;
    $rows = pdo_query("SELECT problem_id,COUNT(*) attempts,MAX(result=4) accepted,MAX(in_date) last_activity FROM solution WHERE user_id=? GROUP BY problem_id", $userId);
    foreach ((array)$rows as $row) {
        $userResults[intval($row['problem_id'])] = array(
            'attempts' => intval($row['attempts']), 'accepted' => intval($row['accepted']) === 1,
            'last_activity' => $row['last_activity'],
        );
    }
    return $userResults;
}

// 只用于推荐：比赛进行中的题和私有比赛的题不能出现在主页推荐里。
function kg_public_problem_ids() {
    require_once __DIR__.'/practice.inc.php';
    $ids = array();
    $rows = pdo_query("SELECT p.problem_id FROM problem p WHERE ".practice_public_sql());
    foreach ((array)$rows as $row) $ids[intval($row['problem_id'])] = true;
    return $ids;
}

function kg_prerequisite_map($nodeIdToSlug) {
    $map = array();
    $rows = pdo_query("SELECT e.source_node_id,e.target_node_id FROM knowledge_edge e JOIN knowledge_node s ON s.id=e.source_node_id AND s.status=1 JOIN knowledge_node t ON t.id=e.target_node_id AND t.status=1 WHERE e.relation='prerequisite'");
    if ($rows === false) return false;
    foreach ((array)$rows as $row) {
        $source = isset($nodeIdToSlug[intval($row['source_node_id'])]) ? $nodeIdToSlug[intval($row['source_node_id'])] : null;
        $target = isset($nodeIdToSlug[intval($row['target_node_id'])]) ? $nodeIdToSlug[intval($row['target_node_id'])] : null;
        if (!$source || !$target) continue;
        $map[$target][] = $source;
    }
    return $map;
}

// ---------- 知识地图 ----------

function kg_load_graph($userId = null) {
    list($nodeRows, $mappingRows, $aliasRows, $problemRows) = kg_load_catalog_rows();

    $index = kg_index_nodes($nodeRows);
    $nodes = $index['nodes'];
    $nodeIdToSlug = $index['nodeIdToSlug'];
    $domains = array();
    foreach ($index['domainCounts'] as $name => $count) $domains[$name] = array('name' => $name, 'node_count' => $count);

    $tagIndex = kg_index_tags($mappingRows, $aliasRows, $nodes, $nodeIdToSlug);
    $nodes = $tagIndex['nodes'];
    $tagToNodes = $tagIndex['tagToNodes'];
    $catalogTags = $tagIndex['catalogTags'];

    // 给每个知识点附上可视化规格（可能多个），前端据此显示「看动画」入口
    require_once(__DIR__ . '/viz.inc.php');
    foreach ($nodes as $slug => $node) {
        $nodes[$slug]['viz'] = viz_slug_specs($slug);
    }

    $probIndex = kg_index_problems($problemRows, $tagToNodes, array_keys($nodes), kg_problem_accepted_user_counts());
    $nodeProblems = $probIndex['nodeProblems'];

    $userResults = kg_user_results($userId);

    foreach ($nodes as $slug => &$node) {
        $progress = kg_user_node_progress($nodeProblems[$slug], $userResults);
        if ($userId === null || $userId === '') {
            foreach ($progress['problems'] as &$problem) {
                unset($problem['user_status'], $problem['attempts']);
            }
            unset($problem);
            $progress['attempted_count'] = null;
            $progress['accepted_count'] = null;
            $progress['completion'] = null;
            $progress['mastery'] = null;
            $progress['state'] = 'anonymous';
            $progress['recommendations'] = array_slice($progress['problems'], 0, 6);
        }
        $node['progress'] = $progress;
    }
    unset($node);

    $edges = array();
    foreach (pdo_query("SELECT e.source_node_id,e.target_node_id,e.relation FROM knowledge_edge e JOIN knowledge_node s ON s.id=e.source_node_id AND s.status=1 JOIN knowledge_node t ON t.id=e.target_node_id AND t.status=1 ORDER BY e.relation,e.source_node_id,e.target_node_id") as $row) {
        $source = isset($nodeIdToSlug[intval($row['source_node_id'])]) ? $nodeIdToSlug[intval($row['source_node_id'])] : null;
        $target = isset($nodeIdToSlug[intval($row['target_node_id'])]) ? $nodeIdToSlug[intval($row['target_node_id'])] : null;
        if ($source && $target) $edges[] = array('source' => $source, 'target' => $target, 'relation' => $row['relation']);
    }

    $unmappedTags = array();
    foreach ($probIndex['allObservedTags'] as $tag => $count) {
        if (!isset($catalogTags[$tag])) $unmappedTags[] = array('name' => $tag, 'problem_count' => $count);
    }
    usort($unmappedTags, function ($a, $b) { return $b['problem_count'] - $a['problem_count']; });

    $domainList = kg_sort_domains(array_values($domains));
    foreach ($domainList as &$domain) {
        $domainProblems = array();
        $fallbackCount = 0;
        $domain['mastery'] = $userId ? 0 : null;
        $scores = array();
        foreach ($nodes as $node) {
            if ($node['domain'] !== $domain['name']) continue;
            if (isset($node['progress']['problems']) && is_array($node['progress']['problems'])) {
                foreach ($node['progress']['problems'] as $problem) {
                    $problemId = intval($problem['id']);
                    if ($problemId > 0) $domainProblems[$problemId] = true;
                }
            } else {
                $fallbackCount += intval($node['progress']['problem_count']);
            }
            if ($userId && $node['progress']['problem_count']) $scores[] = $node['progress']['mastery'];
        }
        $domain['problem_count'] = count($domainProblems) + $fallbackCount;
        if ($userId) $domain['mastery'] = kg_domain_mastery($scores);
    }
    unset($domain);

    return array(
        'authenticated' => $userId !== null && $userId !== '',
        'domains' => $domainList,
        'nodes' => array_values($nodes),
        'edges' => $edges,
        'governance' => array(
            'active_problem_count' => count($problemRows),
            'mapped_problem_count' => $probIndex['mappedProblemCount'],
            'unmapped_problem_count' => count($problemRows) - $probIndex['mappedProblemCount'],
            'blank_tag_problem_count' => $probIndex['blankTagProblemCount'],
            'coverage' => count($problemRows) ? intval(round(100 * $probIndex['mappedProblemCount'] / count($problemRows))) : 100,
            'unmapped_tag_count' => count($unmappedTags),
            'unmapped_tags' => array_slice($unmappedTags, 0, 30),
            'unmapped_problems' => array_slice($probIndex['unmappedProblems'], 0, 100),
        ),
    );
}

// ---------- 学生主页：学生个人画像 + 推荐 ----------

function kg_domain_summary($nodes, $nodeProgress, $domainCounts) {
    $rows = array();
    $domainProblems = array();
    $fallback = array();
    $hasDetail = array();
    foreach ($domainCounts as $name => $count) {
        $rows[$name] = array(
            'name' => $name, 'node_count' => $count,
            'problem_count' => 0, 'attempted' => 0, 'accepted' => 0, 'mastery' => 0,
            'coverage' => 0, 'completion' => 0, 'state' => 'untouched',
        );
        $domainProblems[$name] = array();
        $fallback[$name] = array('problem_count' => 0, 'attempted' => 0, 'accepted' => 0);
        $hasDetail[$name] = false;
    }
    $scores = array();
    foreach ($nodes as $slug => $node) {
        $name = $node['domain'];
        if (!isset($rows[$name])) continue;
        $progress = $nodeProgress[$slug];
        if (intval($progress['problem_count'])) $scores[$name][] = intval($progress['mastery']);
        if (isset($progress['problems']) && is_array($progress['problems'])) {
            $hasDetail[$name] = true;
            foreach ($progress['problems'] as $problem) {
                $pid = intval($problem['id']);
                if ($pid <= 0) continue;
                $status = isset($problem['user_status']) ? $problem['user_status'] : 'unseen';
                if (!isset($domainProblems[$name][$pid])) {
                    $domainProblems[$name][$pid] = $status;
                } elseif ($status === 'accepted') {
                    $domainProblems[$name][$pid] = 'accepted';
                } elseif ($status === 'attempted' && $domainProblems[$name][$pid] === 'unseen') {
                    $domainProblems[$name][$pid] = 'attempted';
                }
            }
        } else {
            // 兼容没有逐题明细的调用方：退化为按知识点累加。
            $fallback[$name]['problem_count'] += intval($progress['problem_count']);
            $fallback[$name]['attempted'] += intval($progress['attempted_count']);
            $fallback[$name]['accepted'] += intval($progress['accepted_count']);
        }
    }
    foreach ($rows as $name => &$row) {
        // 一道题可能同时挂在同领域的多个知识点下；领域题目数按 problem_id 去重，
        // 否则“已完成 x/y 题”和完成百分比会把同一道题重复计算。
        if ($hasDetail[$name]) {
            $row['problem_count'] = count($domainProblems[$name]);
            $row['attempted'] = 0;
            $row['accepted'] = 0;
            foreach ($domainProblems[$name] as $status) {
                if ($status !== 'unseen') $row['attempted']++;
                if ($status === 'accepted') $row['accepted']++;
            }
        } else {
            $row['problem_count'] = $fallback[$name]['problem_count'];
            $row['attempted'] = $fallback[$name]['attempted'];
            $row['accepted'] = $fallback[$name]['accepted'];
        }
        $row['mastery'] = kg_domain_mastery(isset($scores[$name]) ? $scores[$name] : array());
        $row['coverage'] = $row['problem_count'] > 0 ? intval(round(100 * $row['attempted'] / $row['problem_count'])) : 0;
        // 个人画像展示的题目百分比：做完（已通过）的题数 ÷ 该领域关联题总数。
        $row['completion'] = $row['problem_count'] > 0 ? intval(round(100 * $row['accepted'] / $row['problem_count'])) : 0;
        // untouched 仍会列出；thin 有做题记录但不参与强弱结论（样本不足 3 题）。
        if ($row['attempted'] === 0) $row['state'] = 'untouched';
        else if ($row['attempted'] < 3) $row['state'] = 'thin';
        else $row['state'] = 'sampled';
    }
    unset($row);
    return kg_sort_domains(array_values($rows));
}

function kg_profile_verdict($domains) {
    $sampled = array();
    $drawn = 0;
    $mastered = 0;
    foreach ($domains as $domain) {
        if ($domain['attempted'] > 0) $drawn++;
        if ($domain['attempted'] >= 3) {
            $sampled[] = $domain;
            if ($domain['mastery'] >= 60) $mastered++;
        }
    }
    $weak = null;
    $strong = null;
    // 只有一个领域有足够样本时没有比较对象；mastery 全部并列时 weak/strong
    // 也会选中同一个领域，同样没有比较意义，这两种情况都不下强弱结论。
    if (count($sampled) >= 2) {
        foreach ($sampled as $domain) {
            if ($weak === null || $domain['mastery'] < $weak['mastery']
                || ($domain['mastery'] === $weak['mastery'] && $domain['problem_count'] > $weak['problem_count'])) {
                $weak = $domain;
            }
            if ($strong === null || $domain['mastery'] > $strong['mastery']
                || ($domain['mastery'] === $strong['mastery'] && $domain['problem_count'] > $strong['problem_count'])) {
                $strong = $domain;
            }
        }
        if ($weak !== null && $strong !== null && $weak['name'] === $strong['name']) {
            $weak = null;
            $strong = null;
        }
        // 最低分也达到 60% 时，没有需要补的弱项，不要把已掌握领域标成「最该练」。
        if ($weak !== null && $weak['mastery'] >= 60) $weak = null;
    }
    return array(
        'weak' => $weak,
        'strong' => $strong,
        'sampled_count' => count($sampled),
        'drawn_count' => $drawn,
        'mastered_count' => $mastered,
        'domain_count' => count($domains),
    );
}

// 推荐先落在「练过但掌握低」的领域；全都不低时，先补还没开始的领域。
function kg_recommend_domain_order($domains) {
    $sampled = array();
    $rest = array();
    foreach ($domains as $domain) {
        if ($domain['attempted'] >= 3) $sampled[] = $domain;
        else $rest[] = $domain;
    }
    $byWeakness = function ($a, $b) {
        if ($a['mastery'] !== $b['mastery']) return $a['mastery'] - $b['mastery'];
        if ($a['problem_count'] !== $b['problem_count']) return $b['problem_count'] - $a['problem_count'];
        return strcmp($a['name'], $b['name']);
    };
    usort($sampled, $byWeakness);
    usort($rest, $byWeakness);
    $order = (count($sampled) && $sampled[0]['mastery'] >= 60) ? array_merge($rest, $sampled) : array_merge($sampled, $rest);
    $names = array();
    foreach ($order as $domain) $names[] = $domain['name'];
    return $names;
}

function kg_prereq_ready($slug, $prereq, $nodeMastery) {
    if (empty($prereq[$slug])) return true;
    foreach ($prereq[$slug] as $source) {
        if (!isset($nodeMastery[$source]) || $nodeMastery[$source] < 60) return false;
    }
    return true;
}

function kg_domain_candidates($domainName, $domainSlugs, $nodes, $nodeProgress, $nodeProblems, $userResults, $publicIds, $prereq, $nodeMastery, $useGate) {
    $candidates = array();
    if (empty($domainSlugs[$domainName])) return $candidates;
    $seen = array();
    foreach ($domainSlugs[$domainName] as $slug) {
        if (!isset($nodes[$slug])) continue;
        if ($useGate && !kg_prereq_ready($slug, $prereq, $nodeMastery)) continue;
        $attempted = intval($nodeProgress[$slug]['attempted_count']);
        foreach ($nodeProblems[$slug] as $problem) {
            $pid = intval($problem['id']);
            if (isset($seen[$pid])) continue;
            if (!isset($publicIds[$pid])) continue;
            $result = isset($userResults[$pid]) ? $userResults[$pid] : null;
            if ($result && $result['accepted']) continue;
            $seen[$pid] = true;
            $candidates[] = array(
                'id' => $pid,
                'title' => $problem['title'],
                'difficulty' => $problem['difficulty'],
                'status' => $result ? 'retry' : 'new',
                'node_name' => $nodes[$slug]['name'],
                'node_attempted' => $attempted,
                'last_activity' => $result ? (string)$result['last_activity'] : '',
            );
        }
    }
    return $candidates;
}

// 2 道新题 + 1 道再战；某一类不够时用另一类补满，始终不超过 $limit。
function kg_rank_problems($candidates, $limit = 3, $maxNew = 2, $maxRetry = 1) {
    usort($candidates, function ($a, $b) {
        $statusRank = array('new' => 0, 'retry' => 1);
        $sa = isset($statusRank[$a['status']]) ? $statusRank[$a['status']] : 2;
        $sb = isset($statusRank[$b['status']]) ? $statusRank[$b['status']] : 2;
        if ($sa !== $sb) return $sa - $sb;
        $tiers = array('easy' => 0, 'medium' => 1, 'hard' => 2);
        $da = isset($tiers[$a['difficulty']]) ? $tiers[$a['difficulty']] : 3;
        $db = isset($tiers[$b['difficulty']]) ? $tiers[$b['difficulty']] : 3;
        if ($da !== $db) return $da - $db;
        if ($a['node_attempted'] !== $b['node_attempted']) return $b['node_attempted'] - $a['node_attempted'];
        return intval($a['id']) - intval($b['id']);
    });
    $picked = array();
    $seen = array();
    $newCount = 0;
    $retryCount = 0;
    foreach ($candidates as $candidate) {
        if (count($picked) >= $limit) break;
        $id = intval($candidate['id']);
        if (isset($seen[$id])) continue;
        if ($candidate['status'] === 'retry') {
            if ($retryCount >= $maxRetry) continue;
            $retryCount++;
        } else {
            if ($newCount >= $maxNew) continue;
            $newCount++;
        }
        $seen[$id] = true;
        $picked[] = $candidate;
    }
    foreach ($candidates as $candidate) {
        if (count($picked) >= $limit) break;
        $id = intval($candidate['id']);
        if (isset($seen[$id])) continue;
        $seen[$id] = true;
        $picked[] = $candidate;
    }
    return $picked;
}

function kg_student_profile($userId, $withRecommendations = true) {
    $empty = array(
        'domains' => array(), 'verdict' => kg_profile_verdict(array()), 'recommendations' => array(),
        'recommend_domain' => null, 'recommend_domain_row' => null, 'gated' => true,
    );
    if ($userId === null || $userId === '') return $empty;

    list($nodeRows, $mappingRows, $aliasRows, $problemRows) = kg_load_catalog_rows(true);
    $index = kg_index_nodes($nodeRows);
    if (!count($index['nodes'])) return $empty;
    $nodes = $index['nodes'];
    $nodeIdToSlug = $index['nodeIdToSlug'];

    $tagIndex = kg_index_tags($mappingRows, $aliasRows, $nodes, $nodeIdToSlug);
    $nodes = $tagIndex['nodes'];

    $probIndex = kg_index_problems($problemRows, $tagIndex['tagToNodes'], array_keys($nodes), kg_problem_accepted_user_counts());
    $userResults = kg_user_results($userId);

    $nodeProgress = array();
    $nodeMastery = array();
    foreach ($nodes as $slug => $node) {
        $nodeProgress[$slug] = kg_user_node_progress($probIndex['nodeProblems'][$slug], $userResults);
        $nodeMastery[$slug] = intval($nodeProgress[$slug]['mastery']);
    }

    $domains = kg_domain_summary($nodes, $nodeProgress, $index['domainCounts']);
    $verdict = kg_profile_verdict($domains);

    $recommendations = array();
    $recommendDomain = null;
    $recommendRow = null;
    $gated = true;

    // 推荐只给登录用户看；匿名访客跳过公开题和前置关系查询，不白跑两条全量 SQL。
    if ($withRecommendations) {
        $domainSlugs = array();
        foreach ($nodes as $slug => $node) $domainSlugs[$node['domain']][] = $slug;

        $publicIds = kg_public_problem_ids();
        $prereq = kg_prerequisite_map($nodeIdToSlug);
        $prereqUnavailable = ($prereq === false);
        if ($prereqUnavailable) $prereq = array();

        $order = kg_recommend_domain_order($domains);
        // 前置关系读取失败时不假装「前置都已通过」：跳过门槛轮，直接走不带门槛的兜底。
        $gateOptions = $prereqUnavailable ? array(false) : array(true, false);
        // 先按前置门槛；整站都被门槛挡住时去掉门槛兜底，宁可推一道「建议先补前置」的题也不留空白。
        foreach ($gateOptions as $useGate) {
            foreach ($order as $domainName) {
                $candidates = kg_domain_candidates($domainName, $domainSlugs, $nodes, $nodeProgress, $probIndex['nodeProblems'], $userResults, $publicIds, $prereq, $nodeMastery, $useGate);
                $picked = kg_rank_problems($candidates, 3);
                if (count($picked)) {
                    $recommendations = $picked;
                    $recommendDomain = $domainName;
                    $gated = $useGate;
                    break 2;
                }
            }
        }

        foreach ($domains as $domain) {
            if ($recommendDomain !== null && $domain['name'] === $recommendDomain) { $recommendRow = $domain; break; }
        }
    }

    return array(
        'domains' => $domains,
        'verdict' => $verdict,
        'recommendations' => $recommendations,
        'recommend_domain' => $recommendDomain,
        'recommend_domain_row' => $recommendRow,
        'gated' => $gated,
    );
}

?>
