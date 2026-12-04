<?php
// Manage users (change role, delete) and materials (delete).
require_once __DIR__.'/includes/db.php';
require_admin();
$me=user()['id'];


if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $action=$_POST['action']??''; $id=(int)($_POST['id']??0);
  if($action==='set_role' && $id!==$me){
    $role=$_POST['role']??'';
    if(in_array($role,['student','instructor','admin'],true)){
      db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$id]);
      flash('success','Role updated.');
    }
  }elseif($action==='delete_user' && $id!==$me){
    $f=db()->prepare('SELECT id FROM materials WHERE user_id=?');$f->execute([$id]);
    delete_material_disk($f->fetchAll(PDO::FETCH_COLUMN));
    $ph=db()->prepare('SELECT photo FROM users WHERE id=?');$ph->execute([$id]);remove_avatar($ph->fetchColumn());
    db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    flash('success','User and their materials deleted.');
  }elseif($action==='delete_material'){
    delete_material_disk([$id]);
    db()->prepare('DELETE FROM materials WHERE id=?')->execute([$id]);
    flash('success','Material deleted.');
  }
  redirect('admin_manage.php');
}

$perPage=10;
$totalUsers=(int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalMaterials=(int)db()->query('SELECT COUNT(*) FROM materials')->fetchColumn();
$upages=max(1,(int)ceil($totalUsers/$perPage));$mpages=max(1,(int)ceil($totalMaterials/$perPage));
$upage=min(max(1,(int)($_GET['up']??1)),$upages);$mpage=min(max(1,(int)($_GET['mp']??1)),$mpages);
$users=db()->query('SELECT id,full_name,email,role,department,photo,created_at FROM users ORDER BY created_at DESC LIMIT '.$perPage.' OFFSET '.(($upage-1)*$perPage))->fetchAll();
$materials=db()->query('SELECT m.id,m.title,m.status,m.downloads,m.created_at,u.full_name FROM materials m JOIN users u ON u.id=m.user_id ORDER BY m.created_at DESC LIMIT '.$perPage.' OFFSET '.(($mpage-1)*$perPage))->fetchAll();
page_header('Manage'); ?>
<section class="section"><div class="section-head"><div><span class="eyebrow">ADMINISTRATION</span><h1>Manage users &amp; materials</h1></div><a href="admin_dashboard.php">← Admin dashboard</a></div>

<div class="manage-block"><h2>Users (<?=$totalUsers?>)</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Role</th><th>Joined</th><th></th></tr></thead><tbody>
<?php foreach($users as $u):?><tr><td><span class="by"><?=avatar($u['full_name'],$u['photo']??'',26)?> <strong><?=h($u['full_name'])?></strong></span></td><td><?=h($u['email'])?></td><td><?=h($u['department'])?></td>
<td><?php if($u['id']==$me):?><?=h(ucfirst($u['role']))?> (you)<?php else:?><form class="inline-form" method="post"><?=csrf_field()?><input type="hidden" name="action" value="set_role"><input type="hidden" name="id" value="<?=$u['id']?>"><select name="role"><?php foreach(['student','instructor','admin'] as $r):?><option value="<?=$r?>" <?=selected($u['role'],$r)?>><?=ucfirst($r)?></option><?php endforeach?></select><button class="btn btn-small">Save</button></form><?php endif?></td>
<td><?=date('M d, Y',strtotime($u['created_at']))?></td>
<td><?php if($u['id']!=$me):?><form class="inline-form" method="post" onsubmit="return confirm('Delete this user and all their materials?')"><?=csrf_field()?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?=$u['id']?>"><button class="btn btn-small btn-danger">Delete</button></form><?php endif?></td></tr><?php endforeach?>
</tbody></table></div><?=pager($upage,$upages,["mp"=>$mpage],"up")?></div>

<div class="manage-block"><h2>Materials (<?=$totalMaterials?>)</h2><div class="table-wrap"><table><thead><tr><th>Title</th><th>Uploader</th><th>Status</th><th>Downloads</th><th>Uploaded</th><th></th></tr></thead><tbody>
<?php foreach($materials as $m):?><tr><td><a href="material.php?id=<?=$m['id']?>"><?=h($m['title'])?></a></td><td><?=h($m['full_name'])?></td><td><span class="status <?=h($m['status'])?>"><?=ucfirst(h($m['status']))?></span></td><td><?=(int)$m['downloads']?></td><td><?=date('M d, Y',strtotime($m['created_at']))?></td>
<td><form class="inline-form" method="post" onsubmit="return confirm('Delete this material permanently?')"><?=csrf_field()?><input type="hidden" name="action" value="delete_material"><input type="hidden" name="id" value="<?=$m['id']?>"><button class="btn btn-small btn-danger">Delete</button></form></td></tr><?php endforeach?>
<?php if(!$materials):?><tr><td colspan="6">No materials yet.</td></tr><?php endif?>
</tbody></table></div><?=pager($mpage,$mpages,["up"=>$upage],"mp")?></div></section>
<?php page_footer(); ?>
