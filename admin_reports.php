<?php
// Admin reports: uploads per department, top 10 downloads, recent download activity.
require_once __DIR__.'/includes/db.php';
require_admin();
$perDept=db()->query("SELECT department, COUNT(*) total, SUM(status='approved') approved, SUM(status='pending') pending, SUM(status='rejected') rejected, COALESCE(SUM(downloads),0) dl FROM materials GROUP BY department ORDER BY total DESC, department")->fetchAll();
$top=db()->query("SELECT id,title,course,downloads FROM materials WHERE status='approved' ORDER BY downloads DESC, id LIMIT 10")->fetchAll();
$week=0;try{$week=(int)db()->query("SELECT COUNT(*) FROM downloads WHERE downloaded_at >= NOW() - INTERVAL 7 DAY")->fetchColumn();}catch(Throwable $e){}
$max=max(1,...array_map(fn($r)=>(int)$r['total'],$perDept?:[['total'=>1]]));
$maxDl=max(1,...array_map(fn($r)=>(int)$r['downloads'],$top?:[['downloads'=>1]]));
page_header('Reports'); ?>
<section class="section"><div class="section-head"><div><span class="eyebrow">ADMINISTRATION</span><h1>Reports</h1><p>Usage statistics of the platform.</p></div><a href="admin_dashboard.php">← Admin dashboard</a></div>
<div class="stats"><div class="stat"><small>Departments with uploads</small><strong><?=count($perDept)?></strong></div><div class="stat"><small>Total uploads</small><strong><?=array_sum(array_column($perDept,'total'))?></strong></div><div class="stat"><small>Total downloads</small><strong><?=array_sum(array_column($perDept,'dl'))?></strong></div><div class="stat"><small>Downloads, last 7 days</small><strong><?=$week?></strong></div></div>
<?php
[$dl,$dv]=daily_downloads(14);
$byStatus=db()->query("SELECT status,COUNT(*) c FROM materials GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$byType=db()->query("SELECT UPPER(COALESCE(file_type,'?')) t,COUNT(*) c FROM material_files GROUP BY t ORDER BY c DESC")->fetchAll(PDO::FETCH_KEY_PAIR);
$byMonth=db()->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym,COUNT(*) c FROM materials WHERE created_at>=DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 5 MONTH) GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$ml=[];$mv=[];for($i=5;$i>=0;$i--){$t=strtotime(date('Y-m-01')." -$i month");$ml[]=date('M Y',$t);$mv[]=(int)($byMonth[date('Y-m',$t)]??0);}
?>
<div class="chart-grid">
<?=chart_card('Uploads per department','bar',array_column($perDept,'department'),array_column($perDept,'total'))?>
<?=chart_card('Materials by status','doughnut',['Approved','Pending','Rejected'],[(int)($byStatus['approved']??0),(int)($byStatus['pending']??0),(int)($byStatus['rejected']??0)])?>
<?=chart_card('Downloads, last 14 days','line',$dl,$dv)?>
<?=chart_card('Files by type','doughnut',array_keys($byType),array_values($byType))?>
<?=chart_card('Uploads per month (last 6 months)','bar',$ml,$mv)?>
<?=chart_card('Top 10 most downloaded','hbar',array_column($top,'title'),array_column($top,'downloads'))?>
</div>
<div class="manage-block"><h2>Uploads per department</h2><div class="table-wrap"><table><thead><tr><th>Department</th><th style="width:30%">Uploads</th><th>Approved</th><th>Pending</th><th>Rejected</th><th>Downloads</th></tr></thead><tbody>
<?php foreach($perDept as $r):?><tr><td><strong><?=h($r['department'])?></strong></td><td><div style="background:#eef6e4;border-radius:6px"><div style="background:#2f7d57;color:#fff;font-size:11px;padding:3px 8px;border-radius:6px;width:<?=max(8,round($r['total']/$max*100))?>%"><?=(int)$r['total']?></div></div></td><td><?=(int)$r['approved']?></td><td><?=(int)$r['pending']?></td><td><?=(int)$r['rejected']?></td><td><?=(int)$r['dl']?></td></tr><?php endforeach?>
<?php if(!$perDept):?><tr><td colspan="6">No uploads yet.</td></tr><?php endif?></tbody></table></div></div>
<div class="manage-block"><h2>Top 10 most downloaded materials</h2><div class="table-wrap"><table><thead><tr><th>#</th><th>Material</th><th>Course</th><th style="width:30%">Downloads</th></tr></thead><tbody>
<?php foreach($top as $i=>$r):?><tr><td><?=$i+1?></td><td><a href="material.php?id=<?=$r['id']?>"><?=h($r['title'])?></a></td><td><?=h($r['course'])?></td><td><div style="background:#eef6e4;border-radius:6px"><div style="background:#2f7d57;color:#fff;font-size:11px;padding:3px 8px;border-radius:6px;width:<?=max(8,round($r['downloads']/$maxDl*100))?>%"><?=(int)$r['downloads']?></div></div></td></tr><?php endforeach?>
<?php if(!$top):?><tr><td colspan="4">No approved materials yet.</td></tr><?php endif?></tbody></table></div></div></section>
<?php page_footer(); ?>
