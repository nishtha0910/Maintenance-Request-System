<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db=new mysqli('localhost','root','','maintenance_request_system');
$db->set_charset('utf8mb4');
$d=json_decode(stream_get_contents(STDIN),true);
if ($d['action']==='seed') {
 $db->begin_transaction();
 $users=[];
 foreach (['tenant','tenant','admin'] as $i=>$role) {
  $email='m4-'.$d['run'].'-'.$i.'@example.invalid';$name='Milestone 4 temporary test';$hash=password_hash($d['password'],PASSWORD_BCRYPT);
  $q=$db->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');$q->bind_param('ssss',$name,$email,$hash,$role);$q->execute();
  $users[]=['id'=>$db->insert_id,'email'=>$email,'role'=>$role];
 }
 $uid=$users[0]['id'];$payload='<script>alert("m4-test")</script>';
 $q=$db->prepare("INSERT INTO maintenance_requests (user_id,title,description,priority,status) VALUES (?,?,?,'Medium','Submitted')");$q->bind_param('iss',$uid,$payload,$payload);$q->execute();$rid=$db->insert_id;
 $db->commit();echo json_encode(['users'=>$users,'request'=>$rid]);
} elseif($d['action']==='cleanup') {
 foreach ($d['users'] as $u) {
  if (!preg_match('/^m4-[a-f0-9]+-[012]@example.invalid$/',$u['email'])) throw new RuntimeException('Invalid fixture identity');
  $q=$db->prepare('DELETE r FROM maintenance_requests r JOIN users u ON r.user_id=u.user_id WHERE u.user_id=? AND u.email=?');$q->bind_param('is',$u['id'],$u['email']);$q->execute();
  $q=$db->prepare('DELETE FROM users WHERE user_id=? AND email=?');$q->bind_param('is',$u['id'],$u['email']);$q->execute();
 }
 echo 'Temporary fixtures removed';
}
