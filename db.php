<?php
// Database connection and helper functions (shared by every PHP page).

// ===================== DATABASE SETTINGS =====================
// The site picks the right settings automatically:
//  - on your own computer (XAMPP, http://localhost/...) it uses the LOCAL values
//  - on a web host (InfinityFree, etc.) it uses the HOSTING values
// Fill in the HOSTING values from your host's "MySQL Databases" page.
$__host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (str_contains($__host, 'localhost') || str_starts_with($__host, '127.0.0.1')) {
    // LOCAL (XAMPP defaults)
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'olms_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // HOSTING (InfinityFree): copy these four values from your control panel
    define('DB_HOST', 'sqlXXX.infinityfree.com');   // MySQL host name (NOT localhost)
    define('DB_NAME', 'if0_XXXXXXXX_learnshare');   // database name, with the if0_ prefix
    define('DB_USER', 'if0_XXXXXXXX');              // MySQL username
    define('DB_PASS', 'YOUR_PASSWORD_HERE');        // your hosting account password
}
// Set to true only while fixing problems: shows the real error message.
define('DEBUG', false);
// =============================================================
define('APP_NAME', 'LearnShare');
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024); // 10 MB
define('UPLOAD_DIR', __DIR__ . '/../uploads');

if (DEBUG) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
if (session_status() === PHP_SESSION_NONE) session_start();

