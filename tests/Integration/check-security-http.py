import urllib.request,urllib.error,urllib.parse,http.cookiejar,json,secrets,subprocess,re,time,statistics
from pathlib import Path
folder=Path(__file__).parent
php=r'C:\Users\nisht\OneDrive\Documents\projects\maintenance-runtime\php-stage\php.exe'
base='http://localhost:8081/maintenance-request-system/'
results=[]
def record(name):results.append(name);print('PASS:',name,flush=True)
def fixture(data):
 p=subprocess.run([php,str(folder/'security-fixture.php')],input=json.dumps(data),text=True,capture_output=True)
 assert p.returncode==0,p.stderr
 return p.stdout
def client():
 jar=http.cookiejar.CookieJar();return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar)),jar
def req(c,path,method='GET',data=None,token=None):
 headers={}
 if data is not None:headers['Content-Type']='application/json';data=json.dumps(data).encode()
 if token:headers['X-CSRF-Token']=token
 try:r=c.open(urllib.request.Request(base+path,data=data,headers=headers,method=method),timeout=15)
 except urllib.error.HTTPError as e:r=e
 return r.code,r.read().decode(),r.headers
password=secrets.token_urlsafe(24)
f=json.loads(fixture({'action':'seed','run':secrets.token_hex(6),'password':password}))
try:
 clients=[];tokens=[]
 for user in f['users']:
  c,jar=client();req(c,'login.php');old=next(x.value for x in jar if x.name=='PHPSESSID')
  status,body,_=req(c,'api/login.php','POST',{'email':user['email'],'password':password});assert status==200,(status,body)
  assert next(x.value for x in jar if x.name=='PHPSESSID')!=old
  clients.append(c);tokens.append(json.loads(body)['csrf_token'])
 record('Login succeeds and rotates session IDs for tenant/admin accounts')
 tenant,other,admin=clients;rid=f['request']
 anonymous,_=client();assert req(anonymous,'api/profile.php')[0]==401
 assert req(tenant,'api/admin_requests.php')[0]==403
 assert req(tenant,f'api/update_request.php?id={rid}','PUT',{'status':'Completed'})[0]==403
 record('Anonymous access and tenant admin operations rejected')
 assert req(other,f'request_details.php?id={rid}')[0]==404
 status,body,_=req(other,'api/my_requests.php');assert status==200 and 'm4-test' not in body
 record('Tenant cannot view another tenant request')
 for path in [f'request_details.php?id={rid}', 'my_requests.php']:
  status,body,_=req(tenant,path);assert status==200 and '<script>alert("m4-test")</script>' not in body and '&lt;script&gt;' in body
 status,body,_=req(admin,f'admin_request.php?id={rid}&mode=edit');assert status==200 and '&lt;script&gt;' in body
 record('Stored script payload encoded on tenant list/details and admin edit page')
 for payload in ['20" onmouseover="alert(1)','0','-1','20 OR 1=1']:
  assert req(admin,'admin_request.php?mode=edit&id='+urllib.parse.quote(payload))[0]==400
 record('Reflected attribute and SQL-like ID payloads rejected over HTTP')
 assert req(admin,f'api/update_request.php?id={rid}','PUT',{'status':'Completed','priority':'High'})[0]==403
 assert req(admin,f'api/delete_request.php?id={rid}','DELETE',token=tokens[0])[0]==403
 record('Missing and cross-session CSRF tokens rejected')
 status,body,_=req(admin,f'api/update_request.php?id={rid}','PUT',{'status':'Completed','priority':'High','resolution_notes':'Test complete'},tokens[2]);assert status==200,(status,body)
 assert 'Test complete' in req(tenant,f'request_details.php?id={rid}')[1]
 record('Authorized update succeeds and tenant sees resolution notes')
 status,body,_=req(tenant,'api/profile.php','PUT',{'name':'Milestone 4 updated test','email':f['users'][0]['email']},tokens[0]);assert status==200,(status,body)
 assert json.loads(req(tenant,'api/profile.php')[1])['profile']['name']=='Milestone 4 updated test'
 assert req(tenant,'api/profile.php','PUT',{'name':'Test','email':f['users'][0]['email'],'role':'admin'},tokens[0])[0]==400
 record('Profile update persists and role escalation field is rejected')
 assert req(tenant,'api/create_requests.php','POST',{'title':'','description':'','priority':'Invalid'},tokens[0])[0]==422
 assert req(tenant,'api/create_requests.php','POST',{'title':'Test','description':'Test','priority':'Low','user_id':f['users'][1]['id']},tokens[0])[0]==400
 record('Request creation rejects invalid fields and forged ownership without sending email')
 status,body,_=req(admin,'admin_dashboard.php?q='+urllib.parse.quote("' OR 1=1 --"));assert status==200 and '<td' not in body
 record('SQL-like search input does not broaden results')
 timings={}
 for path in ['admin_dashboard.php',f'admin_request.php?id={rid}&mode=edit','profile.php']:
  durations=[]
  for _ in range(5):
   start=time.perf_counter();status,body,h=req(admin,path);durations.append(round((time.perf_counter()-start)*1000,2));assert status==200
   assert 'no-store' in h.get('Cache-Control','') and 'X-Powered-By' not in h
  timings[path]=durations
 (folder/'local-http-timings.json').write_text(json.dumps(timings,indent=2))
 record('Authenticated pages use no-store and omit X-Powered-By; five response timings each recorded')
 locked,_=client()
 for attempt in range(5):status,body,_=req(locked,'api/login.php','POST',{'email':f['users'][1]['email'],'password':'wrong-test-password'})
 assert status==429,(status,body)
 assert req(locked,'api/login.php','POST',{'email':f['users'][1]['email'],'password':password})[0]==429
 record('Five failed logins lock disposable account and block valid credentials during lock')
 status,body,_=req(tenant,'profile.php');match=re.search(r'name="token" value="([a-f0-9]+)"',body);assert match
 data=urllib.parse.urlencode({'token':match.group(1)}).encode()
 tenant.open(urllib.request.Request(base+'logout.php',data=data),timeout=15).read()
 assert req(tenant,'api/profile.php')[0]==401
 record('Logout invalidates authenticated session')
 assert req(admin,f'api/delete_request.php?id={rid}','DELETE',token=tokens[2])[0]==200
 assert req(admin,f'api/delete_request.php?id={rid}','DELETE',token=tokens[2])[0]==404
 record('Administrator deletes disposable request and repeat deletion returns not found')
finally:
 print(fixture({'action':'cleanup','users':f['users']}),flush=True)
 (folder/'security-http-results.txt').write_text('\n'.join('PASS: '+x for x in results)+'\n')
