<?php
// Library: search + filter + sort approved materials, 9 per page (signed-in users only).
require_once __DIR__.'/includes/db.php';
require_login();
$uid=user()['id'];
$q=trim($_GET['q']??''); $course=trim($_GET['course']??''); $dept=trim($_GET['department']??''); $type=strtolower(trim($_GET['type']??''));
$favOnly=($_GET['fav']??'')==='1';
$types=['pdf'=>'PDF','doc'=>'Word (DOC)','docx'=>'Word (DOCX)','ppt'=>'PowerPoint (PPT)','pptx'=>'PowerPoint (PPTX)','txt'=>'Text','html'=>'HTML','htm'=>'HTML (HTM)','zip'=>'ZIP'];
$sorts=[
  'newest'   =>['Newest first','m.created_at DESC'],
  'oldest'   =>['Oldest first','m.created_at ASC'],
  'title'    =>['Title A–Z','m.title ASC'],
  'downloads'=>['Most downloaded','m.downloads DESC, m.created_at DESC'],
  'rating'   =>['Top rated','avg_stars DESC, rating_count DESC, m.created_at DESC'],
  'favorites'=>['Most favorited','fav_count DESC, m.created_at DESC'],
];
$sort=$_GET['sort']??'newest'; if(!isset($sorts[$sort]))$sort='newest';
$perPage=9;

$where=" WHERE m.status='approved'"; $wargs=[];
if($q!==''){ $where.=" AND (m.title LIKE ? OR m.description LIKE ? OR m.course LIKE ?)"; $like='%'.$q.'%'; array_push($wargs,$like,$like,$like); }
if($course!==''){ $where.=" AND m.course=?"; $wargs[]=$course; }
if($dept!==''){ $where.=" AND m.department=?"; $wargs[]=$dept; }
if(isset($types[$type])){ $where.=" AND m.file_type=?"; $wargs[]=$type; }
if($favOnly){ $where.=" AND EXISTS(SELECT 1 FROM favorites ff WHERE ff.material_id=m.id AND ff.user_id=?)"; $wargs[]=$uid; }

$cnt=db()->prepare('SELECT COUNT(*) FROM materials m'.$where);$cnt->execute($wargs);$total=(int)$cnt->fetchColumn();
$pages=max(1,(int)ceil($total/$perPage));
$page=min(max(1,(int)($_GET['page']??1)),$pages);
$offset=($page-1)*$perPage;

$sql="SELECT m.*,u.full_name,u.photo,
 COALESCE(r.avg_stars,0) avg_stars, COALESCE(r.cnt,0) rating_count, COALESCE(fc.cnt,0) fav_count,
 (mf.user_id IS NOT NULL) is_fav,
 (SELECT COUNT(*) FROM material_files x WHERE x.material_id=m.id) file_count
 FROM materials m JOIN users u ON u.id=m.user_id
 LEFT JOIN (SELECT material_id,AVG(stars) avg_stars,COUNT(*) cnt FROM ratings GROUP BY material_id) r ON r.material_id=m.id
 LEFT JOIN (SELECT material_id,COUNT(*) cnt FROM favorites GROUP BY material_id) fc ON fc.material_id=m.id
 LEFT JOIN favorites mf ON mf.material_id=m.id AND mf.user_id=?"
 .$where.' ORDER BY '.$sorts[$sort][1].' LIMIT '.(int)$perPage.' OFFSET '.(int)$offset;
$stmt=db()->prepare($sql);$stmt->execute(array_merge([$uid],$wargs));$materials=$stmt->fetchAll();

