<?php
// Upload a new material with one or more files. Department and course come from the database (managed by the admin).
require_once __DIR__.'/includes/db.php';
require_login();
$error='';
if(post_too_large()){
  $error='The files are too large to send together. Upload fewer or smaller files (the server limit is set by post_max_size in php.ini).';
}elseif($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $title=mb_substr(trim($_POST['title']??''),0,200);
  $description=trim($_POST['description']??'');
  $course=resolve_course();
  if($title===''||!$course){
    $error=$title===''?'Please enter a title.':'Please choose a department and a course (or type the course name).';
  }else{
    $up=save_uploads($_FILES['materials']??null,10);
    if(isset($up['error'])){
      $error=$up['error'];
    }else{
      ensure_course($course);
      $first=$up['files'][0];
      db()->prepare("INSERT INTO materials(user_id,title,description,course,department,file_name,original_name,mime_type,file_type,file_size,status) VALUES(?,?,?,?,?,?,?,?,?,?,'pending')")
        ->execute([user()['id'],$title,$description,$course['name'],$course['dept'],$first['stored'],$first['name'],$first['mime'],$first['ext'],$first['size']]);
      add_material_files((int)db()->lastInsertId(),$up['files']);
      $n=count($up['files']);
      flash('success','Uploaded '.$n.' file'.($n>1?'s':'').' successfully. Status: Pending. The administrator reviews new uploads within 48 hours.');
      redirect('dashboard.php');
    }
  }
}
page_header('Upload material'); ?>
<div class="section upload-section"><div class="section-head"><div><span class="eyebrow">CONTRIBUTE</span><h1>Upload learning material</h1><p>Your upload is reviewed by the administrator (within 48 hours) before it is published.</p></div></div>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif?>
<form class="form-panel" method="post" enctype="multipart/form-data"><?=csrf_field()?>
<label>Material title *<input name="title" required maxlength="200" placeholder="e.g. Chapter 2 Lecture Notes" value="<?=h($_POST['title']??'')?>"></label>
<label>Description<textarea name="description" rows="4" placeholder="Briefly describe this resource"><?=h($_POST['description']??'')?></textarea></label>
<?php category_picker((int)($_POST['course_id']??0),$_POST['course_name']??'',(int)($_POST['department_id']??0)); ?>
<label>Files * <input type="file" name="materials[]" multiple required accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.html,.htm,.zip"><small>Select one or more files (you can pick again to add more). Up to 10 files, 10 MB each. PDF, Word, PowerPoint, text, HTML, or ZIP.</small></label>
<button class="btn">Submit for review</button></form></div>
<?php page_footer();?>
