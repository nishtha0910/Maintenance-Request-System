import subprocess,json
from pathlib import Path
php=r'C:\Users\nisht\OneDrive\Documents\projects\maintenance-runtime\php-stage\php.exe'
root='C:/xampp/htdocs/maintenance-request-system'
def run(code):
 launcher=Path(__file__).with_name('reliability-runner.php')
 launcher.write_text('<?php '+code)
 p=subprocess.run([php,str(launcher)],text=True,capture_output=True)
 assert p.returncode==0,(p.returncode,p.stderr)
 return p
for age,expected in [(1799,True),(1800,False),(1801,False)]:
 code="session_start(); $_SESSION=['user_id'=>1,'role'=>'admin','last_activity'=>time()-"+str(age)+"]; $old=session_id(); session_write_close(); require '"+root+"/includes/session_security.php'; startApplicationSession(); echo json_encode(['authenticated'=>isset($_SESSION['user_id']),'rotated'=>$old!==session_id(),'cookie'=>session_get_cookie_params()]); session_destroy();"
 p=run(code); assert not p.stderr,p.stderr
 d=json.loads(p.stdout);assert d['authenticated']==expected,d
 if not expected:assert d['rotated'],d
 assert d['cookie']['httponly'] and d['cookie']['samesite']=='Lax'
 print('PASS session inactivity boundary:',age)
for uri in ['/maintenance-request-system/profile.php','/maintenance-request-system/api/profile.php']:
 # Use an included file: PHP does not call custom exception handlers for top-level -r exceptions.
 probe=Path(__file__).with_name('error-probe.php')
 probe.write_text("<?php throw new RuntimeException('SECRET-test-connection-password');")
 code="$_SERVER['REQUEST_URI']='"+uri+"';require '"+root+"/includes/security_headers.php';register_shutdown_function(function(){echo '\\nSTATUS='.http_response_code();});require '"+probe.as_posix()+"';"
 p=run(code)
 assert 'STATUS=503' in p.stdout and 'temporarily unavailable' in p.stdout.lower(),p.stdout
 assert 'SECRET' not in p.stdout+p.stderr and 'Unhandled application failure: RuntimeException' in p.stderr,p.stderr
 if '/api/' in uri: assert json.loads(p.stdout.split('\\nSTATUS=')[0])['error']
 print('PASS safe error response and sanitized server log:',uri)
print('Reliability checks completed.')
