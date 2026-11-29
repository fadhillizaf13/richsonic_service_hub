<?php
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
function respond($data, $status=200){http_response_code($status);echo json_encode($data, JSON_UNESCAPED_SLASHES);exit;}
function fail($msg,$status=400){respond(['error'=>$msg],$status);}
try {
 $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
} catch(Throwable $e){error_log($e->getMessage());fail('Database unavailable',503);}
$action=$_GET['action']??'health';
$method=$_SERVER['REQUEST_METHOD'];
$body=json_decode(file_get_contents('php://input'),true)??[];
function required($data,$key,$max=500){$v=trim((string)($data[$key]??''));if($v===''||mb_strlen($v)>$max)fail('Invalid '.$key);return $v;}
function auth($pdo){
 $header=$_SERVER['HTTP_AUTHORIZATION']??($_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'');
 if(!preg_match('/^Bearer ([a-f0-9]{64})$/i',$header,$match))fail('Login required',401);
 $s=$pdo->prepare('SELECT u.id,u.full_name,u.email,u.phone,u.role FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.token_hash=? AND s.expires_at>NOW()');
 $s->execute([hash('sha256',$match[1])]);$u=$s->fetch();if(!$u)fail('Session expired',401);return $u;
}
function admin($u){if($u['role']!=='admin')fail('Admin only',403);}
function job($pdo,$id,$u){$s=$pdo->prepare('SELECT j.*,u.email AS owner_email FROM jobs j JOIN users u ON u.id=j.user_id WHERE j.id=?');$s->execute([$id]);$j=$s->fetch();if(!$j)fail('Job not found',404);if($u['role']!=='admin' && $j['user_id']!=$u['id'])fail('Forbidden',403);return $j;}
try {
 if($action==='health')respond(['ok'=>true,'service'=>'Richsonic PHP API']);
 if($action==='register'&&$method==='POST'){
  $name=required($body,'full_name',120);$email=strtolower(required($body,'email',190));$pass=(string)($body['password']??'');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<10)fail('Valid email and password of at least 10 characters required');
  $s=$pdo->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,\'user\')');
  try{$s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);}catch(PDOException $e){if($e->getCode()==='23000')fail('Email already registered',409);throw $e;}
  respond(['message'=>'Account created. Please log in.'],201);
 }
 if($action==='login'&&$method==='POST'){
  $email=strtolower(required($body,'email',190));$pass=(string)($body['password']??'');
  $s=$pdo->prepare('SELECT * FROM users WHERE email=?');$s->execute([$email]);$u=$s->fetch();
  if(!$u||!password_verify($pass,$u['password_hash']))fail('Invalid email or password',401);
  $token=bin2hex(random_bytes(32));$s=$pdo->prepare('INSERT INTO sessions(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))');$s->execute([$u['id'],hash('sha256',$token)]);
  respond(['token'=>$token,'user'=>['id'=>$u['id'],'full_name'=>$u['full_name'],'email'=>$u['email'],'role'=>$u['role'],'phone'=>$u['phone']]]);
 }
 $u=auth($pdo);
 if($action==='me')respond(['user'=>$u]);
 if($action==='logout'&&$method==='POST'){$h=$_SERVER['HTTP_AUTHORIZATION']??'';if(preg_match('/^Bearer ([a-f0-9]{64})$/i',$h,$mm)){$s=$pdo->prepare('DELETE FROM sessions WHERE token_hash=?');$s->execute([hash('sha256',$mm[1])]);}respond(['ok'=>true]);}
 if($action==='jobs'&&$method==='GET'){
  if($u['role']==='admin'){$s=$pdo->query('SELECT j.*,u.full_name AS reporter FROM jobs j JOIN users u ON j.user_id=u.id ORDER BY j.created_at DESC LIMIT 300');}
  else{$s=$pdo->prepare('SELECT j.*,u.full_name AS reporter FROM jobs j JOIN users u ON j.user_id=u.id WHERE j.user_id=? ORDER BY j.created_at DESC LIMIT 300');$s->execute([$u['id']]);}
  respond(['jobs'=>$s->fetchAll()]);
 }
 if($action==='create_job'&&$method==='POST'){
  $category=required($body,'category',80);$product=required($body,'product_name',150);$warranty=required($body,'warranty',50);
  if(!in_array($warranty,['Valid Warranty','No Warranty','Stock Repair'],true))fail('Invalid warranty');
  $desc=required($body,'description',5000);$name=required($body,'customer_name',120);$phone=required($body,'phone',35);$address=required($body,'address',500);
  $lat=$body['latitude']??null;$lon=$body['longitude']??null;
  if(($lat!==null||$lon!==null)&&(!is_numeric($lat)||!is_numeric($lon)||$lat < -90||$lat > 90||$lon < -180||$lon > 180))fail('Invalid coordinates');
  $s=$pdo->prepare('INSERT INTO jobs(user_id,category,product_name,serial_number,warranty,description,customer_name,phone,address,latitude,longitude) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
  $s->execute([$u['id'],$category,$product,trim((string)($body['serial_number']??'')),$warranty,$desc,$name,$phone,$address,$lat,$lon]);$id=$pdo->lastInsertId();
  $s=$pdo->prepare('INSERT INTO job_events(job_id,actor_id,status,note) VALUES(?,?,?,?)');$s->execute([$id,$u['id'],'Pending','Request submitted']);respond(['id'=>$id,'message'=>'Job created'],201);
 }
 if($action==='job'&&$method==='GET'){
  $id=(int)($_GET['id']??0);$j=job($pdo,$id,$u);
  $s=$pdo->prepare('SELECT id,status,note,created_at FROM job_events WHERE job_id=? ORDER BY id DESC');$s->execute([$id]);$j['events']=$s->fetchAll();
  $s=$pdo->prepare('SELECT id,file_name FROM photos WHERE job_id=?');$s->execute([$id]);$j['photos']=$s->fetchAll();respond(['job'=>$j]);
 }
 if($action==='update_job'&&$method==='POST'){
  admin($u);$id=(int)($body['id']??0);job($pdo,$id,$u);
  $status=required($body,'status',50);$statuses=['Pending','Approved','Pickup Scheduled','Collected','Diagnosing','Waiting Parts','Repairing','Ready for Return','Completed','Rejected'];if(!in_array($status,$statuses,true))fail('Invalid status');
  $tech=trim((string)($body['technician']??''));$note=trim((string)($body['admin_note']??''));if(mb_strlen($tech)>120||mb_strlen($note)>5000)fail('Field too long');
  $pdo->beginTransaction();$s=$pdo->prepare('UPDATE jobs SET status=?,technician=?,admin_note=? WHERE id=?');$s->execute([$status,$tech,$note,$id]);
  $s=$pdo->prepare('INSERT INTO job_events(job_id,actor_id,status,note) VALUES(?,?,?,?)');$s->execute([$id,$u['id'],$status,$note]);$pdo->commit();respond(['message'=>'Job updated']);
 }
 if($action==='upload'&&$method==='POST'){
  $id=(int)($_POST['job_id']??0);job($pdo,$id,$u);
  if(!isset($_FILES['photo'])||$_FILES['photo']['error']!==UPLOAD_ERR_OK)fail('Photo upload failed');
  if($_FILES['photo']['size']>5*1024*1024)fail('Photo must be under 5MB');
  $count=$pdo->prepare('SELECT COUNT(*) FROM photos WHERE job_id=?');$count->execute([$id]);if($count->fetchColumn()>=5)fail('Maximum 5 photos');
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo']['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;if(!$ext)fail('Only JPG, PNG and WebP supported');
  $name=bin2hex(random_bytes(20)).'.'.$ext;$dir=__DIR__.'/private_uploads';if(!is_dir($dir))mkdir($dir,0700,true);
  if(!move_uploaded_file($_FILES['photo']['tmp_name'],$dir.'/'.$name))fail('Unable to save photo',500);
  $s=$pdo->prepare('INSERT INTO photos(job_id,file_name) VALUES(?,?)');$s->execute([$id,$name]);respond(['message'=>'Photo uploaded'],201);
 }
 if($action==='photo'&&$method==='GET'){
  $id=(int)($_GET['id']??0);$s=$pdo->prepare('SELECT p.file_name,p.job_id FROM photos p WHERE p.id=?');$s->execute([$id]);$photo=$s->fetch();if(!$photo)fail('Not found',404);job($pdo,$photo['job_id'],$u);
  $file=__DIR__.'/private_uploads/'.$photo['file_name'];if(!is_file($file))fail('Not found',404);
  header_remove('Content-Type');header('Content-Type: '.mime_content_type($file));header('Content-Length: '.filesize($file));readfile($file);exit;
 }
 fail('Unknown action',404);
} catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());fail('Unexpected server error',500);}
