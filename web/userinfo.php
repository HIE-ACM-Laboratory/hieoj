<?php
$cache_time=10;
$OJ_CACHE_SHARE=false;
$OJ_CACHE_ALIGN_PROBLEM_STATS = true;
require_once('./include/cache_start.php');
require_once('./include/db_info.inc.php');
require_once('./include/memcache.php');
require_once('./include/setlang.php');
require_once("./include/const.inc.php");
require_once("./include/my_func.inc.php");
require_once("./include/knowledge_graph.inc.php");
// check user
$user=isset($_GET['user']) && is_string($_GET['user']) ? $_GET['user'] : '';
if (!is_valid_user_name($user)){
	http_response_code(404);
	$view_errors= "No such User!";
	require("template/".$OJ_TEMPLATE."/error.php");
	exit(0);
}
$view_title=$user ."@".$OJ_NAME;
$sql="SELECT `school`,`email`,`nick`,`qq` FROM `users` WHERE `user_id`=?";
$result=pdo_query($sql,$user);
$row_cnt=count($result);
if ($row_cnt==0){
	http_response_code(404);
	$view_errors= "No such User!";
	require("template/".$OJ_TEMPLATE."/error.php");
	exit(0);
}

$sql="SELECT SUM(c.sim) as sim_num FROM `users` a LEFT JOIN (`solution` b RIGHT JOIN `sim` c ON c.s_id = b.solution_id) on a.user_id = b.user_id WHERE a.user_id=? GROUP BY a.user_id ORDER BY a.solved DESC";
$res=mysql_query_cache($sql,$user);


$row=$result[0];
$school=$row['school'];
//$email=$row['email'];
$email = isset($_SESSION[$OJ_NAME.'_'.'user_id']) ? $row['email'] : '';
$nick=$row['nick'];
$qq_num = $row['qq'];
$chongFu=isset($res[0]['sim_num'])?intval($res[0]['sim_num']):0;

// count solved and submissions in one pass over this user's records
$sql="SELECT count(DISTINCT CASE WHEN result=4 THEN problem_id END) as `ac`,
             SUM(problem_id>0) as `Submit`
      FROM `solution` WHERE `user_id`=? AND problem_id>0";
$result=pdo_query($sql,$user);
$row=$result[0];
$AC=intval($row['ac']);
$Submit=intval($row['Submit']);

$chongFu=sprintf ( "%.02lf%%", $AC>0 ? ($chongFu / $AC) : 0 );

// update solved (带缓存，避免每次访问用户主页都写库)
$stat_key="userstat_".$user;
if(cache_get($stat_key)===false){
	$sql="UPDATE `users` SET `solved`='".strval($AC)."',`submit`='".strval($Submit)."' WHERE `user_id`=?";
	$result=pdo_query($sql,$user);
	cache_set($stat_key,1,300);
}
$sql="SELECT count(*) as `Rank` FROM `users` WHERE `solved`>?";
$result=mysql_query_cache($sql,$AC);
$row=$result[0];
$Rank=intval($row[0])+1;

if (isset($_SESSION[$OJ_NAME.'_'.'administrator'])){
	$sql="SELECT user_id,password,ip,`time` FROM `loginlog` WHERE `user_id`=? order by `time` desc LIMIT 0,10";
	$view_userinfo=pdo_query($sql,$user) ;
	echo "</table>";

}
$sql="SELECT result,count(1) FROM solution WHERE `user_id`=? AND problem_id>0 AND result>=4 group by result order by result";
$result=mysql_query_cache($sql,$user);
$view_userstat=array();
$i=0;
foreach($result as $row){
	$view_userstat[$i++]=$row;
}


$sql=	"SELECT UNIX_TIMESTAMP(date(in_date))*1000 md,count(1) c,
                SUM(result=4) ac
         FROM `solution` where `user_id`=? AND problem_id>0 group by md order by md desc ";
$result=mysql_query_cache($sql,$user);//mysql_escape_string($sql));
$chart_data_all= array();
$chart_data_ac= array();
//echo $sql;

foreach($result as $row){
	$chart_data_all[$row['md']]=$row['c'];
	if(intval($row['ac'])>0) $chart_data_ac[$row['md']]=$row['ac'];
}

/////////////////////////Template
// 学生个人画像与推荐：与知识地图共用同一套领域与掌握度口径，避免两页显示不同的数字。
$kg_profile = null;
$kg_is_logged_in = isset($_SESSION[$OJ_NAME.'_user_id']) && $_SESSION[$OJ_NAME.'_user_id'] !== '';
$kg_is_owner = $kg_is_logged_in && $_SESSION[$OJ_NAME.'_user_id'] === $user;
$kg_is_admin = isset($_SESSION[$OJ_NAME.'_administrator']);
// 完整题目列表只给本人或管理员；其他访客只看数量，避免泄露隐藏题/比赛题标题。
$kg_can_view_problems = $kg_is_owner || $kg_is_admin;
// 推荐只对登录用户开放：老师、同学登录后都能看这个学生该练什么，匿名访客只看画像。
// 推荐题只取 practice_public_sql() 的公开练习题，不会带出隐藏题或比赛进行中的题。
$kg_can_recommend = $kg_is_logged_in;
if (kg_schema_ready()) $kg_profile = kg_student_profile($user, $kg_can_recommend);

// 按用户要求恢复原始 User Info 页面外观（sta_sty 模板）
require("template/sta_sty/userinfo.php");

?>
