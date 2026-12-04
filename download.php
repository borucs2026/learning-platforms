<?php
// Download a material. Approved files: any signed-in user. Pending/rejected: only the uploader and admins.
// download.php?id=5            -> the material's first file (or a ZIP of all files when there are several)
// download.php?id=5&file=12    -> one specific file of the material
// download.php?id=5&all=1      -> a ZIP of every file
require_once __DIR__.'/includes/db.php';
require_login();
$id=(int)($_GET['id']??0);
$s=db()->prepare('SELECT * FROM materials WHERE id=?');$s->execute([$id]);$m=$s->fetch();
if(!$m||($m['status']!=='approved'&&!is_admin()&&$m['user_id']!=user()['id'])){http_response_code(404);exit('Material not found or not available.');}
$files=material_files_of($id);
if(!$files)$files=[['file_name'=>$m['file_name'],'original_name'=>$m['original_name'],'mime_type'=>$m['mime_type']]];
$fileId=(int)($_GET['file']??0);
$wantZip=isset($_GET['all'])||(!$fileId&&count($files)>1);
$one=null;
if(!$wantZip){
  if($fileId){foreach($files as $f)if((int)($f['id']??0)===$fileId)$one=$f;if(!$one){http_response_code(404);exit('File not found.');}}
  else $one=$files[0];
  $path=UPLOAD_DIR.'/'.basename($one['file_name']);
  if(!is_file($path)){http_response_code(404);exit('File is missing.');}
}elseif(!class_exists('ZipArchive')){
  // no ZIP support on this server: fall back to the first file
  $one=$files[0];$wantZip=false;$path=UPLOAD_DIR.'/'.basename($one['file_name']);
  if(!is_file($path)){http_response_code(404);exit('File is missing.');}
}
if($m['status']==='approved'){ // only real downloads of published files are counted
  db()->prepare('UPDATE materials SET downloads=downloads+1 WHERE id=?')->execute([$id]);
  try{db()->prepare('INSERT INTO downloads(material_id,user_id) VALUES(?,?)')->execute([$id,user()['id']]);}catch(Throwable $e){/* downloads table missing: run update.sql */}
}
if($wantZip){
  $tmp=tempnam(sys_get_temp_dir(),'lszip');
  $zip=new ZipArchive();
  if($zip->open($tmp,ZipArchive::OVERWRITE)!==true){http_response_code(500);exit('Could not create the ZIP file.');}
  $used=[];
  foreach($files as $f){
    $p=UPLOAD_DIR.'/'.basename($f['file_name']);if(!is_file($p))continue;
    $n=basename($f['original_name']);$base=$n;$i=1;
    while(isset($used[strtolower($n)])){$i++;$n=pathinfo($base,PATHINFO_FILENAME).' ('.$i.')'.(pathinfo($base,PATHINFO_EXTENSION)!==''?'.'.pathinfo($base,PATHINFO_EXTENSION):'');}
    $used[strtolower($n)]=1;$zip->addFile($p,$n);
  }
  $zip->close();
  $zipName=preg_replace('/[^A-Za-z0-9._-]+/','_',$m['title']).'.zip';
  header('Content-Type: application/zip');
  header('Content-Disposition: attachment; filename="'.$zipName.'"');
  header('Content-Length: '.filesize($tmp));
  header('X-Content-Type-Options: nosniff');
  readfile($tmp);@unlink($tmp);exit;
}
header('Content-Type: '.$one['mime_type']);
header('Content-Disposition: attachment; filename="'.rawurlencode($one['original_name']).'"');
header('Content-Length: '.filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
