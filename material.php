<?php
// Details page for one material: files (preview / download), rating and favorite. Admins can open any status (used by admin_review.php).
require_once __DIR__.'/includes/db.php';require_login(); // members only: sign in to access materials
$id=(int)($_GET['id']??0);
$s=db()->prepare('SELECT m.*,u.full_name,u.photo FROM materials m JOIN users u ON u.id=m.user_id WHERE m.id=?');
$s->execute([$id]); $m=$s->fetch();
if(!$m||($m['status']!=='approved'&&!is_admin()&&$m['user_id']!=user()['id'])){http_response_code(404);exit('Material not found or not available.');}
$files=material_files_of($id);
$uid=user()['id'];
$st=db()->prepare('SELECT COALESCE(AVG(stars),0) a,COUNT(*) c FROM ratings WHERE material_id=?');$st->execute([$id]);$rt=$st->fetch();
$fv=db()->prepare('SELECT COUNT(*) FROM favorites WHERE material_id=?');$fv->execute([$id]);$favCount=(int)$fv->fetchColumn();
$mf=db()->prepare('SELECT 1 FROM favorites WHERE material_id=? AND user_id=?');$mf->execute([$id,$uid]);$isFav=(bool)$mf->fetchColumn();
$mr=db()->prepare('SELECT stars FROM ratings WHERE material_id=? AND user_id=?');$mr->execute([$id,$uid]);$myStars=(int)$mr->fetchColumn();
$approved=$m['status']==='approved'; $isOwner=$m['user_id']==$uid;
// file shown in the preview panel (?file=ID), default: the first previewable file
$previewFile=null;
$want=(int)($_GET['file']??0);
foreach($files as $f)if($want&&(int)$f['id']===$want&&previewable($f['file_type']))$previewFile=$f;
if(!$previewFile)foreach($files as $f)if(previewable($f['file_type'])){$previewFile=$f;break;}
$back=current_page();
page_header($m['title']); ?>
<section class="section"><div class="detail-card">
<div class="file-icon"><?=file_icon($m['mime_type'])?></div>
<div class="card-meta"><span><?=h($m['course'])?></span><span><?=h($m['department'])?></span><span class="status <?=h($m['status'])?>"><?=ucfirst(h($m['status']))?></span></div>
<h1><?=h($m['title'])?></h1>
<?php if($approved):?><div class="rating-line"><?=stars_html($rt['a'],$rt['c'])?> <span class="fav-count">· ♥ <?=$favCount?></span></div><?php endif?>
<p class="desc"><?=nl2br(h($m['description']?:'No description provided.'))?></p>
<?php if($m['status']==='rejected'&&$m['rejection_note']):?><div class="alert error">Rejection note: <?=h($m['rejection_note'])?></div><?php endif?>
<div class="detail-meta"><div><small>Shared by</small><span class="by"><?=avatar($m['full_name'],$m['photo']??'',24)?> <?=h($m['full_name'])?></span></div><div><small>Uploaded</small><?=date('M d, Y',strtotime($m['created_at']))?></div><div><small>Files</small><?=count($files)?> (<?=format_size((int)$m['file_size'])?> total)</div><div><small>Downloads</small><?=(int)$m['downloads']?></div></div>

<h2 class="files-title">Files</h2>
<div class="current-files">
<?php foreach($files as $f):?><div class="file-item"><span class="fi-icon"><?=file_icon($f['mime_type'])?></span><span class="fi-name"><?=h($f['original_name'])?></span><span class="fi-size"><?=format_size((int)$f['file_size'])?></span>
<span class="fi-actions"><?php if(previewable($f['file_type'])):?><a class="btn btn-small btn-outline" href="material.php?id=<?=$id?>&amp;file=<?=$f['id']?>#preview">Preview</a><?php else:?><span class="no-preview" title="Word and PowerPoint files cannot be shown in the browser">No preview</span><?php endif?><a class="btn btn-small" href="download.php?id=<?=$id?>&amp;file=<?=$f['id']?>">Download ↓</a></span></div><?php endforeach?>
<?php if(!$files):?><p class="desc">No files found.</p><?php endif?></div>
<?php if(count($files)>1):?><p><a class="btn" href="download.php?id=<?=$id?>&amp;all=1">Download all (ZIP) ↓</a></p><?php elseif($files):?><p><a class="btn" href="download.php?id=<?=$id?>&amp;file=<?=$files[0]['id']?>">Download ↓</a></p><?php endif?>

<?php if($previewFile):?><div id="preview" class="preview-box"><div class="preview-head"><strong>Preview: <?=h($previewFile['original_name'])?></strong><a href="preview.php?id=<?=$id?>&amp;file=<?=$previewFile['id']?>" target="_blank" rel="noopener">Open in a new tab ↗</a></div>
<iframe class="preview-frame" title="Preview of <?=h($previewFile['original_name'])?>" src="preview.php?id=<?=$id?>&amp;file=<?=$previewFile['id']?>"></iframe></div>
<?php elseif($files):?><p class="role-note">ℹ️ A preview is available for PDF and text files. Word and PowerPoint files must be downloaded to open them.</p><?php endif?>

<?php if($approved):?><div class="react-box">
<form method="post" action="react.php" class="fav-form"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="action" value="favorite"><input type="hidden" name="back" value="<?=h($back)?>"><button class="btn <?=$isFav?'':'btn-outline'?>" type="submit"><?=$isFav?'♥ In your favorites (click to remove)':'♡ Add to favorites'?></button></form>
<?php if(!$isOwner):?><form method="post" action="react.php" class="rate-form"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="action" value="rate"><input type="hidden" name="back" value="<?=h($back)?>"><span class="rate-label"><?=$myStars?'Your rating:':'Rate this material:'?></span>
<span class="star-input"><?php for($i=5;$i>=1;$i--):?><input type="radio" name="stars" id="star<?=$i?>" value="<?=$i?>" <?=$myStars===$i?'checked':''?> required><label for="star<?=$i?>" title="<?=$i?> star<?=$i>1?'s':''?>">★</label><?php endfor?></span>
<button class="btn btn-small" type="submit">Save rating</button></form><?php else:?><span class="rate-label">You cannot rate your own material.</span><?php endif?></div><?php endif?>
<p><a href="<?=$m['status']!=='approved'?(is_admin()?'admin_review.php':'dashboard.php'):'browse.php'?>">← Back</a></p>
</div></section>
<?php page_footer(); ?>
