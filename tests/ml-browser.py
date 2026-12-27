"""Playwright cases for the offline, disposable ml-wordpress.php fixture."""
from playwright.sync_api import sync_playwright

def screens(site,base,page,admin):
 root,env=site
 assert env.get('P0_NAME')=='uaskml' and env.get('UASK_DISPOSABLE_TEST')=='YES' and (root/'.uask-disposable').is_file()
 assert base=='http://127.0.0.1:'+str(int(base.rsplit(':',1)[1]))
 err=[]
 with sync_playwright() as pw:
  b=pw.chromium.launch(channel='chrome',headless=True)
  ctx=b.new_context(viewport={'width':390,'height':844},service_workers='block',locale='en-US',reduced_motion='reduce')
  ctx.route('**/*',lambda rt:rt.continue_() if rt.request.url.startswith((base+'/','data:','blob:')) else rt.abort())
  pg=ctx.new_page();pg.set_default_timeout(15000)
  pg.on('pageerror',lambda e:err.append(str(e)[:125]))
  resp=pg.goto(base+'/?page_id='+page)
  print('page',resp.status,pg.title()[:42],pg.locator('html').get_attribute('dir'),pg.evaluate('document.documentElement.scrollWidth'))
  assert resp.status==200 and pg.locator('html').get_attribute('dir')=='rtl'
  assert pg.locator('html').get_attribute('lang')=='ur'
  assert pg.locator('meta[property="og:locale"]').first.get_attribute('content')=='ur'
  assert pg.locator('code').first.evaluate('e=>getComputedStyle(e).direction')=='ltr'
  assert pg.locator('bdi').first.get_attribute('dir')=='ltr'
  assert pg.evaluate('document.documentElement.scrollWidth')<=390
  trigger=pg.locator('[data-ap-drawer-open]:visible').first
  trigger.focus()
  pg.keyboard.press('Enter')
  pg.locator('#ap-offcanvas-drawer.is-open').wait_for()
  assert pg.evaluate('document.activeElement.hasAttribute("data-ap-drawer-close")')
  pg.keyboard.press('Shift+Tab')
  assert pg.evaluate('!!document.activeElement.closest("#ap-offcanvas-drawer")')
  pg.keyboard.press('Tab')
  assert pg.evaluate('document.activeElement.hasAttribute("data-ap-drawer-close")')
  pg.keyboard.press('Escape')
  pg.wait_for_function('document.activeElement.hasAttribute("data-ap-drawer-open")')
  assert trigger.get_attribute('aria-expanded')=='false'
  pg.goto(base+'/?s=unknownfixture9234')
  assert 'Search Results' not in pg.title() and pg.locator('html').get_attribute('dir')=='rtl'
  response=pg.goto(base+'/?p=992311')
  assert response.status==404 and 'Page Not Found' not in pg.title()
  print('PASS 390px RTL, long heading, nested URL direction, metadata, keyboard drawer, search and 404',admin,flush=True)
  if admin:
   pg.close()
   pg=ctx.new_page()
   pg.on('pageerror',lambda e:err.append(str(e)[:125]))
   pg.set_viewport_size({'width':1440,'height':960})
   pg.goto(base+'/wp-login.php')
   pg.locator('#user_login').fill('labadmin')
   pg.locator('#user_pass').fill(env['P0_LOGIN'])
   assert pg.locator('#user_login').input_value()=='labadmin'
   pg.locator('#user_pass').press('Enter')
   pg.wait_for_url('**/wp-admin/**',timeout=25000)
   pg.goto(base+'/wp-admin/admin.php?page=universal-adsense-kit')
   print('admin',pg.title(),err)
   result=pg.evaluate("""() => {
    const lang=document.getElementById('uask_site_language'), niche=document.getElementById('uask_niche'), topic=document.getElementById('uask_custom_niche'), manual=document.getElementById('uask_custom_cats'), desc=document.getElementById('uask_cat_descriptions_json');
    const select=(el,v)=>{el.value=v;el.dispatchEvent(new Event('change',{bubbles:true}));};
    const boxes=()=>[...document.querySelectorAll('#uask-cat-pool input')];
    let cases=0;
    for (const l of [...lang.options].map(o=>o.value)) {
     select(lang,l);
     for (const n of Object.keys(UASKAdmin.blueprints)) {
      topic.value='Solar';select(niche,n);
      const expected=l==='en'?Object.keys(UASKAdmin.blueprints[n].categories):UASKAdmin.localizedCats[l][n==='custom'?'_default':n];
      if (JSON.stringify(boxes().map(c=>c.value))!==JSON.stringify(expected.map(x=>n==='custom'?'Solar — '+x:x))) throw Error(l+'/'+n);
      cases++;
     }
    }
    select(lang,'ur');select(niche,'gardening');
    boxes().forEach((c,i)=>c.checked=i<4);
    manual.value='گلاب';desc.value='{"test":"preserve"}';
    select(lang,'de');
    if(boxes()[0].value!=='Balkongarten')throw Error('preview');
    select(lang,'ur');
    if(boxes().filter(c=>c.checked).length!==4 || manual.value!=='گلاب'||JSON.parse(desc.value).test!=='preserve')throw Error('restore');
    return [cases,document.documentElement.lang,boxes()[0].value];
   }""")
   assert result[0]==140 and result[1].startswith('en')
   print('PASS browser 140 catalogs, saved checks and descriptions, manual labels, English wizard',result)
  assert not err,err
  b.close()
