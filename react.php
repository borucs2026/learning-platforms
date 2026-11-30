<?php
// Handles the rating (1-5 stars) and favorite (heart) buttons. POST only.
require_once __DIR__.'/includes/db.php';
require_login();
if($_SERVER['REQUEST_METHOD']!=='POST')redirect('browse.php');
csrf_check();
$mid=(int)($_POST['id']??0); $action=$_POST['action']??'';
$s=db()->prepare("SELECT id,user_id FROM materials WHERE id=? AND status='approved'");$s->execute([$mid]);$m=$s->fetch();
if(!$m){http_response_code(404);exit('Material not found or not available.');}
$back=safe_back($_POST['back']??'','material.php?id='.$mid);
$uid=user()['id'];
if($action==='favorite'){
  $has=db()->prepare('SELECT 1 FROM favorites WHERE material_id=? AND user_id=?');$has->execute([$mid,$uid]);
  if($has->fetchColumn()){
    db()->prepare('DELETE FROM favorites WHERE material_id=? AND user_id=?')->execute([$mid,$uid]);flash('success','Removed from your favorites.');
  }else{
    db()->prepare('INSERT INTO favorites(material_id,user_id) VALUES(?,?)')->execute([$mid,$uid]);flash('success','Added to your favorites.');
  }
}elseif($action==='rate'){
  $stars=(int)($_POST['stars']??0);
  if($m['user_id']==$uid)flash('error','You cannot rate your own material.');
  elseif($stars<1||$stars>5)flash('error','Choose a rating from 1 to 5 stars.');
  else{
    db()->prepare('INSERT INTO ratings(material_id,user_id,stars) VALUES(?,?,?) ON DUPLICATE KEY UPDATE stars=VALUES(stars)')->execute([$mid,$uid,$stars]);
    flash('success','Thanks! Your rating was saved.');
  }
}
redirect($back);
