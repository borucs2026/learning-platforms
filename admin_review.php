<?php
require_once __DIR__.'/includes/db.php';
require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $id=(int)($_POST['id']??0); $action=$_POST['action']??''; $note=trim($_POST['note']??'');
  if($action==='approve'){
    $s=db()->prepare("UPDATE materials SET status='approved',reviewed_at=NOW(),reviewed_by=?,rejection_note=NULL WHERE id=?");
    $s->execute([user()['id'],$id]);
  }elseif($action==='reject'){
    $s=db()->prepare("UPDATE materials SET status='rejected',reviewed_at=NOW(),reviewed_by=?,rejection_note=? WHERE id=?");
    $s->execute([user()['id'],$note,$id]);
  }
  flash('success',$action==='approve'?'Material approved and now visible in the library.':'Material rejected.'); redirect(($_POST['back']??'')==='admin_dashboard.php'?'admin_dashboard.php':'admin_review.php');
}
$pending=db()->query("SELECT m.*,u.full_name,u.email FROM materials m JOIN users u ON u.id=m.user_id WHERE m.status='pending' ORDER BY m.created_at ASC")->fetchAll();
page_header('Material review'); ?>
<section class="section"><div class="section-head"><div><span class="eyebrow">ADMIN MODERATION</span><h1>Material review</h1><p>Approve resources or reject them with feedback.</p></div><span class="count-pill"><?=count($pending)?> pending</span></div><div class="review-list"><?php foreach($pending as $m):?><article class="review-card"><div class="review-info"><div class="file-icon"><?=file_icon($m['mime_type'])?></div><h3><?=h($m['title'])?></h3><p><?=h($m['description'])?></p><div class="card-meta"><span><?=h($m['course'])?></span><span><?=h($m['department'])?></span></div><small>Submitted by <?=h($m['full_name'])?> (<?=h($m['email'])?>) · <?=h($m['original_name'])?></small><a href="material.php?id=<?=$m['id']?>" class="link">View / download file</a></div><form class="review-actions" method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=$m['id']?>"><textarea name="note" placeholder="Reason/feedback if rejecting"></textarea><button class="btn" name="action" value="approve">Approve</button><button class="btn btn-danger" name="action" value="reject">Reject</button></form></article><?php endforeach?><?php if(!$pending):?><div class="empty">No materials waiting for review.</div><?php endif?></div>
<p><a href="admin_dashboard.php">← Back to admin dashboard</a></p></section>
<?php page_footer(); ?>
