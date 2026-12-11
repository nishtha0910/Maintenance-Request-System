from pathlib import Path
exec(Path(__file__).with_name('check-security-http.py').read_text().split('password=secrets.token_urlsafe')[0])
base='http://127.0.0.1:8081/maintenance-request-system/'
password=secrets.token_urlsafe(24)
f=json.loads(fixture({'action':'seed','run':secrets.token_hex(6),'password':password}))
def form(c,path,data):
 try:r=c.open(urllib.request.Request(base+path,data=urllib.parse.urlencode(data).encode()),timeout=20)
 except urllib.error.HTTPError as e:r=e
 return r.code,r.read().decode()
def token(body,form_id=None):
 # Logout is the first form. The workflow form uses the last hidden token.
 matches=re.findall(r'name="token"\s+value="([a-f0-9]+)"',body)
 assert matches,'No form token found'
 return matches[-1]
try:
 c,jar=client()
 assert req(c,'api/login.php','POST',{'email':f['users'][0]['email'],'password':password})[0]==200
 path=f'request_details.php?id={f["request"]}'
 body=req(c,path)[1]
 payload='<script>alert("comment-test")</script>'
 status,body=form(c,path,{'token':token(body),'comment_text':payload})
 assert status==200 and 'Comment added successfully' in body and '&lt;script&gt;' in body and payload not in body
 record('Tenant comment persists and script markup is encoded')
 status,body=form(c,path,{'token':'invalid','comment_text':'Must not save'})
 assert status==403
 record('Comment form rejects an invalid CSRF token')
 body=req(c,'change_password.php')[1]
 new_password=secrets.token_urlsafe(24)
 status,body=form(c,'change_password.php',{'token':token(body),'current_password':password,'new_password':new_password,'confirm_password':new_password})
 assert status==200 and 'Password changed successfully' in body
 new_client,_=client()
 assert req(new_client,'api/login.php','POST',{'email':f['users'][0]['email'],'password':password})[0]==401
 assert req(new_client,'api/login.php','POST',{'email':f['users'][0]['email'],'password':new_password})[0]==200
 record('Password change persists: old password rejected and new password accepted')
finally:
 print(fixture({'action':'cleanup','users':f['users']}),flush=True)
 Path(__file__).with_name('comment-password-results.txt').write_text('\n'.join('PASS: '+x for x in results)+'\n')