function db(){
  static $pdo=null;
  if($pdo===null){
    try{
      $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    }catch(PDOException $e){
      http_response_code(503);
      echo '<!doctype html><meta charset="utf-8"><title>Database error</title><body style="font-family:Arial;max-width:640px;margin:60px auto;padding:0 20px"><h2>Cannot connect to the database</h2><p>Open <code>includes/db.php</code> and check the DB_HOST, DB_NAME, DB_USER and DB_PASS values for this server, then make sure <code>database_hosting.sql</code> was imported.</p>';
      if(DEBUG) echo '<pre style="background:#f3f3f3;padding:12px;white-space:pre-wrap">'.htmlspecialchars($e->getMessage()).'</pre>';
      echo '</body>';
      exit;
    }
  }
  return $pdo;
}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function user(){static $u=null;if(!isset($_SESSION['user_id']))return null;if($u===null){$s=db()->prepare('SELECT id,full_name,email,role,department,bio,photo FROM users WHERE id=?');$s->execute([$_SESSION['user_id']]);$u=$s->fetch()?:null;}return $u;}
function is_admin(){return user()&&user()['role']==='admin';}
function require_login(){
  if(!user()){
    // Remember the page they wanted (e.g. browse.php?q=algebra) so login.php can send them back to it.
    $page=basename(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)??'');
    $qs=$_SERVER['QUERY_STRING']??'';
    if(preg_match('/^[A-Za-z0-9_]+\.php$/',$page)&&$page!=='login.php'&&$page!=='logout.php')$_SESSION['after_login']=$page.($qs!==''?'?'.$qs:'');
    redirect('login.html?error=login_required');
  }
}
function require_admin(){require_login();if(!is_admin()){http_response_code(403);exit('Forbidden. Admin access only.');}}
function redirect($path){header('Location: '.$path);exit;}
function flash($type,$message){$_SESSION['flash']=['type'=>$type,'message'=>$message];}
function csrf_field(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function csrf_check(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Invalid session token. Refresh and retry.');}}
function selected($a,$b){return $a===$b?'selected':'';}
function file_icon($mime){if(str_contains($mime,'pdf'))return '📕';if(str_contains($mime,'presentation'))return '📊';if(str_contains($mime,'word'))return '📝';if(str_contains($mime,'zip'))return '📦';if(str_contains($mime,'html'))return '🌐';return '📄';}
function detect_mime($path){
  if(class_exists('finfo'))return (new finfo(FILEINFO_MIME_TYPE))->file($path);
  if(function_exists('mime_content_type'))return mime_content_type($path);
  return '';
}
function format_size($bytes){if($bytes>=1048576)return round($bytes/1048576,1).' MB';if($bytes>=1024)return round($bytes/1024).' KB';return $bytes.' B';}

// ---------- Departments, courses and file upload helpers ----------
function departments(){return db()->query('SELECT id,name FROM departments ORDER BY name')->fetchAll();}
// Find the official spelling of a department, or create it when it is new (any department may register).
// Returns the department name, or false when the text is not a usable name.
function resolve_department($raw){
  $name=trim(preg_replace('/\s+/u',' ',(string)$raw));
  if($name===''||mb_strlen($name)>120||!preg_match('/^[\p{L}\p{N} &\-.,\'()\/]+$/u',$name))return false;
  if($name===mb_strtolower($name))$name=mb_convert_case($name,MB_CASE_TITLE,'UTF-8'); // "civil engineering" -> "Civil Engineering"
  $q=db()->prepare('SELECT name FROM departments WHERE LOWER(name)=LOWER(?)');$q->execute([$name]);
  $off=$q->fetchColumn();if($off!==false)return $off;           // already exists: use its official spelling
  db()->prepare('INSERT IGNORE INTO departments(name) VALUES(?)')->execute([$name]);
  $q->execute([$name]);$off=$q->fetchColumn();return $off!==false?$off:false;
}
function courses(){return db()->query('SELECT c.id,c.code,c.name,c.dept_id,d.name AS dept_name FROM courses c JOIN departments d ON d.id=c.dept_id ORDER BY c.name')->fetchAll();}
function find_course($id){$s=db()->prepare('SELECT c.id,c.code,c.name,d.name AS dept FROM courses c JOIN departments d ON d.id=c.dept_id WHERE c.id=?');$s->execute([(int)$id]);return $s->fetch()?:null;}
function course_label($c){return ($c['code']!==''?$c['code'].' - ':'').$c['name'];}
// Department + Course fields.
//  - department has courses  -> Course is a dropdown (with an "Other course" choice that opens a text box)
//  - department has no courses -> Course is a text box
function category_picker($selCourseId=0,$selCourseName='',$selDeptId=0){
  $deps=departments();$all=courses();$selDept=(int)$selDeptId;
  foreach($all as $c)if((int)$c['id']===(int)$selCourseId)$selDept=(int)$c['dept_id'];
  echo '<div class="form-grid"><label>Department *<select name="department_id" id="dept" required><option value="">Select department</option>';
  foreach($deps as $d)echo '<option value="'.(int)$d['id'].'" '.((int)$d['id']===$selDept?'selected':'').'>'.h($d['name']).'</option>';
  echo '</select></label><div><label id="courseSelWrap">Course *<select name="course_id" id="course"></select></label>'
    .'<label id="courseTxtWrap" hidden>Course name *<input type="text" name="course_name" id="courseName" maxlength="150" placeholder="Type the course name" value="'.h($selCourseName).'"><small>This course will be added to the list for this department.</small></label></div></div>';
  $fl=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT;
  $js=<<<'JS'
var d=document.getElementById("dept"),c=document.getElementById("course"),cn=document.getElementById("courseName"),sw=document.getElementById("courseSelWrap"),tw=document.getElementById("courseTxtWrap");
function opt(v,t){var o=document.createElement("option");o.value=v;o.textContent=t;c.appendChild(o);return o;}
function toggle(){var other=c.value==="__other";tw.hidden=!other;cn.disabled=!other;cn.required=other;}
function fill(){
  c.innerHTML="";
  if(!d.value){sw.hidden=false;tw.hidden=true;c.disabled=false;c.required=true;cn.disabled=true;cn.required=false;opt("","Choose a department first");return;}
  var list=C.filter(function(x){return String(x.dept_id)===d.value;});
  if(!list.length){sw.hidden=true;c.disabled=true;c.required=false;tw.hidden=false;cn.disabled=false;cn.required=true;return;}
  sw.hidden=false;c.disabled=false;c.required=true;
  opt("","Select course");
  list.forEach(function(x){var o=opt(x.id,(x.code?x.code+" - ":"")+x.name);if(Number(x.id)===sel)o.selected=true;});
  var other=opt("__other","+ Other course (type its name)");
  if(!sel&&selName)other.selected=true;
  toggle();
}
d.addEventListener("change",function(){sel=0;selName="";fill();});
c.addEventListener("change",toggle);
fill();
JS;
  echo '<script>(function(){var C='.json_encode($all,$fl).',sel='.(int)$selCourseId.',selName='.json_encode((string)$selCourseName,$fl).';'.$js.'})();</script>';
}
// Reads department_id + (course_id | course_name) from the form. Returns ['name','dept',...] or null when invalid.
// A typed course name that does not exist yet is flagged 'new' (call ensure_course() once the upload succeeded).
function resolve_course(){
  $s=db()->prepare('SELECT id,name FROM departments WHERE id=?');$s->execute([(int)($_POST['department_id']??0)]);$dep=$s->fetch();
  if(!$dep)return null;
  $cid=(int)($_POST['course_id']??0);
  if($cid>0){$c=find_course($cid);return($c&&$c['dept']===$dep['name'])?$c:null;}
  $name=trim(preg_replace('/\s+/',' ',(string)($_POST['course_name']??'')));
  if($name===''||mb_strlen($name)>150)return null;
  $e=db()->prepare('SELECT c.id,c.code,c.name,d.name AS dept FROM courses c JOIN departments d ON d.id=c.dept_id WHERE c.dept_id=? AND LOWER(c.name)=LOWER(?)');
  $e->execute([$dep['id'],$name]);
  if($row=$e->fetch())return $row;
  return ['id'=>0,'code'=>'','name'=>$name,'dept'=>$dep['name'],'dept_id'=>(int)$dep['id'],'new'=>true];
}
function ensure_course(array $c){
  if(empty($c['new']))return;
  db()->prepare('INSERT IGNORE INTO courses(code,name,dept_id) VALUES(?,?,?)')->execute(['',$c['name'],(int)$c['dept_id']]);
}
// Validates and stores an uploaded file. Returns ['error'=>...] or the stored file details.
function save_upload($f){
  if($f&&in_array(($f['error']??0),[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true))return ['error'=>'File is too large for the server (limit 10 MB per file).'];
  if(!$f||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)return ['error'=>'Choose a file to upload.'];
  if($f['size']>MAX_UPLOAD_BYTES)return ['error'=>'File must be 10 MB or smaller.'];
  $allowed=['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','ppt'=>'application/vnd.ms-powerpoint','pptx'=>'application/vnd.openxmlformats-officedocument.presentationml.presentation','txt'=>'text/plain','html'=>'text/html','htm'=>'text/html','zip'=>'application/zip'];
  $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
  $mime=detect_mime($f['tmp_name'])?:($allowed[$ext]??'');
  $ok=isset($allowed[$ext])&&($mime===$allowed[$ext]
    ||($ext==='zip'&&in_array($mime,['application/x-zip-compressed','application/octet-stream']))
    ||(in_array($ext,['docx','pptx'])&&$mime==='application/zip')
    ||(in_array($ext,['html','htm'])&&in_array($mime,['text/html','text/plain','application/xhtml+xml','text/xml','application/xml'])));
  if(!$ok)return ['error'=>'Allowed files: PDF, DOC/DOCX, PPT/PPTX, TXT, HTML or ZIP.'];
  if(!is_dir(UPLOAD_DIR))mkdir(UPLOAD_DIR,0750,true);
  $stored=bin2hex(random_bytes(20)).'.'.$ext;
  if(!move_uploaded_file($f['tmp_name'],UPLOAD_DIR.'/'.$stored))return ['error'=>'Upload failed. Please try again.'];
  return ['stored'=>$stored,'ext'=>$ext,'mime'=>$allowed[$ext],'name'=>basename($f['name']),'size'=>(int)$f['size']];
}
function remove_file($storedName){$p=UPLOAD_DIR.'/'.basename((string)$storedName);if(is_file($p))@unlink($p);}

// ---------- Version 2 helpers: avatars, multi-file materials, ratings, pagination, charts ----------
function avatar($name,$photo='',$size=36){
  $s=(int)$size;
  if($photo&&is_file(UPLOAD_DIR.'/avatars/'.basename($photo)))
    return '<img class="avatar" src="uploads/avatars/'.h(rawurlencode(basename($photo))).'" alt="" width="'.$s.'" height="'.$s.'">';
  $parts=preg_split('/\s+/',trim((string)$name));
  $ini=mb_strtoupper(mb_substr($parts[0]??'?',0,1)).(count($parts)>1?mb_strtoupper(mb_substr(end($parts),0,1)):'');
  return '<span class="avatar avatar-initials" style="width:'.$s.'px;height:'.$s.'px;font-size:'.max(10,(int)($s*.4)).'px">'.h($ini).'</span>';
}
// Saves a profile photo (JPG/PNG/WEBP, max 2 MB). Crops it to a 256x256 square when the GD extension is available.
function save_avatar($f){
  if(!$f||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)return ['error'=>'Photo upload failed. Please try again.'];
  if($f['size']>2*1024*1024)return ['error'=>'Profile photo must be 2 MB or smaller.'];
  $info=@getimagesize($f['tmp_name']);
  $types=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
  if(!$info||!isset($types[$info[2]]))return ['error'=>'Profile photo must be a JPG, PNG or WEBP image.'];
  $dir=UPLOAD_DIR.'/avatars'; if(!is_dir($dir))mkdir($dir,0755,true);
  $ext=$types[$info[2]]; $stored=bin2hex(random_bytes(16)).'.'.$ext; $dest=$dir.'/'.$stored; $ok=false;
  if(function_exists('imagecreatetruecolor')){
    if($info[2]===IMAGETYPE_JPEG)$src=@imagecreatefromjpeg($f['tmp_name']);
    elseif($info[2]===IMAGETYPE_PNG)$src=@imagecreatefrompng($f['tmp_name']);
    else $src=function_exists('imagecreatefromwebp')?@imagecreatefromwebp($f['tmp_name']):false;
    if($src){
      $w=imagesx($src);$hh=imagesy($src);$side=min($w,$hh);$dst=imagecreatetruecolor(256,256);
      if($ext!=='jpg'){imagealphablending($dst,false);imagesavealpha($dst,true);}
      imagecopyresampled($dst,$src,0,0,intdiv($w-$side,2),intdiv($hh-$side,2),256,256,$side,$side);
      if($ext==='jpg')$ok=imagejpeg($dst,$dest,88);
      elseif($ext==='png')$ok=imagepng($dst,$dest);
      else $ok=function_exists('imagewebp')?imagewebp($dst,$dest,88):false;
      imagedestroy($src);imagedestroy($dst);
    }
  }
  if(!$ok&&!move_uploaded_file($f['tmp_name'],$dest))return ['error'=>'Could not save the photo.'];
  return ['stored'=>$stored];
}
function remove_avatar($name){if(!$name)return;$p=UPLOAD_DIR.'/avatars/'.basename((string)$name);if(is_file($p))@unlink($p);}

// ----- several files per material -----
function normalize_files($f){
  $out=[]; if(!$f||!isset($f['name']))return $out;
  if(!is_array($f['name'])){if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$out[]=$f;return $out;}
  foreach($f['name'] as $i=>$n){
    if(($f['error'][$i]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
    $out[]=['name'=>$n,'type'=>$f['type'][$i]??'','tmp_name'=>$f['tmp_name'][$i]??'','error'=>$f['error'][$i],'size'=>$f['size'][$i]??0];
  }
  return $out;
}
// Saves every chosen file (each up to 10 MB, up to $max files). All-or-nothing: on an error nothing is kept.
function save_uploads($f,$max=10){
  $list=normalize_files($f);
  if(!$list)return ['error'=>'Choose at least one file to upload.'];
  if(count($list)>$max)return ['error'=>'You can upload at most '.$max.' files at once.'];
  $done=[];
  foreach($list as $one){
    $r=save_upload($one);
    if(isset($r['error'])){foreach($done as $d)remove_file($d['stored']);return ['error'=>basename($one['name']).': '.$r['error']];}
    $done[]=$r;
  }
  return ['files'=>$done];
}
// True when the browser sent more data than PHP's post_max_size allows (PHP then drops $_POST and $_FILES).
function post_too_large(){return $_SERVER['REQUEST_METHOD']==='POST'&&empty($_POST)&&empty($_FILES)&&(int)($_SERVER['CONTENT_LENGTH']??0)>0;}
function material_files_of($mid){$s=db()->prepare('SELECT * FROM material_files WHERE material_id=? ORDER BY id');$s->execute([(int)$mid]);return $s->fetchAll();}
function add_material_files($mid,array $files){
  $ins=db()->prepare('INSERT INTO material_files(material_id,file_name,original_name,mime_type,file_type,file_size) VALUES(?,?,?,?,?,?)');
  foreach($files as $f)$ins->execute([(int)$mid,$f['stored'],$f['name'],$f['mime'],$f['ext'],$f['size']]);
  sync_primary($mid);
}
// materials.file_* columns describe the first file; file_size is the total of all files.
function sync_primary($mid){
  $fs=material_files_of($mid); if(!$fs)return;
  $f=$fs[0]; $total=array_sum(array_column($fs,'file_size'));
  db()->prepare('UPDATE materials SET file_name=?,original_name=?,mime_type=?,file_type=?,file_size=? WHERE id=?')->execute([$f['file_name'],$f['original_name'],$f['mime_type'],$f['file_type'],$total,(int)$mid]);
}
// Deletes the stored files of these materials from the disk (call BEFORE deleting the database rows).
function delete_material_disk(array $ids){
  $ids=array_values(array_map('intval',$ids)); if(!$ids)return;
  $in=implode(',',array_fill(0,count($ids),'?'));
  $a=db()->prepare("SELECT file_name FROM material_files WHERE material_id IN ($in)");$a->execute($ids);
  $b=db()->prepare("SELECT file_name FROM materials WHERE id IN ($in)");$b->execute($ids);
  foreach(array_unique(array_merge($a->fetchAll(PDO::FETCH_COLUMN),$b->fetchAll(PDO::FETCH_COLUMN))) as $n)remove_file($n);
}
function previewable($ext){return in_array(strtolower((string)$ext),['pdf','txt','html','htm'],true);}

// ----- ratings / favorites display -----
function stars_html($avg,$cnt){
  $r=(int)round((float)$avg);
  $txt=$cnt?number_format((float)$avg,1).' ('.(int)$cnt.')':'No ratings yet';
  return '<span class="stars" title="'.h($cnt?number_format((float)$avg,1).' out of 5':'No ratings yet').'">'.str_repeat('★',$r).str_repeat('☆',5-$r).'</span> <span class="rating-text">'.h($txt).'</span>';
}
function current_page(){
  $p=basename(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)??''); $q=$_SERVER['QUERY_STRING']??'';
  return preg_match('/^[A-Za-z0-9_]+\.php$/',$p)?$p.($q!==''?'?'.$q:''):'browse.php';
}
function safe_back($v,$default){return preg_match('/^[A-Za-z0-9_]+\.php(\?[^\r\n]*)?$/',(string)$v)?$v:$default;}

// ----- pagination: <nav> with Prev / numbers / Next. $params are the other query values to keep. -----
function pager($page,$pages,array $params,$key='page'){
  if($pages<2)return '';
  $link=function($p,$label)use($params,$key){return '<a href="?'.h(http_build_query(array_merge($params,[$key=>$p]))).'">'.$label.'</a>';};
  $o='<nav class="pager" aria-label="Pages">';
  $o.=$page>1?$link($page-1,'← Prev'):'<span class="disabled">← Prev</span>';
  $from=max(1,$page-2);$to=min($pages,$page+2);
  if($from>1){$o.=$link(1,'1');if($from>2)$o.='<span class="dots">…</span>';}
  for($i=$from;$i<=$to;$i++)$o.=$i===$page?'<span class="current">'.$i.'</span>':$link($i,(string)$i);
  if($to<$pages){if($to<$pages-1)$o.='<span class="dots">…</span>';$o.=$link($pages,(string)$pages);}
  $o.=$page<$pages?$link($page+1,'Next →'):'<span class="disabled">Next →</span>';
  return $o.'</nav>';
}

// ----- charts (drawn by js/charts.js; $type = bar | hbar | doughnut | line) -----
function chart_card($title,$type,array $labels,array $values,$wide=false){
  return '<div class="chart-card'.($wide?' wide':'').'"><h3>'.h($title).'</h3><div class="chart" data-type="'.h($type).'" data-labels="'.h(json_encode(array_values($labels),JSON_UNESCAPED_UNICODE)).'" data-values="'.h(json_encode(array_map(fn($v)=>$v+0,array_values($values)))).'"></div></div>';
}
function daily_downloads($days=14){
  $map=[];
  try{foreach(db()->query('SELECT DATE(downloaded_at) d,COUNT(*) c FROM downloads WHERE downloaded_at>=CURDATE()-INTERVAL '.((int)$days-1).' DAY GROUP BY DATE(downloaded_at)')->fetchAll() as $r)$map[$r['d']]=(int)$r['c'];}catch(Throwable $e){}
  $labels=[];$vals=[];
  for($i=$days-1;$i>=0;$i--){$d=date('Y-m-d',strtotime("-$i day"));$labels[]=date('M j',strtotime($d));$vals[]=$map[$d]??0;}
  return [$labels,$vals];
}

// Page layout (replaces the old header.php / footer.php files).
function page_header($title='Learning materials'){
  $flash=$_SESSION['flash']??null;unset($_SESSION['flash']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h(APP_NAME)?> | <?=h($title)?></title><link rel="icon" type="image/png" href="images/logo.png"><link rel="stylesheet" href="css/style.css"></head><body><header class="navbar"><a class="brand" href="index.html"><img class="brand-logo" src="images/logo.png" alt="Borana University logo" width="38" height="38">Learn<span>Share</span></a><nav><a href="browse.php">Library</a><?php if(user()):?><a href="dashboard.php">Dashboard</a><a href="upload.php">Upload</a><a href="browse.php?fav=1">Favorites</a><?php if(is_admin()):?><a href="admin_dashboard.php">Admin</a><?php endif?><a class="nav-profile" href="profile.php"><?=avatar(user()['full_name'],user()['photo']??'',28)?>Profile</a><a class="nav-cta" href="logout.php">Logout</a><?php else:?><a href="login.html">Login</a><a class="nav-cta" href="register.html">Get started</a><?php endif?></nav></header><?php if($flash):?><div class="flash <?=h($flash['type'])?>"><?=h($flash['message'])?></div><?php endif?>
<?php
}
function page_footer(){
?><footer><div class="footer-brand"><img class="footer-logo" src="images/logo.png" alt="" width="30" height="30"> LearnShare <span>• Borana University</span></div><p>Academic resources shared by students, for students.</p><small>Web Programming Group 5 · 2026</small></footer><script src="js/main.js"></script><script src="js/charts.js"></script></body></html>
<?php
}
