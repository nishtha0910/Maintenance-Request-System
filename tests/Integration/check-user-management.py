from pathlib import Path
exec(Path(__file__).with_name('check-security-http.py').read_text().split('password=secrets.token_urlsafe')[0])
base='http://127.0.0.1:8081/maintenance-request-system/'
password=secrets.token_urlsafe(24)
f=json.loads(fixture({'action':'seed','run':secrets.token_hex(6),'password':password}))
def login(c,i):
 assert req(c,'api/login.php','POST',{'email':f['users'][i]['email'],'password':password})[0]==200
def csrf(c):
 status,body,_=req(c,'admin_users.php');assert status==200
 assert 'password_hash' not in body and '$2y$' not in body
 return re.search(r'name="csrf_token" value="([a-f0-9]+)"',body).group(1)
def post(c,data):
 try:r=c.open(urllib.request.Request(base+'admin_users.php',data=urllib.parse.urlencode(data,doseq=True).encode()),timeout=20)
 except urllib.error.HTTPError as e:r=e
 return r.code,r.read().decode()
try:
 tenant,_=client();admin,_=client();login(tenant,0);login(admin,2)
 anonymous,_=client();status,body,_=req(anonymous,'admin_users.php');assert status==200 and '<h1>Manage Users</h1>' not in body
 assert req(tenant,'admin_users.php')[0]==403
 assert post(tenant,{'user_id':f['users'][0]['id'],'role':'admin'})[0]==403
 record('Anonymous redirected to login and tenants denied user-management GET/POST')
 t=csrf(admin)
 assert post(admin,{'user_id':f['users'][0]['id'],'role':'admin','csrf_token':'wrong'})[0]==403
 assert post(admin,{'user_id':f['users'][0]['id'],'role':'superadmin','csrf_token':t})[0]==422
 assert post(admin,{'user_id[]':'1','role':'admin','csrf_token':t})[0]==422
 assert post(admin,{'user_id':f['users'][2]['id'],'role':'tenant','csrf_token':t})[0]==422
 record('Invalid CSRF, invalid role, malformed ID and self-demotion rejected')
 status,body=post(admin,{'user_id':f['users'][0]['id'],'role':'admin','csrf_token':t})
 assert status==200 and 'User role saved' in body
 assert req(tenant,'api/profile.php')[0]==401
 login(tenant,0);t2=csrf(tenant)
 record('Promotion persists; existing tenant session invalidated; new admin login works')
 assert post(tenant,{'user_id':f['users'][2]['id'],'role':'tenant','csrf_token':t2})[0]==200
 assert req(admin,'api/admin_requests.php')[0]==401
 login(admin,2);assert req(admin,'admin_users.php')[0]==403
 record('Demotion revokes existing admin session and subsequent login has tenant access only')
finally:
 print(fixture({'action':'cleanup','users':f['users']}),flush=True)
 Path(__file__).with_name('user-management-results.txt').write_text('\n'.join('PASS: '+x for x in results)+'\n')
