<?php $show_title="用户主页 - $OJ_NAME"; include("template/$OJ_TEMPLATE/header.php"); ?>
<link rel="stylesheet" href="./template/sta_sty/layui/css/layui.css">
<script src="./template/sta_sty/layui/layui.js"></script>
<script src="./template/sta_sty/js/echarts.min.js"></script>
    <style>
        #main1 {
            height: 30vw;
        }

        #main2 {
            height: 20vw;
        }

        @media only screen and (max-width: 600px) {
            #main1 {
                height: 75vw;
            }

            #main2 {
                height: 80vw;
            }
        }

        @media only screen and (max-width: 900px) {
            #main2 {
                height: 40vw;
            }
        }
        /* ---- 知识点画像 ---- */
        .kgp-head{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .kgp-head a{color:#245dd8;text-decoration:none;font-size:12px;white-space:nowrap}
        .kgp-badge{display:inline-block;background:#eef3ff;color:#245dd8;border:1px solid #d5e1fb;
            border-radius:999px;padding:2px 8px;font-size:11.5px;font-weight:600;line-height:1.5;vertical-align:1px}
        .kgp-verdict{font-size:12.5px;line-height:1.85;margin:8px 0 0;color:#25344a}
        .kgp-verdict .k{color:#596a82}
        .kgp-weak{color:#b4392c;font-weight:600}
        .kgp-strong{color:#1f7a4d;font-weight:600}
        .kgp-chart{height:290px;margin-top:0}
        .kgp-legend{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:11.5px;color:#596a82;margin-top:0}
        .kgp-legend i{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:5px;vertical-align:1px}
        .kgp-legend .dot-fill{background:#245dd8}
        .kgp-legend .dot-ref{background:none;border-top:2px dashed #b9c5d6;border-radius:0;height:0;width:14px;vertical-align:4px}
        .kgp-legend .dot-none{background:#c2cbd8}
        .kgp-note{font-size:11.5px;color:#7b8a9e;line-height:1.7;margin:7px 0 0}
        .kgp-muted{color:#7b8a9e;font-size:13px;line-height:1.8;margin:4px 0}
        .kgp-empty{border:1px dashed #cfd9e6;border-radius:8px;background:#fbfcfe;padding:22px 16px;
            text-align:center;color:#596a82;font-size:13px;line-height:1.8}
        .kgp-empty .big{display:block;font-size:14.5px;color:#25344a;font-weight:600;margin-bottom:4px}
        .kgp-empty .btn{border:1px solid #245dd8;color:#245dd8;background:#fff;border-radius:6px;
            padding:6px 14px;font-size:13px;text-decoration:none;display:inline-block;margin-top:10px}
        .kgp-count{font-size:13px;color:#596a82;line-height:1.8;margin:4px 0}
        .kgp-count b{color:#25344a;font-size:15px;font-variant-numeric:tabular-nums}
        .kgp-bars{display:grid;gap:8px;margin-top:10px}
        .kgp-bar{display:grid;grid-template-columns:56px 1fr 44px;gap:8px;align-items:center;font-size:12px;color:#596a82}
        .kgp-bar-track{height:6px;background:#eef2f8;border-radius:999px;overflow:hidden}
        .kgp-bar-track i{display:block;height:100%;background:#245dd8;border-radius:inherit}
        .kgp-bar-score{text-align:right;font-variant-numeric:tabular-nums;color:#25344a}
        /* ---- 题目小框：尝试过 / 已通过 / 为你推荐 三个板块共用同一形态 ---- */
        .prob-list{display:flex;flex-wrap:wrap;gap:6px}
        .prob-chip{display:inline-flex;align-items:center;gap:7px;max-width:100%;
            border:1px solid #e6ebf3;border-radius:4px;padding:3px 9px;font-size:12.5px;line-height:1.55;
            color:#25344a;text-decoration:none;background:#fff}
        a.prob-chip:hover{border-color:#c3d3f0;background:#fafcff}
        .prob-link{display:inline-flex;align-items:center;gap:7px;min-width:0;color:inherit;text-decoration:none}
        .prob-link:hover .prob-name{color:#245dd8}
        .prob-id{color:#245dd8;font-weight:600;font-variant-numeric:tabular-nums;flex:none}
        .prob-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:170px}
        .prob-count{color:#9aa8ba;font-size:11.5px;text-decoration:none;flex:none}
        .prob-count:hover{color:#245dd8}
        .prob-tag{font-size:10.5px;line-height:1.5;padding:1px 6px;border-radius:3px;white-space:nowrap;flex:none}
        .prob-tag-new{background:#eef3ff;color:#245dd8;border:1px solid #d5e1fb}
        .prob-tag-retry{background:#fff6e8;color:#a86a12;border:1px solid #f2dcb8}
        .rec-why{font-size:12.5px;color:#596a82;background:#f7f9fc;border:1px solid #e6ebf3;
            border-radius:6px;padding:8px 10px;margin:0 0 10px;line-height:1.65}
        .rec-why b{color:#25344a}
        .rec-foot{font-size:11.5px;color:#7b8a9e;margin-top:10px;padding-top:8px;border-top:1px dashed #e6ebf3}
        .rec-foot a{color:#245dd8;text-decoration:none}
    </style>
<div class="oj-page-heading"><h1>用户主页</h1>
<?php if (isset($_SESSION[$OJ_NAME.'_user_id']) && $_SESSION[$OJ_NAME.'_user_id'] === $user) { ?>
    <div class="oj-page-actions">
        <a class="ui basic button" href="adventure.php?tab=memoir">我的解题回忆录</a>
        <?php if (isset($_SESSION[$OJ_NAME.'_administrator'])) { ?>
        <a class="ui primary button oj-editorial-review-link" href="solutions.php?tab=review" aria-label="审核题解<?php if (!empty($oj_editorial_pending)) echo '，'.$oj_editorial_pending.'篇待审核'; ?>" title="<?php echo (int)($oj_editorial_pending ?? 0); ?> 篇待审核题解">审核题解<?php if (!empty($oj_editorial_pending)) { ?> <span class="ui red empty circular label oj-editorial-dot" aria-hidden="true"></span><?php } ?></a>
        <?php } ?>
    </div>
<?php } ?>
</div>
<?php
$sql="SELECT COUNT(distinct date_format(time,'%Y-%m-%d')) as days FROM `loginlog` WHERE user_id=?";
$result = pdo_query( $sql, $user);
$days = !empty($result[0]['days']) ? $result[0]['days'] : 0;

function format_date($time){
    $t=time()-$time;
    $f=array(
        '31536000'=>'年',
        '2592000'=>'个月',
        '604800'=>'星期',
        '86400'=>'天',
        '3600'=>'小时',
        '60'=>'分钟',
        '1'=>'秒'
    );
    foreach ($f as $k=>$v)    {
        if (0 !=$c=floor($t/(int)$k)) {
            return $c.$v.'前';
        }
    }
    return '刚刚';
}
$sql = "SELECT UNIX_TIMESTAMP(time) as time FROM `loginlog` WHERE user_id=? ORDER BY time DESC LIMIT 1";
$result = pdo_query($sql, $user);
$last_time = !empty($result[0]['time']) ? $result[0]['time'] : time();
?>

<div class="oj-profile">
    <div style="padding: 1px;">
        <div class="layui-row layui-col-space16">
            <!--            <div class="layui-col-md12">-->
            <!--                <div style="height: 5px;"></div>-->
            <!--            </div>-->
            <div class="layui-col-md4">
                <div class="layui-card">
                    <div class="layui-card-header">用户信息</div>
                    <div class="blurring dimmable image" id="avatar_container" style="float:left;">
                        <?php $default = ""; $grav_url = "/upload/anonymous.png"; ?>
                        <?php
                        // 如果email填写的是qq邮箱，取QQ头像显示
                        $qq = "";
                        if ($qq_num != "") $qq = $qq_num;
                        else {
                            $qq=stripos($email,"@qq.com");
                            $qq=urlencode(substr($email,0,$qq));
                        }
                        if($qq>0){
                            $grav_url="https://q1.qlogo.cn/g?b=qq&nk=$qq&s=5";
                        }
                        ?>
                        <img alt="用户头像" width="85" height="85" style="height:85px; margin-left:20px;  margin-right:20px; margin-top: 15px;" src="<?php echo $grav_url; ?>">
                    </div>
                    <div class="layui-card-body" style="position: relative; padding-bottom: 1px;">
                        学号: <?php echo htmlentities($user, ENT_QUOTES, "UTF-8") ?><br>
                        姓名: <?php echo htmlentities($nick, ENT_QUOTES, "UTF-8") ?><br>
                        班级: <?php echo htmlentities($school, ENT_QUOTES, "UTF-8") ?><br>
                        邮箱: <?php echo htmlentities($email, ENT_QUOTES, "UTF-8") ?>
                    </div>
                    <div class="layui-card-body" style="padding-top: 1px;">
                        <table class="layui-table" lay-even lay-skin="nob">
                            <tbody style="font-size: 14px; font-weight: normal">

                            <tr>
                                <th>距离上次登录:</th>
                                <th><?php echo format_date($last_time) ?></th>
                            </tr>
                            <tr>
                                <th>累计登录天数:</th>
                                <th><?php echo $days ?></th>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php
                // ---- 知识点画像：与知识地图共用掌握度口径 ----
                $kg_verdict = $kg_profile ? $kg_profile['verdict'] : null;
                $kg_map_link = 'knowledge_graph.php';
                if ($kg_verdict && $kg_verdict['weak']) {
                    $kg_map_link .= '?domain=' . urlencode($kg_verdict['weak']['name']);
                }
                $kg_radar = array();
                if ($kg_profile) {
                    foreach ($kg_profile['domains'] as $kg_domain) {
                        if ($kg_domain['attempted'] === 0) continue; // 未开始的领域不画进多边形，避免顶点落在圆心
                        $kg_radar[] = array(
                            'name' => $kg_domain['name'], 'short' => $kg_domain['short'],
                            'score' => intval($kg_domain['mastery']),
                            'attempted' => intval($kg_domain['attempted']),
                            'total' => intval($kg_domain['problem_count']),
                        );
                    }
                }
                $kg_weak_name = ($kg_verdict && $kg_verdict['weak']) ? $kg_verdict['weak']['name'] : '';
                $kg_untouched = array();
                if ($kg_profile) {
                    foreach ($kg_profile['domains'] as $kg_domain) {
                        if ($kg_domain['attempted'] === 0) $kg_untouched[] = $kg_domain['name'];
                    }
                }
                ?>
                <?php if ($kg_profile && count($kg_profile['domains'])) { ?>
                <div class="layui-card" style="margin-top: 16px;">
                    <div class="layui-card-header kgp-head">
                        <span>知识点画像 <span class="kgp-badge" title="至少做过 3 道关联题、且掌握度达到 60% 的知识领域个数">已掌握 <?php echo intval($kg_verdict['mastered_count']); ?> / <?php echo intval($kg_verdict['domain_count']); ?> 领域</span></span>
                        <?php if ($kg_is_owner) { ?><a href="<?php echo htmlentities($kg_map_link, ENT_QUOTES, 'UTF-8'); ?>">知识地图 →</a><?php } ?>
                    </div>
                    <div class="layui-card-body">
                        <?php if (!count($kg_radar)) { ?>
                            <div class="kgp-empty">
                                <span class="big">还没有可画像的练习记录</span>
                                做过带知识点标签的题，这里才会长出一张能力图；同一领域积累到 3 道题后才会给出强弱结论。
                                <?php if ($kg_is_owner) { ?><br><a class="btn" href="problemset.php">去题库练一练</a><?php } ?>
                            </div>
                        <?php } else { ?>
                            <?php if ($kg_verdict && $kg_verdict['weak'] && $kg_verdict['strong']) { ?>
                            <p class="kgp-verdict">
                                <span class="k"><?php echo $kg_is_owner ? '最该练' : '最薄弱'; ?></span>
                                <b class="kgp-weak"><?php echo htmlentities($kg_verdict['weak']['name'], ENT_QUOTES, 'UTF-8'); ?> <?php echo intval($kg_verdict['weak']['mastery']); ?>%</b>
                                <span class="k">· 只做了 <?php echo intval($kg_verdict['weak']['attempted']); ?>/<?php echo intval($kg_verdict['weak']['problem_count']); ?> 题</span><br>
                                <span class="k"><?php echo $kg_is_owner ? '最强项' : '最强'; ?></span>
                                <b class="kgp-strong"><?php echo htmlentities($kg_verdict['strong']['name'], ENT_QUOTES, 'UTF-8'); ?> <?php echo intval($kg_verdict['strong']['mastery']); ?>%</b>
                                <span class="k">· 已做 <?php echo intval($kg_verdict['strong']['attempted']); ?>/<?php echo intval($kg_verdict['strong']['problem_count']); ?> 题</span>
                            </p>
                            <?php } else if ($kg_verdict && $kg_verdict['sampled_count'] >= 2) { ?>
                            <p class="kgp-verdict"><span class="k"><?php echo $kg_verdict['mastered_count'] === $kg_verdict['sampled_count'] ? '已判定的领域都达到了 60%，暂无明显短板。' : '几个领域的掌握度接近，暂时拉不开差距，先挑一个多练几道。'; ?></span></p>
                            <?php } else if ($kg_verdict && $kg_verdict['sampled_count'] === 1) { ?>
                            <p class="kgp-verdict"><span class="k">目前只有一个领域有足够样本，暂不做强弱对比。</span></p>
                            <?php } else { ?>
                            <p class="kgp-verdict"><span class="k">每个练过的领域都还不到 3 道题，再做一些就能看出强弱。</span></p>
                            <?php } ?>
                            <?php if (count($kg_radar) >= 3) { ?>
                            <div class="kgp-chart" id="kgp-radar"></div>
                            <div class="kgp-legend">
                                <span><i class="dot-fill"></i>掌握度</span>
                                <span><i class="dot-ref"></i>60% 参考线</span>
                                <span><i class="dot-none"></i>未画入 = 该领域还没开始</span>
                            </div>
                            <?php } else { ?>
                            <div class="kgp-bars">
                                <?php foreach ($kg_radar as $kg_bar) { ?>
                                <div class="kgp-bar">
                                    <span><?php echo htmlentities($kg_bar['short'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="kgp-bar-track"><i style="width: <?php echo intval($kg_bar['score']); ?>%"></i></span>
                                    <span class="kgp-bar-score"><?php echo intval($kg_bar['score']); ?>%</span>
                                </div>
                                <?php } ?>
                            </div>
                            <div class="kgp-legend">
                                <span><i class="dot-fill"></i>掌握度</span>
                                <span>达到 60% 视为基本掌握</span>
                            </div>
                            <p class="kgp-note">练过的领域不足 3 个，先用列表展示；达到 3 个后自动切换为雷达图。</p>
                            <?php } ?>
                            <p class="kgp-note">掌握度 = 各知识点按基础/进阶/困难 40/40/20 加权后取平均，与知识地图同一口径；<?php echo count($kg_untouched) ? htmlentities(implode('、', $kg_untouched), ENT_QUOTES, 'UTF-8').'还没开始，' : ''; ?>未计入图形。</p>
                            <?php if (count($kg_radar) >= 3) { ?>
                            <script>
                            (function () {
                                if (!window.echarts) return;
                                var data = <?php echo json_encode(array('domains' => $kg_radar, 'weak' => $kg_weak_name), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
                                var domains = data.domains || [];
                                var el = document.getElementById('kgp-radar');
                                if (!el || !domains.length) return;
                                var chart = echarts.init(el);
                                chart.setOption({
                                    animationDuration: 700,
                                    tooltip: {
                                        trigger: 'item',
                                        backgroundColor: 'rgba(37,52,74,.94)',
                                        borderWidth: 0,
                                        textStyle: {color: '#fff', fontSize: 12},
                                        formatter: function (p) {
                                            if (p.seriesName !== '掌握度') return '';
                                            return domains.map(function (d) {
                                                return d.name + '：' + d.score + '%（已做 ' + d.attempted + '/' + d.total + '）';
                                            }).join('<br>');
                                        }
                                    },
                                    radar: {
                                        center: ['50%', '50%'],
                                        radius: '64%',
                                        indicator: domains.map(function (d) {
                                            return {name: d.short, max: 100, color: d.name === data.weak ? '#b4392c' : '#596a82'};
                                        }),
                                        axisName: {color: '#596a82', fontSize: 11},
                                        splitNumber: 4,
                                        axisLine: {lineStyle: {color: '#e6ebf3'}},
                                        splitLine: {lineStyle: {color: '#eaeff6'}},
                                        splitArea: {areaStyle: {color: ['#ffffff', '#fbfcfe']}}
                                    },
                                    series: [
                                        {
                                            name: '掌握度', type: 'radar', symbol: 'circle', symbolSize: 5,
                                            lineStyle: {width: 2, color: '#245dd8'},
                                            itemStyle: {color: '#245dd8', borderColor: '#fff', borderWidth: 1},
                                            areaStyle: {color: 'rgba(36,93,216,.14)'},
                                            data: [{value: domains.map(function (d) { return d.score; }), name: '掌握度'}]
                                        },
                                        {
                                            name: '60% 参考线', type: 'radar', symbol: 'none', silent: true,
                                            lineStyle: {width: 1, type: 'dashed', color: '#b9c5d6'},
                                            itemStyle: {color: '#b9c5d6'},
                                            areaStyle: {color: 'transparent'},
                                            data: [{value: domains.map(function () { return 60; }), name: '60% 参考线'}]
                                        }
                                    ]
                                });
                                window.addEventListener('resize', function () { chart.resize(); });
                            })();
                            </script>
                            <?php } ?>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>
                <?php

                $sql = "SELECT * FROM `acmer` WHERE `user_id`=? AND `status`=0 ORDER BY weight desc, join_time";
                $res = pdo_query($sql, $user);


                $sql_achieve = "SELECT achieve.year, achieve.content, achieve.award FROM `achieve` WHERE user_id=? AND `status`=1 ORDER BY time DESC";
                $result_achieve = pdo_query( $sql_achieve, $user );
                if ( $result_achieve || count($res) != 0) {

                    echo "<div class='layui-panel' style='margin-top: 16px;'>"
                        ."<div class='layui-card-header'>个人成就";
                    echo "</div>"
                        ."<div class='layui-card-body'>"
                        ."<table class='layui-table'  lay-skin='nob'>"
                        ."<tbody>";
                    foreach ($res as $i)
                        echo "<span class='layui-badge' style='margin-left:1px; margin-right:1px; background-color: " . htmlentities($i['color'], ENT_QUOTES, "UTF-8") . ";'>" . htmlentities($i['value'], ENT_QUOTES, "UTF-8") . "</span>";

                        foreach ( $result_achieve as $row ) {
                            echo "<tr>"
                                ."<th>"."[".htmlentities($row['year'], ENT_QUOTES, "UTF-8")."]&nbsp&nbsp".htmlentities($row['content'], ENT_QUOTES, "UTF-8")."</th>"
                                ."<th>".htmlentities($row['award'], ENT_QUOTES, "UTF-8")."</th>"
                                ."</tr>";
                        }
                    echo "</tbody>"
                        ."</table>"
                        ."</div>"
                        ."</div>";
                }
                ?>
                <div class="layui-card" style="margin-top: 16px;">
                    <div class="layui-card-header">提交信息</div>
                    <div class="layui-card-body">
                        <table class="layui-table" lay-even lay-skin="nob">
                            <tbody style="font-size: 14px; font-weight: normal">
                            <tr>
                                <th><?php echo $MSG_Number?>:</th>
                                <th><?php echo $Rank?></th>
                            </tr>
                            <tr>
                                <th><?php echo $MSG_SOVLED ?>数:</th>
                                <th><a href='status.php?user_id=<?php echo $user ?>&jresult=4'><?php echo $AC ?></a></th>
                            </tr>
                            <tr>
                                <th><?php echo $MSG_SUBMIT ?>数:</th>
                                <th><a href='status.php?user_id=<?php echo $user ?>'><?php echo $Submit ?></a></th>
                            </tr>
                            <tr>
                                <th>重复率:</th>
                                <th><?php echo $chongFu ?></th>
                            </tr>
                            </tbody>
                        </table>
                        <div id="main1">
                            <script>
                                var chartDom = document.getElementById('main1');
                                var myChart = echarts.init(chartDom);
                                var option;

                                option = {
                                    tooltip: {
                                        trigger: 'item'
                                    },
                                    legend: {
                                        top: '1%',
                                        left: 'center'
                                    },
                                    series: [
                                        {
                                            name: '做题统计',
                                            type: 'pie',
                                            radius: ['40%', '70%'],
                                            avoidLabelOverlap: false,
                                            label: {
                                                show: false,
                                                position: 'center'
                                            },
                                            emphasis: {
                                                label: {
                                                    show: true,
                                                    fontSize: '18',
                                                    fontWeight: 'bold'
                                                }
                                            },
                                            labelLine: {
                                                show: false
                                            },
                                            data: [
                                                <?php foreach ($view_userstat as $row) {
                                                $jlab = isset($jresult[$row[0]]) ? $jresult[$row[0]] : ("结果".$row[0]);
                                                echo "{ name:'" . $jlab . "', value:" . $row[1] . "},";
                                            }?>
                                            ]
                                        }
                                    ]
                                };
                                option && myChart.setOption(option);
                            </script>
                        </div>
                    </div>
                </div>
            </div>
            <div class="layui-col-md8">
                <div class="layui-card">
                    <div class="layui-card-header">练习信息</div>
                    <div class="layui-card-body">
                        <button type="button" class="layui-btn layui-btn-primary" id="selmain2"
                                style="position: absolute; z-index: 10; margin: 30px;">
                            <i class="layui-icon layui-icon-date"></i>
                        </button>
                        <div id="main2">
                            <script>
                                var chartDom = document.getElementById('main2');
                                var myChart = echarts.init(chartDom);
                                var option;
                                var d1 = [];
                                let da;
                                var now = layui.util.toDateString(Date(), 'yyyy');
                                <?php foreach($chart_data_ac as $k=> $d){?>
                                da = layui.util.toDateString(<?php echo $k ?>, 'yyyy-MM-dd');
                                d1.push([da, <?php echo $d ?>]);
                                <?php }?>
                                option = {
                                    title: {
                                        top: 30,
                                        left: 'center',
                                        text: '通过题目数量'
                                    },
                                    tooltip: {},
                                    visualMap: {
                                        min: 0,
                                        max: 20,
                                        type: 'piecewise',
                                        orient: 'horizontal',
                                        left: 'center',
                                        top: 65,
                                        color: ['#216E39', '#30A14E', '#40C463', '#91DA9E']
                                    },
                                    calendar: {
                                        top: 120,
                                        left: 30,
                                        right: 30,
                                        cellSize: ['auto', 13],
                                        range: now,
                                        itemStyle: {
                                            borderWidth: 0.5
                                        },
                                        yearLabel: {show: false}
                                    },
                                    series: {
                                        type: 'heatmap',
                                        coordinateSystem: 'calendar',
                                        data: d1
                                    }
                                };

                                option && myChart.setOption(option);
                                layui.use('laydate', function () {
                                    var laydate = layui.laydate;
                                    laydate.render({
                                        elem: '#selmain2',
                                        btns: [],
                                        type: 'year',
                                        min: '2018-1-1',
                                        max: now,
                                        done: function (value, date, endDate) {
                                            option.calendar.range = value;
                                            option && myChart.setOption(option);
                                        }
                                    });
                                });
                            </script>
                        </div>
                    </div>
                </div>
                <div class="layui-card" style="margin-top: 16px;">
                    <div class="layui-card-header">尝试过的题目</div>
                    <div class="layui-card-body">
                        <?php
                        // 题目名要和题号一起显示，所以改成服务端输出：题目名里带引号也不会破坏页面。
                        $kg_attempted = pdo_query(
                            "SELECT t1.p1 AS problem_id,p.title FROM (SELECT DISTINCT problem_id AS p1 FROM solution WHERE user_id=?) AS t1 LEFT JOIN (SELECT DISTINCT problem_id AS p2 FROM solution WHERE user_id=? AND result=4) AS t2 ON t1.p1=t2.p2 LEFT JOIN problem p ON p.problem_id=t1.p1 WHERE t2.p2 IS NULL AND t1.p1>0 ORDER BY t1.p1 ASC",
                            $user, $user);
                        if (!$kg_attempted) { ?>
                            <div class="kgp-muted">暂时没有未完成的题目，快去尝试新的题目吧!</div>
                        <?php } else if (!$kg_can_view_problems) { ?>
                            <div class="kgp-count">共 <b><?php echo count($kg_attempted); ?></b> 道未完成的题</div>
                        <?php } else { ?>
                            <div class="prob-list">
                                <?php foreach ($kg_attempted as $kg_row) {
                                    $kg_pid = intval($kg_row['problem_id']);
                                    $kg_title = trim((string)$kg_row['title']);
                                    ?>
                                    <a class="prob-chip" href="problem.php?id=<?php echo $kg_pid; ?>">
                                        <span class="prob-id"><?php echo $kg_pid; ?></span>
                                        <?php if ($kg_title !== '') { ?><span class="prob-name" title="<?php echo htmlentities($kg_title, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlentities($kg_title, ENT_QUOTES, 'UTF-8'); ?></span><?php } ?>
                                    </a>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
                <?php if ($kg_can_recommend && $kg_profile && count($kg_profile['domains'])) {
                    $kg_rec_row = $kg_profile['recommend_domain_row'];
                    $kg_recs = $kg_profile['recommendations'];
                    ?>
                <div class="layui-card" style="margin-top: 16px;">
                    <div class="layui-card-header kgp-head">
                        <span><?php echo $kg_is_owner ? '为你推荐' : '推荐练习'; ?> <?php if ($kg_rec_row) { ?><span class="kgp-badge">补 · <?php echo htmlentities($kg_rec_row['name'], ENT_QUOTES, 'UTF-8'); ?></span><?php } ?></span>
                        <?php if ($kg_is_owner && $kg_rec_row) { ?><a href="knowledge_graph.php?domain=<?php echo urlencode($kg_rec_row['name']); ?>">看全部弱项 →</a><?php } ?>
                    </div>
                    <div class="layui-card-body">
                        <?php if (!count($kg_recs)) { ?>
                            <div class="kgp-muted">题库里暂时没有符合条件的练习题。</div>
                        <?php } else {
                            $kg_rec_name = $kg_rec_row ? htmlentities($kg_rec_row['name'], ENT_QUOTES, 'UTF-8') : '';
                            $kg_rec_count = count($kg_recs);
                            ?>
                            <?php if ($kg_rec_row) { ?>
                            <p class="rec-why">
                                <?php if ($kg_rec_row['attempted'] === 0) { ?>
                                    <b><?php echo $kg_rec_name; ?></b>还没有做过，共 <?php echo intval($kg_rec_row['problem_count']); ?> 道关联题，从这几道开始。
                                <?php } else if ($kg_rec_row['attempted'] < 3) { ?>
                                    <b><?php echo $kg_rec_name; ?></b>只做了 <?php echo intval($kg_rec_row['attempted']); ?>/<?php echo intval($kg_rec_row['problem_count']); ?> 道题，先补几道。
                                <?php } else { ?>
                                    <b><?php echo $kg_rec_name; ?></b>的掌握度是 <?php echo intval($kg_rec_row['mastery']); ?>%，<?php echo intval($kg_rec_row['problem_count']); ?> 道关联题做了 <?php echo intval($kg_rec_row['attempted']); ?> 道。
                                <?php } ?>
                                <?php if (!$kg_profile['gated']) { ?>
                                    下面 <?php echo $kg_rec_count; ?> 题里有前置知识还没掌握的，可以先补前置。
                                <?php } else if ($kg_rec_row['attempted'] === 0) { ?>
                                    下面 <?php echo $kg_rec_count; ?> 题按难度从低到高挑，前置知识点都已通过。
                                <?php } else { ?>
                                    下面 <?php echo $kg_rec_count; ?> 题按<?php echo $kg_is_owner ? '你现在的水准' : '目前的水准'; ?>挑，前置知识点都已通过。
                                <?php } ?>
                            </p>
                            <?php } ?>
                            <div class="prob-list">
                                <?php foreach ($kg_recs as $kg_rec) {
                                    $kg_pid = intval($kg_rec['id']);
                                    $kg_title = htmlentities($kg_rec['title'], ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <a class="prob-chip" href="problem.php?id=<?php echo $kg_pid; ?>">
                                        <span class="prob-id"><?php echo $kg_pid; ?></span>
                                        <span class="prob-name" title="<?php echo $kg_title; ?>"><?php echo $kg_title; ?></span>
                                        <?php if ($kg_rec['status'] === 'retry') { ?>
                                        <span class="prob-tag prob-tag-retry">再战</span>
                                        <?php } else { ?>
                                        <span class="prob-tag prob-tag-new">新题</span>
                                        <?php } ?>
                                    </a>
                                <?php } ?>
                            </div>
                            <p class="rec-foot">判题后推荐会自动更新。<?php if ($kg_is_owner && $kg_rec_row) { ?><a href="knowledge_graph.php?domain=<?php echo urlencode($kg_rec_row['name']); ?>">去知识地图看<?php echo htmlentities($kg_rec_row['short'], ENT_QUOTES, 'UTF-8'); ?> →</a><?php } ?></p>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>
                <div class="layui-card" style="margin-top: 16px;">
                    <div class="layui-card-header">已通过的题目<?php if ($kg_is_owner) { ?><a href="export_ac_code.php">
                            <button style="float:right; margin: 6px;"
                                    class="layui-btn layui-btn-primary layui-border-blue layui-btn-sm"><i
                                        class="layui-icon layui-icon-export"></i>下载所有AC代码
                            </button>
                        </a><?php } ?></div>
                    <div class="layui-card-body">
                        <?php
                        $kg_solved = pdo_query(
                            "SELECT s.problem_id,p.title,COUNT(1) AS times FROM solution s LEFT JOIN problem p ON p.problem_id=s.problem_id WHERE s.user_id=? AND s.problem_id>0 AND s.result=4 GROUP BY s.problem_id,p.title ORDER BY s.problem_id ASC",
                            $user);
                        if ($kg_solved) {
                            if (!$kg_can_view_problems) { ?>
                            <div class="kgp-count">共 <b><?php echo count($kg_solved); ?></b> 道已通过的题</div>
                            <?php } else { ?>
                            <div class="prob-list">
                                <?php foreach ($kg_solved as $kg_row) {
                                    $kg_pid = intval($kg_row['problem_id']);
                                    $kg_title = trim((string)$kg_row['title']);
                                    ?>
                                    <span class="prob-chip">
                                        <a class="prob-link" href="problem.php?id=<?php echo $kg_pid; ?>">
                                            <span class="prob-id"><?php echo $kg_pid; ?></span>
                                            <?php if ($kg_title !== '') { ?><span class="prob-name" title="<?php echo htmlentities($kg_title, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlentities($kg_title, ENT_QUOTES, 'UTF-8'); ?></span><?php } ?>
                                        </a>
                                        <a class="prob-count" aria-label="查看题目 <?php echo $kg_pid; ?> 的提交记录" href="status.php?user_id=<?php echo urlencode($user); ?>&amp;problem_id=<?php echo $kg_pid; ?>"><?php echo intval($kg_row['times']); ?> 次</a>
                                    </span>
                                <?php } ?>
                            </div>
                            <?php } ?>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <div class="layui-col-md12">
                <div style="float:right">Made By <a href="userinfo.php?user=201803140220">201803140220</a></div>
            </div>
        </div>
    </div>
</div>
<?php include("template/$OJ_TEMPLATE/footer.php"); ?>
