"""Run against the local CMSMS fixture using system Python with requests."""
import base64
import json
from pathlib import Path
import secrets
import subprocess
import requests

fixture = Path(__file__).with_name('fixture.php')
name = 'sa_test_' + secrets.token_hex(6)
image = fixture.resolve().parents[3] / 'uploads/images' / (name + '.png')

def manage(action, data=None):
    return subprocess.check_output(['php8.3', fixture, action, name], input=data, text=True)

def call(tool, args, denied=False):
    response = requests.post('https://cmsmadesimple.local/siteagent/mcp', timeout=20,
        headers={'Authorization': 'Bearer ' + token},
        json={'id': 1, 'jsonrpc': '2.0', 'method': 'tools/call',
              'params': {'name': tool, 'arguments': args}})
    response.raise_for_status()
    result = response.json()['result']
    assert bool(result.get('isError')) == denied, (tool, result)
    if not denied:
        return json.loads(result['content'][0]['text'])['value']

records = json.loads(manage('create'))
saved = manage('selection-backup')
version = manage('media-version')
try:
    token = manage('media-setup')
    page = {'id': records['page']}
    before = call('pages_read', page)
    edit = dict(page, revision=before['revision'], body_html=before['body_html'].replace('Old copy','New copy'))
    png = subprocess.check_output(['php8.3','-r','ob_start(); imagepng(imagecreatetruecolor(2,2)); echo base64_encode(ob_get_clean());'],text=True)
    upload = {'filename': image.name, 'data_base64': png}
    call('pages_edit', edit, True)
    call('media_upload_image', upload, True)
    manage('media-grant')
    child = call('pages_create', {'title':'HTML fixture','alias':name+'_child','parent_id':page['id'],
        'template_id':before['template_id'],'body_html':'<article data-test="create">Body</article>',
        'content_blocks_html':{'sidebar':'<strong>Aside</strong>'}})
    assert child['body_html']=='<article data-test="create">Body</article>' and child['content_blocks']['sidebar']=='<strong>Aside</strong>'
    call('pages_edit', edit)
    after = call('pages_read', page)
    assert after['body_html'] == edit['body_html']
    assert after['content_blocks'] == before['content_blocks'] == {'sidebar':'<b>Sidebar</b>', 'footer':'<em>Footer</em>'}
    call('pages_edit', edit, True)
    current = dict(page, revision=after['revision'])
    call('pages_edit', dict(current, body_html='{some_new_plugin}'), True)
    changed = call('pages_edit', dict(current, content_blocks_html={'sidebar':'<i>New</i>'}, body_text='<plain>'))
    assert changed['body_html']=='&lt;plain&gt;' and changed['content_blocks']=={'sidebar':'<i>New</i>', 'footer':'<em>Footer</em>'}
    call('media_upload_image', dict(upload, data_base64=base64.b64encode(b'wrong format').decode()), True)
    call('media_upload_image', dict(upload, filename='../'+image.name), True)
    url = call('media_upload_image', upload)['url']
    assert url.endswith('/images/'+image.name) and image.read_bytes().startswith(bytes.fromhex('89504e470d0a1a0a'))
    call('media_upload_image', upload, True)
    print('Local MCP page HTML, widget, named blocks, plain text, permissions, revision and image upload checks passed.')
finally:
    image.unlink(missing_ok=True)
    manage('selection-restore',saved)
    manage('restore-version',version)
    manage('cleanup')
