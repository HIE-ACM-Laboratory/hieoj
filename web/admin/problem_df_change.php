<?php
require_once("admin-header.php");

if(!(isset($_SESSION[$OJ_NAME.'_'.'administrator']))){
  echo "<a href='../loginpage.php'>Please Login First!</a>";
  exit(1);
}

if($_SERVER['REQUEST_METHOD']=="POST"){
  // 批量操作：problem_list.php 勾选题目后提交 pid[]
  $pid_list = array();
  if(isset($_POST['pid']) && is_array($_POST['pid'])){
    foreach($_POST['pid'] as $i){
      $i = intval($i);
      if($i>0) $pid_list[] = $i;
    }
  }
  sort($pid_list);
  $plist = implode(',', $pid_list);

  if(isset($_POST['enable']) && $plist!=""){
    $sql = "UPDATE `problem` SET defunct='N' WHERE `problem_id` IN ($plist)";
    pdo_query($sql);
  }else if(isset($_POST['disable']) && $plist!=""){
    $sql = "UPDATE `problem` SET defunct='Y' WHERE `problem_id` IN ($plist)";
    pdo_query($sql);
  }
}else{
  require_once("../include/check_get_key.php");

  // 单项切换：problem_list.php 中 Available / Reserved 状态链接
  $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
  if($id>0){
    $sql = "SELECT `defunct` FROM `problem` WHERE `problem_id`=?";
    $result = pdo_query($sql,$id);

    if(is_array($result) && count($result)>0){
      $row = $result[0];
      $defunct = $row['defunct'];

      if($defunct=='Y') $sql = "UPDATE `problem` SET `defunct`='N' WHERE `problem_id`=?";
      else $sql = "UPDATE `problem` SET `defunct`='Y' WHERE `problem_id`=?";
      pdo_query($sql,$id);
    }
  }
}
?>

<script language=javascript>history.go(-1);</script>
