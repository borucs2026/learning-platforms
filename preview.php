<?php
// Shows a file inside the browser (PDF and TXT). Same access rules as download.php; previews are not counted as downloads.
require_once __DIR__.'/includes/db.php';
require_login();
$id=(int)($_GET['id']??0); $fileId=(int)($_GET['file']??0);
$s=db()->prepare('SELECT f.*,m.status,m.user_id FROM material_files f JOIN materials m ON m.id=f.material_id WHERE f.material_id=? AND f.id=?');
$s->execute([$id,$fileId]);$f=$s->fetch();
if(!$f||($f['status']!=='approved'&&!is_admin()&&$f['user_id']!=user()['id'])){http_response_code(404);exit('File not available.');}
$ext=strtolower((string)$f['file_type']);
if(!previewable($ext)){http_response_code(415);exit('Preview is not available for this file type. Please download it.');}
$path=UPLOAD_DIR.'/'.basename($f['file_name']);
if(!is_file($path)){http_response_code(404);exit('File is missing.');}
header('Content-Type: '.($ext==='pdf'?'application/pdf':(in_array($ext,['html','htm'],true)?'text/html; charset=utf-8':'text/plain; charset=utf-8')));
header('Content-Disposition: inline; filename="'.rawurlencode($f['original_name']).'"');
header('Content-Length: '.filesize($path));
header('X-Content-Type-Options: nosniff');
if($ext!=='pdf')header("Content-Security-Policy: sandbox"); // HTML/TXT run in a sandbox: no scripts, no access to the site
readfile($path);
exit;
