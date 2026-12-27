"""Chrome tests on markup rendered by sprint1-wordpress.php and scripts from the built ZIP."""
import json
import sys
import zipfile
from pathlib import Path
from playwright.sync_api import sync_playwright

fixtures = Path(sys.argv[1])
package = Path(__file__).resolve().parents[1] / 'dist/universal-adsense-kit-v2.zip'
with zipfile.ZipFile(package) as archive:
    scripts = {page: archive.read('universal-adsense-kit/assets/' + file + '.js').decode()
               for page, file in [('writer', 'article-writer'), ('scanner', 'ai-scanner')]}
blocked = json.loads((fixtures / 'rejection.json').read_text('utf8'))
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel='chrome', headless=True)
    print('Chrome', browser.version)
    tab = browser.new_page()
    tab.set_default_timeout(5500)
    errors = []
    tab.on('pageerror', lambda e: errors.append(str(e)))
    tab.on('dialog', lambda dialog: dialog.accept() if 'Clear this tab' in dialog.message else dialog.dismiss())

    def page(route):
        name = route.request.url.split('/')[-1]
        if name not in scripts:
            route.abort()
            return
        html = (fixtures / (name + '.html')).read_text('utf8')
        route.fulfill(content_type='text/html', body='<!doctype html><meta charset="utf-8">' + html +
                      '<script>' + scripts[name] + '</script>')

    tab.route('**/*', page)
    tab.add_init_script("""window.UASKWriter = window.UASKScanner = {scope:'1-1', ajaxUrl:'/ajax'};
    window.sent = [];
    window.fetch = async (url, opts) => {
      const f=Object.fromEntries(opts.body.entries());
      delete f.api_key;
      sent.push(f);
      const ok = data => ({json:async()=>({success:true,data})});
      const err = message => ({json:async()=>({success:false,data:{message}})});
      if(f.action==='uask_humanize_chunk')return {json:async()=>window.rejection};
      if(f.action==='uask_save_written_post')return ok({edit_url:'/edit',status:'draft',post_id:14});
      if(f.step==='intro_outline')return ok({sections:['one','two'],html:'<p>Opening</p>',intent:'tutorial'});
      if(f.step==='section'){
        if(f.section_index==='2' && !window.continueSection)return err('API key required');
        return ok({html:'<p>Section '+f.section_index+'</p>',summary:'first'});
      }
      if(f.step==='pre_publish_check'){
        const n=Number(f.review_page);
        if(n===2 && !window.continueReview)return err('Provider offline');
        return ok({review_page:n,review_total:3,report:'Checked page '+n});
      }
      throw new Error('Unexpected step '+f.step);
    };""")
    tab.goto('https://lab.test/scanner')
    tab.evaluate('fixture=>window.rejection=fixture', blocked)
    for lang, sample in [('ur', 'پودوں کو ہر صبح پانی دیا گیا۔ '), ('ar', 'تم تسجيل درجات الحرارة في الغرفة. '),
                         ('hi', 'कमरे का तापमान सुबह मापा गया। '), ('en', 'The control unit was measured every morning. ')]:
        tab.select_option('#uask-hum-lang', lang)
        tab.fill('#uask-scan-input', sample * 36 + '[VERIFY: evidence]')
        results = []
        for tone in ['conversational', 'formal', 'practical', 'editorial']:
            tab.select_option('#uask-hum-tone', tone)
            tab.click('#uask-run-stylo-btn')
            body = tab.text_content('#uask-scan-findings')
            assert '1 unresolved' in body and 'Factual review pending' in body, (lang, body)
            assert ('contractions' in body) == (lang == 'en' and tone == 'conversational')
            results.append(tab.text_content('#uask-ai-pct'))
        assert len(set(results)) == 1, results
        print('PASS', lang, '4 voices, identical index, conversational tip correctly scoped')
    original = '<p>Cost 25 <a href="https://example.test/">Source</a></p>'
    tab.fill('#uask-scan-input', original)
    tab.click('#uask-humanize-btn')
    tab.wait_for_function("document.querySelector('#uask-hum-status').textContent.includes('25 → 75')")
    assert tab.input_value('#uask-scan-input') == original
    assert tab.evaluate('sent.length') == 1 and 'https://example.test/' in tab.text_content('#uask-hum-status')
    print('PASS rejected rewrite retained editor and showed both changes without retry')

    tab.goto('https://lab.test/writer')
    def aw(name):
        return '#uask-aw-' + name

    def wait_for(name, text):
        tab.wait_for_function('([sel,t])=>document.querySelector(sel).textContent.includes(t)', arg=[aw(name), text])

    facts = 'یہاں پر چھ گھنٹے دھوپ ہے\nسجلنا الحرارة في الغرفة\nकमरे में तापमान तीस डिग्री था'
    tab.fill(aw('owner-facts'), 'abc\ndef\nghi')
    wait_for('facts-count', '0 / 3')
    tab.fill(aw('owner-facts'), facts)
    wait_for('facts-count', '3 / 3')
    tab.fill(aw('title'), 'Draft title')
    tab.click('details > summary')
    tab.fill(aw('key'), 'storage-exclusion-probe')
    tab.click(aw('generate-btn'))
    tab.wait_for_selector(aw('resume-btn'))
    assert 'Section 1' in tab.input_value(aw('output'))
    assert 'storage-exclusion-probe' not in tab.evaluate('JSON.stringify(sessionStorage)')
    tab.reload()
    assert tab.input_value(aw('owner-facts')) == facts and not tab.input_value(aw('key'))
    assert 'Section 1' in tab.input_value(aw('output'))
    tab.evaluate('window.continueSection=true')
    tab.click(aw('resume-btn'))
    wait_for('check-report', 'Partial review · 1/3')
    tab.wait_for_selector(aw('resume-btn'))
    assert tab.evaluate('sent.map(r=>r.step)') == ['section','pre_publish_check','pre_publish_check']
    assert tab.evaluate('sent[0].section_index') == '2'
    tab.reload()
    tab.evaluate('window.continueReview=true')
    tab.click(aw('resume-btn'))
    wait_for('check-report', 'Complete review · 3/3')
    assert tab.evaluate('sent.map(r=>r.review_page)') == ['2','3']
    assert all('Checked page '+str(n) in tab.text_content(aw('check-report')) for n in range(1,4))
    print('PASS facts + section recovery + secret exclusion + partial review 1/3 resumed at 2/3')
    tab.click(aw('draft-btn'))
    wait_for('recovery', 'Editing draft #14')
    token = tab.evaluate('sent.at(-1).draft_token')
    tab.reload()
    tab.fill(aw('output'), 'Revised [VERIFY: test]')
    assert tab.is_disabled(aw('publish-btn'))
    tab.click(aw('draft-btn'))
    wait_for('recovery', 'Editing draft #14')
    assert tab.evaluate('sent[0].draft_token') == token and tab.evaluate('sent[0].post_id') == '14'
    with tab.expect_navigation():
        tab.click(aw('new'))
    assert not tab.input_value(aw('output')) and not tab.input_value(aw('owner-facts'))
    tab.fill(aw('output'), 'Manual text')
    tab.fill(aw('title'), 'Next article')
    assert tab.is_visible(aw('check-btn'))
    tab.click(aw('draft-btn'))
    wait_for('recovery', 'Editing draft #14')
    assert tab.evaluate('sent[0].draft_token') != token and tab.evaluate('sent[0].post_id') == '0'
    assert not errors, errors
    print('PASS saved ID + token restored, placeholder lock, new session, manual review visible, 0 page errors')
    browser.close()
