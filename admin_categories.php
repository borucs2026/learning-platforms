<?php
// Admin: add, rename and delete departments and courses (they fill the dropdowns on upload, browse and register).
require_once __DIR__.'/includes/db.php';
require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $a=$_POST['action']??''; $id=(int)($_POST['id']??0);
  $name=trim($_POST['name']??''); $code=trim($_POST['code']??''); $deptId=(int)($_POST['dept_id']??0);
  try{
    if($a==='add_dept'&&$name!==''){
      db()->prepare('INSERT INTO departments(name) VALUES(?)')->execute([$name]);flash('success','Department added.');
    }elseif($a==='rename_dept'&&$name!==''){
      $o=db()->prepare('SELECT name FROM departments WHERE id=?');$o->execute([$id]);$old=$o->fetchColumn();
      if($old!==false){
        db()->prepare('UPDATE departments SET name=? WHERE id=?')->execute([$name,$id]);
        db()->prepare('UPDATE materials SET department=? WHERE department=?')->execute([$name,$old]);
        db()->prepare('UPDATE users SET department=? WHERE department=?')->execute([$name,$old]);
        flash('success','Department renamed everywhere.');
      }
    }elseif($a==='delete_dept'){
      db()->prepare('DELETE FROM departments WHERE id=?')->execute([$id]);flash('success','Department and its courses removed from the lists. Existing materials keep their text.');
    }elseif($a==='add_course'&&$name!==''&&$deptId){
      db()->prepare('INSERT INTO courses(code,name,dept_id) VALUES(?,?,?)')->execute([$code,$name,$deptId]);flash('success','Course added.');
    }elseif($a==='edit_course'&&$name!==''&&$deptId){
      $o=db()->prepare('SELECT c.name,d.name AS dept FROM courses c JOIN departments d ON d.id=c.dept_id WHERE c.id=?');$o->execute([$id]);$old=$o->fetch();
      $nd=db()->prepare('SELECT name FROM departments WHERE id=?');$nd->execute([$deptId]);$newDept=$nd->fetchColumn();
      if($old&&$newDept!==false){
        db()->prepare('UPDATE courses SET code=?,name=?,dept_id=? WHERE id=?')->execute([$code,$name,$deptId,$id]);
        db()->prepare('UPDATE materials SET course=?,department=? WHERE course=? AND department=?')->execute([$name,$newDept,$old['name'],$old['dept']]);
        flash('success','Course updated everywhere.');
      }
    }elseif($a==='delete_course'){
      db()->prepare('DELETE FROM courses WHERE id=?')->execute([$id]);flash('success','Course removed from the lists. Existing materials keep their text.');
    }
  }catch(PDOException $e){flash('error','That name already exists (or the data is invalid).');}
  redirect('admin_categories.php');
}
$deps=departments(); $courses=courses();
page_header('Departments & courses'); ?>
<section class="section"><div class="section-head"><div><span class="eyebrow">ADMINISTRATION</span><h1>Departments &amp; courses</h1><p>These lists are used when registering, uploading and searching.</p></div><a href="admin_dashboard.php">← Admin dashboard</a></div>

<div class="manage-block"><h2>Departments (<?=count($deps)?>)</h2>
<form class="filterbar" method="post"><?=csrf_field()?><input type="hidden" name="action" value="add_dept"><input name="name" required maxlength="120" placeholder="New department name"><button class="btn">Add department</button></form>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Courses</th><th></th></tr></thead><tbody>
<?php foreach($deps as $d):$n=0;foreach($courses as $c)if($c['dept_id']==$d['id'])$n++;?><tr>
<td><form class="inline-form" method="post"><?=csrf_field()?><input type="hidden" name="action" value="rename_dept"><input type="hidden" name="id" value="<?=$d['id']?>"><input name="name" required maxlength="120" value="<?=h($d['name'])?>"><button class="btn btn-small">Rename</button></form></td>
<td><?=$n?></td>
<td><form class="inline-form" method="post" onsubmit="return confirm('Delete this department and all its courses from the lists?')"><?=csrf_field()?><input type="hidden" name="action" value="delete_dept"><input type="hidden" name="id" value="<?=$d['id']?>"><button class="btn btn-small btn-danger">Delete</button></form></td></tr>
<?php endforeach?><?php if(!$deps):?><tr><td colspan="3">No departments yet.</td></tr><?php endif?>
</tbody></table></div></div>

<div class="manage-block"><h2>Courses (<?=count($courses)?>)</h2>
<form class="filterbar" method="post"><?=csrf_field()?><input type="hidden" name="action" value="add_course"><input name="code" maxlength="20" placeholder="Code (e.g. CoSc3051)" style="max-width:190px"><input name="name" required maxlength="150" placeholder="Course name"><select name="dept_id" required><option value="">Department</option><?php foreach($deps as $d):?><option value="<?=$d['id']?>"><?=h($d['name'])?></option><?php endforeach?></select><button class="btn">Add course</button></form>
<div class="table-wrap"><table><thead><tr><th>Code</th><th>Course</th><th>Department</th><th></th></tr></thead><tbody>
<?php foreach($courses as $c):?><tr>
<td><form class="inline-form" method="post" id="c<?=$c['id']?>"><?=csrf_field()?><input type="hidden" name="action" value="edit_course"><input type="hidden" name="id" value="<?=$c['id']?>"></form><input form="c<?=$c['id']?>" name="code" maxlength="20" value="<?=h($c['code'])?>" style="width:110px"></td>
<td><input form="c<?=$c['id']?>" name="name" required maxlength="150" value="<?=h($c['name'])?>"></td>
<td><select form="c<?=$c['id']?>" name="dept_id"><?php foreach($deps as $d):?><option value="<?=$d['id']?>" <?=$d['id']==$c['dept_id']?'selected':''?>><?=h($d['name'])?></option><?php endforeach?></select></td>
<td><button form="c<?=$c['id']?>" class="btn btn-small">Save</button> <form class="inline-form" method="post" onsubmit="return confirm('Delete this course from the lists?')"><?=csrf_field()?><input type="hidden" name="action" value="delete_course"><input type="hidden" name="id" value="<?=$c['id']?>"><button class="btn btn-small btn-danger">Delete</button></form></td></tr>
<?php endforeach?><?php if(!$courses):?><tr><td colspan="4">No courses yet.</td></tr><?php endif?>
</tbody></table></div></div></section>
<?php page_footer(); ?>
