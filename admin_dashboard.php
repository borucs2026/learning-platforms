<?php
require_once __DIR__.'/includes/db.php';
require_admin();
$p=db();
$users=(int)$p->query('SELECT COUNT(*) FROM users')->fetchColumn();
$rows=$p->query("SELECT status,COUNT(*) c FROM materials GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$pending=(int)($rows['pending']??0); $approved=(int)($rows['approved']??0); $rejected=(int)($rows['rejected']??0);
$downloads=(int)$p->query('SELECT COALESCE(SUM(downloads),0) FROM materials')->fetchColumn();
$queue=$p->query("SELECT m.*,u.full_name FROM materials m JOIN users u ON u.id=m.user_id WHERE m.status='pending' ORDER BY m.created_at ASC LIMIT 5")->fetchAll();
page_header('Admin dashboard'); ?>
<section class="section"><div class="section-head"><div><span class="eyebrow">ADMINISTRATION</span><h1>Admin dashboard</h1><p>Overview of users and shared materials.</p></div></div>
<div class="stats"><div class="stat"><small>Users</small><strong><?=$users?></strong></div><div class="stat"><small>Pending review</small><strong><?=$pending?></strong></div><div class="stat"><small>Approved</small><strong><?=$approved?></strong></div><div class="stat"><small>Rejected</small><strong><?=$rejected?></strong></div></div>
<p>Total downloads: <strong><?=$downloads?></strong></p>
<?php [$dl,$dv]=daily_downloads(14); ?><div class="chart-grid">
<?=chart_card('Materials by status','doughnut',['Approved','Pending','Rejected'],[$approved,$pending,$rejected])?>
<?=chart_card('Downloads, last 14 days','line',$dl,$dv)?>
</div>
<h2>Waiting for your approval</h2>
<div class="table-wrap"><table><thead><tr><th>Material</th><th>Course</th><th>Uploaded by</th><th>Action</th></tr></thead><tbody>
<?php foreach($queue as $m):?><tr><td><a href="material.php?id=<?=$m['id']?>"><strong><?=h($m['title'])?></strong></a></td><td><?=h($m['course'])?></td><td><?=h($m['full_name'])?></td><td><form class="inline-form" method="post" action="admin_review.php"><?=csrf_field()?><input type="hidden" name="id" value="<?=$m['id']?>"><input type="hidden" name="back" value="admin_dashboard.php"><input name="note" placeholder="Reason if rejecting" style="width:150px"><button class="btn btn-small" name="action" value="approve">Approve</button><button class="btn btn-small btn-danger" name="action" value="reject">Reject</button></form></td></tr><?php endforeach?>
<?php if(!$queue):?><tr><td colspan="4">No materials waiting for approval. 🎉</td></tr><?php endif?>
</tbody></table></div>
<div class="admin-actions"><a class="btn" href="admin_review.php">Review pending materials (<?=$pending?>)</a><a class="btn btn-outline" href="admin_manage.php">Manage users &amp; materials</a><a class="btn btn-outline" href="admin_categories.php">Departments &amp; courses</a><a class="btn btn-outline" href="admin_reports.php">Reports</a></div></section>
<?php page_footer(); ?>
