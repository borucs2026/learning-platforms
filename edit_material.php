<?php
// Edit one of your own uploads (title, description, course, add or remove files).
// A changed upload goes back to "Pending" so the administrator reviews it again.
require_once __DIR__.'/includes/db.php';
require_login();
$id=(int)($_GET['id']??$_POST['id']??0);
$s=db()->prepare('SELECT * FROM materials WHERE id=?');$s->execute([$id]);$m=$s->fetch();
if(!$m||($m['user_id']!=user()['id']&&!is_admin())){http_response_code(404);exit('Material not found.');}
$files=material_files_of($id);
$error='';
if(post_too_large()){
  $error='The files are too large to send together. Add fewer or smaller files.';
}elseif($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $title=mb_substr(trim($_POST['title']??''),0,200);
  $description=trim($_POST['description']??'');
  $course=resolve_course();
  $removeIds=array_map('intval',(array)($_POST['remove']??[]));
  $removeRows=array_values(array_filter($files,fn($f)=>in_array((int)$f['id'],$removeIds,true)));
  $hasNew=normalize_files($_FILES['materials']??null)!==[];
  if($title===''||!$course){
    $error=$title===''?'Please enter a title.':'Please choose a department and a course (or type the course name).';
  }else{
    $up=$hasNew?save_uploads($_FILES['materials'],10):['files'=>[]];
    if(isset($up['error'])){
      $error=$up['error'];
    }elseif(count($files)-count($removeRows)+count($up['files'])<1){
      foreach($up['files'] as $d)remove_file($d['stored']);
      $error='A material needs at least one file.';
    }elseif(count($files)-count($removeRows)+count($up['files'])>20){
      foreach($up['files'] as $d)remove_file($d['stored']);
      $error='A material can have at most 20 files.';
    }else{
      ensure_course($course);
      // admins keep the current status; owners resubmit for review
      $statusSql=is_admin()?'':",status='pending',rejection_note=NULL,reviewed_at=NULL,reviewed_by=NULL";
      db()->prepare("UPDATE materials SET title=?,description=?,course=?,department=?$statusSql WHERE id=?")
        ->execute([$title,$description,$course['name'],$course['dept'],$id]);
      foreach($removeRows as $r){
        db()->prepare('DELETE FROM material_files WHERE id=? AND material_id=?')->execute([$r['id'],$id]);
        remove_file($r['file_name']);
      }
      if($up['files'])add_material_files($id,$up['files']); else sync_primary($id);
      flash('success',is_admin()?'Material updated.':'Changes saved. The material is Pending again until the administrator reviews it.');
      redirect(is_admin()&&$m['user_id']!=user()['id']?'admin_manage.php':'dashboard.php');
    }
  }
}
// course currently saved on the material (to pre-select the dropdowns)
$cur=db()->prepare('SELECT c.id FROM courses c JOIN departments d ON d.id=c.dept_id WHERE c.name=? AND d.name=?');
$cur->execute([$m['course'],$m['department']]);$curId=(int)$cur->fetchColumn();
page_header('Edit material'); ?>
<div class="section upload-section"><div class="section-head"><div><span class="eyebrow">YOUR UPLOAD</span><h1>Edit material</h1><p>Current status: <span class="status <?=h($m['status'])?>"><?=ucfirst(h($m['status']))?></span><?php if(!is_admin()):?> · saving sends it for review again.<?php endif?></p></div></div>
<?php if($m['status']==='rejected'&&$m['rejection_note']):?><div class="alert error">Reason for rejection: <?=h($m['rejection_note'])?></div><?php endif?>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif?>
<form class="form-panel" method="post" enctype="multipart/form-data"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>">
<label>Material title *<input name="title" required maxlength="200" value="<?=h($_POST['title']??$m['title'])?>"></label>
<label>Description<textarea name="description" rows="4"><?=h($_POST['description']??$m['description'])?></textarea></label>
<?php category_picker((int)($_POST['course_id']??$curId),$_POST['course_name']??'',(int)($_POST['department_id']??0)); ?>
<div class="current-files"><strong>Current files</strong>
<?php foreach($files as $f):?><div class="file-item"><span class="fi-icon"><?=file_icon($f['mime_type'])?></span><span class="fi-name"><?=h($f['original_name'])?></span><span class="fi-size"><?=format_size((int)$f['file_size'])?></span><label class="check"><input type="checkbox" name="remove[]" value="<?=$f['id']?>"> Remove</label></div><?php endforeach?></div>
<label>Add more files (optional)<input type="file" name="materials[]" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.html,.htm,.zip"><small>Up to 10 new files, 10 MB each. A material can hold at most 20 files.</small></label>
<button class="btn">Save changes</button> <a class="btn btn-outline" href="dashboard.php">Cancel</a></form></div>
<?php page_footer();?>
