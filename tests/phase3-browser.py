"""Playwright cases for the offline, disposable phase3-wordpress.php fixture."""
from playwright.sync_api import sync_playwright

def screens(site,base,post,req):
 root,env=site
 assert env.get('P0_NAME')=='uaskp1' and env.get('UASK_DISPOSABLE_TEST')=='YES' and (root/'.uask-disposable').is_file()
 assert base=='http://127.0.0.1:'+str(int(base.rsplit(':',1)[1]))
 err=[]
 with sync_playwright() as pw:
  b=pw.chromium.launch(channel='chrome',headless=True)
  ctx=b.new_context(viewport={'width':1280,'height':844},service_workers='block',locale='en-US',reduced_motion='reduce')
  ctx.route('**/*',lambda rt:rt.continue_() if rt.request.url.startswith((base+'/','data:','blob:')) else rt.abort())
  pg=ctx.new_page();pg.set_default_timeout(45000)
  pg.on('pageerror',lambda e:err.append(str(e)[:125]))
  pg.goto(base+'/wp-login.php')
  pg.locator('#user_login').fill('labadmin')
  pg.locator('#user_pass').fill(env['P0_LOGIN'])
  pg.locator('#user_pass').press('Enter')
  pg.wait_for_url('**/wp-admin/**')
  url=base+'/wp-admin/edit.php'
  pg.goto(url)
  def call(el):
   with pg.expect_response(lambda r:'/admin-ajax.php' in r.url and 'action=uask_contribution' in (r.request.post_data or '')) as pending:
    el.press('Enter')
   response=pending.value
   assert response.ok,(response.status,response.text()[:180])
   result=response.json()
   assert result['success'],str(result)[:130]
   return result['data']
  row=pg.locator('#post-'+post)
  row.hover()
  first=call(row.locator('.uask-occ-row'))
  assert first['grade']['critical'] and first['related']['items'][0]['matches']==1,first['related']
  assert all(first['rows']['Q'+i]['status']=='improve' for i in ['12','25','28','51','52','57','58'])
  assert first['rows']['Q47']['status']=='pending'
  print('PASS Posts Check Now, RTL, duplicate, malformed URL, stale date, units, paid and tested claims')
  def listed(kind,exists):
   pg.goto(url+'?uask_review='+kind)
   assert (row.count()==1)==exists,kind
  listed('unknown',False)
  listed('weak',True)
  pg.goto(base+'/wp-admin/post.php?post='+post+'&action=edit')
  box=pg.locator('.uask-occ')
  box.wait_for(state='attached')
  print('editor',pg.title()[:28],err[:2])
  def click(op):
   return call(box.locator('[data-op="'+op+'"]'))
  pg.wait_for_function("window.wp?.data?.select('core/editor')?.getCurrentPostId() || document.querySelector('#title')")
  pg.keyboard.press("Escape")
  pg.wait_for_timeout(800)
  if not box.is_visible():
   toggle=pg.locator('.edit-post-meta-boxes-main__presenter button').first
   if toggle.is_visible():toggle.press('Enter')
   if not box.is_visible() and pg.locator('#uask_contribution_box .handlediv').is_visible():
    pg.locator('#uask_contribution_box .handlediv').click()
  box.wait_for(state='visible',timeout=4000)
  before=box.get_attribute('data-token')
  temp=click('preview')
  assert temp['preview'] and box.get_attribute('data-token')==before
  saved=click('check')
  assert saved['grade']==first['grade']
  assert box.locator('section').count()==60
  box.locator('[aria-label="Q01 decision"]').select_option('pass')
  box.locator('[aria-label="Q01 note"]').fill('Reviewed <b>case</b> with the owner.')
  saved=click('save')
  review=saved['rows']['Q01']['review']
  assert review['reviewer']==1 and '<b>' not in review['note']
  assert click('check')['rows']['Q01']['review']==review
  ajax=base+'/wp-admin/admin-ajax.php'
  fields={'action':'uask_contribution','post_id':post,'nonce':box.get_attribute('data-nonce')}
  import json
  def refused(payload,status,nonce=None):
   form={**fields,'payload':json.dumps(payload)}
   if nonce:form['nonce']=nonce
   res=ctx.request.post(ajax,form=form)
   assert res.status==status,(res.status,status)
  refused({'op':'check','token':before},409)
  refused({'op':'check'},403,'invalid')
  refused({'op':'save','token':box.get_attribute('data-token'),'changes':{'Q02':{'status':'pass','note':''}}},400)
  print('PASS editor preview, 60 cards, score stability, sanitized decisions, stale tab, nonce and reason checks')
  assert not json.loads(req('author'))['success']
  export=json.loads(req('export'))
  assert export['complete'] and export['reviews'][0]['review']['reviews']['Q01']==review
  print('PASS subscriber denial and private JSON export')
  if pg.locator('#title').count():print(req('rest'))
  print(req('stale'))
  listed('stale',True)
  row.hover()
  again=call(row.locator('.uask-occ-row'))
  assert again['reset'] and not again['rows']['Q01']['review']
  print(req('reset'))
  assert not err,err[:2]
  b.close()
