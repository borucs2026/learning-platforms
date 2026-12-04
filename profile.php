<?php
// View/edit profile (photo, name, email, department, bio) and change password.
require_once __DIR__.'/includes/db.php';
require_login();
$error='';
$deps=array_column(departments(),'name');
$curDept=user()['department']??'';
if($_SERVER['REQUEST_METHOD']==='POST'&&post_too_large()){
  $error='That file is too large for the server. Choose a photo of 2 MB or less.';
}elseif($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='password'){
  csrf_check();
  $cur=$_POST['current_password']??''; $new=$_POST['new_password']??'';
  $row=db()->prepare('SELECT password_hash FROM users WHERE id=?');$row->execute([user()['id']]);$hash=$row->fetchColumn();
  if(!password_verify($cur,$hash))$error='Current password is incorrect.';
  elseif(strlen($new)<8||!preg_match('/\d/',$new))$error='New password must be at least 8 characters and contain a number.';
  else{
    db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),user()['id']]);
    flash('success','Password changed.');redirect('profile.php');
  }
}elseif($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $name=trim($_POST['full_name']??''); $email=trim($_POST['email']??''); $dept=trim($_POST['department']??''); if($dept==='__other__')$dept=trim($_POST['other_department']??''); $bio=trim($_POST['bio']??'');
  $dup=db()->prepare('SELECT COUNT(*) FROM users WHERE email=? AND id<>?');$dup->execute([$email,user()['id']]);
  if(strlen($name)<2)$error='Name is required.';
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='Enter a valid email address.';
  elseif($dup->fetchColumn())$error='That email is already used by another account.';
  elseif($dept!==''&&$dept!==$curDept&&($dept=resolve_department($dept))===false)$error='Department name can use letters, numbers, spaces and & - . , ( ) only.';
  else{
    $oldPhoto=user()['photo']??null; $photo=$oldPhoto;
    $hasPhoto=isset($_FILES['photo'])&&($_FILES['photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    if($hasPhoto){
      $r=save_avatar($_FILES['photo']);
      if(isset($r['error']))$error=$r['error']; else $photo=$r['stored'];
    }elseif(!empty($_POST['remove_photo'])){
      $photo=null;
    }
    if($error===''){
      db()->prepare('UPDATE users SET full_name=?,email=?,department=?,bio=?,photo=? WHERE id=?')->execute([$name,$email,$dept,$bio,$photo,user()['id']]);
      if($oldPhoto&&$oldPhoto!==$photo)remove_avatar($oldPhoto);
      flash('success','Profile updated.');redirect('profile.php');
    }
  }
}
$s=db()->prepare('SELECT * FROM users WHERE id=?');$s->execute([user()['id']]);$u=$s->fetch();
if($u['department']!==''&&!in_array($u['department'],$deps,true))array_unshift($deps,$u['department']); // keep a department that is no longer in the list
page_header('Edit profile'); ?>
<section class="section upload-section"><h1>Edit profile</h1>
<?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif?>
<form class="form-panel" method="post" enctype="multipart/form-data"><?=csrf_field()?>
<div class="photo-row"><span id="avatarPreview"><?=avatar($u['full_name'],$u['photo']??'',96)?></span>
<div><label style="margin:0">Profile photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-max-mb="2" data-avatar-preview="avatarPreview"><small>JPG, PNG or WEBP, up to 2 MB. It is cropped to a square.</small></label>
<?php if(!empty($u['photo'])):?><label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove my current photo</label><?php endif?></div></div>
<label>Full name<input name="full_name" required value="<?=h($u['full_name'])?>"></label>
<label>Email<input type="email" name="email" required value="<?=h($u['email'])?>"></label>
<?php if($u['university_id']):?><label>University ID (cannot be changed)<input disabled value="<?=h($u['university_id'])?>"></label><?php endif?>
<label>Department<select name="department"><option value="">Select department</option><?php foreach($deps as $d):?><option <?=selected($u['department'],$d)?>><?=h($d)?></option><?php endforeach?><option value="__other__">Other (not in the list)...</option></select></label>
<label id="otherDeptBox" style="display:none">Your department<input type="text" name="other_department" maxlength="120" placeholder="Type your department"></label>
<script>(function(){var s=document.querySelector('select[name=department]'),b=document.getElementById('otherDeptBox');s.addEventListener('change',function(){b.style.display=s.value==='__other__'?'block':'none';var i=b.querySelector('input');i.required=s.value==='__other__';});})();</script>
<label>Short bio<textarea name="bio" rows="4"><?=h($u['bio']??'')?></textarea></label>
<button class="btn">Save changes</button></form>
<h2 style="margin-top:40px">Change password</h2>
<form class="form-panel" method="post"><?=csrf_field()?><input type="hidden" name="action" value="password">
<label>Current password<input type="password" name="current_password" required></label>
<label>New password (min. 8 characters, with a number)<input type="password" name="new_password" minlength="8" required></label>
<button class="btn">Change password</button></form></section>
<?php page_footer();?>