$deptList=departments(); $courseList=courses();
$keep=array_filter(['q'=>$q,'department'=>$dept,'course'=>$course,'type'=>$type,'sort'=>$sort!=='newest'?$sort:'','fav'=>$favOnly?'1':''],fn($v)=>$v!=='');
$back=current_page();
page_header($favOnly?'My favorites':'Browse materials'); ?>
<section class="section"><div class="section-head"><div><span class="eyebrow"><?=$favOnly?'YOUR COLLECTION':'RESOURCE LIBRARY'?></span><h2><?=$favOnly?'My favorites':'Explore materials'?></h2></div><span class="count-pill"><?=$total?> resource<?=$total===1?'':'s'?><?=$pages>1?' · page '.$page.' of '.$pages:''?></span></div>
<form class="filterbar" method="get"><input name="q" value="<?=h($q)?>" placeholder="Search title, course, keywords...">
<select name="department"><option value="">All departments</option><?php foreach($deptList as $d):?><option <?=selected($dept,$d['name'])?>><?=h($d['name'])?></option><?php endforeach?></select>
<select name="course"><option value="">All courses</option><?php foreach($courseList as $c):?><option value="<?=h($c['name'])?>" <?=selected($course,$c['name'])?>><?=h($c['name'])?></option><?php endforeach?></select>
<select name="type"><option value="">All file types</option><?php foreach($types as $k=>$label):?><option value="<?=$k?>" <?=selected($type,$k)?>><?=h($label)?></option><?php endforeach?></select>
<select name="sort" title="Sort by"><?php foreach($sorts as $k=>$sv):?><option value="<?=$k?>" <?=selected($sort,$k)?>>Sort: <?=h($sv[0])?></option><?php endforeach?></select>
<?php if($favOnly):?><input type="hidden" name="fav" value="1"><?php endif?>
<button class="btn" type="submit">Search</button><a class="btn btn-outline" href="<?=$favOnly?'browse.php?fav=1':'browse.php'?>">Reset</a></form>
<div class="cards"><?php if(!$materials):?><div class="empty"><?=$favOnly&&!$keep?'You have no favorites yet. Open a material and press “Add to favorites”.':'No approved materials found. Try a different search.'?></div><?php endif; foreach($materials as $m):?><article class="material-card"><div class="card-top"><div class="file-icon"><?=file_icon($m['mime_type'])?></div>
<form class="fav-form" method="post" action="react.php"><?=csrf_field()?><input type="hidden" name="id" value="<?=$m['id']?>"><input type="hidden" name="action" value="favorite"><input type="hidden" name="back" value="<?=h($back)?>"><button class="heart <?=$m['is_fav']?'on':''?>" type="submit" title="<?=$m['is_fav']?'Remove from favorites':'Add to favorites'?>" aria-label="<?=$m['is_fav']?'Remove from favorites':'Add to favorites'?>"><?=$m['is_fav']?'♥':'♡'?></button></form></div>
<div class="card-meta"><span><?=h($m['course'])?></span><span><?=h($m['department'])?></span><?php if($m['file_type']):?><span><?=h(strtoupper($m['file_type']))?><?=$m['file_count']>1?' +'.($m['file_count']-1):''?></span><?php endif?></div><h3><a href="material.php?id=<?=$m['id']?>"><?=h($m['title'])?></a></h3><div class="rating-line small"><?=stars_html($m['avg_stars'],$m['rating_count'])?> <span class="fav-count">· ♥ <?=(int)$m['fav_count']?></span></div><p><?=h(mb_strimwidth($m['description']??'',0,110,'…'))?></p><div class="card-footer"><small class="by"><?=avatar($m['full_name'],$m['photo']??'',22)?> <?=h($m['full_name'])?> · <?=date('M d, Y',strtotime($m['created_at']))?></small><?php if($m['file_count']>1):?><a class="btn btn-small" href="material.php?id=<?=$m['id']?>"><?=(int)$m['file_count']?> files →</a><?php else:?><a class="btn btn-small" href="download.php?id=<?=$m['id']?>">Download ↓</a><?php endif?></div></article><?php endforeach?></div>
<?=pager($page,$pages,$keep)?></section>
<?php page_footer(); ?>
