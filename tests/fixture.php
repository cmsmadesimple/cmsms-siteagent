<?php
if (PHP_SAPI !== 'cli' || realpath(__DIR__.'/../../..') !== '/home/pixelsolutions/sites/cmsmadesimple.local') exit(1);
chdir(__DIR__.'/../../..');
$_SERVER['HTTP_HOST']='cmsmadesimple.local';
$_SERVER['REQUEST_URI']='/';
require 'lib/include.php';
if (cmsms()->GetConfig()['root_url'] !== 'https://cmsmadesimple.local') exit(1);
ModuleOperations::get_instance()->get_module_instance('SiteAgent','',true);
$name=$argv[2] ?? '';
if (!preg_match('/^sa_test_[a-f0-9]{12}$/D',$name)) exit(1);
$db=cmsms()->GetDb();
$p=CMS_DB_PREFIX;
if (!preg_match('/^[A-Za-z0-9_]*$/D',$p)) exit(1);
$user=UserOperations::get_instance()->LoadUserByUsername($name);
$ops=ContentOperations::get_instance();
if ($argv[1]==='selection-backup' && $user) {
    echo json_encode(cms_utils::get_module('SiteAgent')->GetPreference('mcp_command_selection',''));
} elseif ($argv[1]==='selection-restore' && $user) {
    $module=cms_utils::get_module('SiteAgent');
    $value=json_decode(stream_get_contents(STDIN),true);
    if (!is_string($value)) exit(2);
    if ($value==='') $module->RemovePreference('mcp_command_selection');
    else $module->SetPreference('mcp_command_selection',$value);
} elseif ($argv[1]==='create') {
    if ($user) exit(1);
    $password=bin2hex(random_bytes(24));
    $user=new User();
    $user->username=$name;
    $user->SetPassword($password);
    $user->active=true;
    if (!$user->Save()) exit(1);
    $group=new Group();
    $group->name=$name;
    $group->active=true;
    $group->Save();
    foreach (['Modify News','Modify Site Preferences','Use SiteAgent','Manage SiteAgent Commands'] as $perm) { $group->GrantPermission($perm); }
    UserOperations::get_instance()->AddMemberGroup($user->id,$group->id);
    $page=$ops->CreateNewContent('content');
    $page->SetAlias($name,false);
    $page->SetName($name);
    $page->SetMenuText($name);
    $page->SetOwner($user->id);
    $page->SetActive(false);
    $page->SetShowInMenu(false);
    $page->SetParentId(-1);
    $page->SetTemplateId($db->GetOne('SELECT template_id FROM '.$p.'content WHERE default_content=?',[1]));
    $page->Save();
    // Sample data for a discovered sibling provider (module_news rows are fixture data, removed in cleanup).
    $id=$db->GenID($p.'module_news_seq');
    $cat=$db->GetOne('SELECT MIN(news_category_id) FROM '.$p.'module_news_categories WHERE news_category_id>?',[0]);
    if (!$db->Execute('INSERT INTO '.$p.'module_news (news_id,news_category_id,news_title,news_data,status,news_date,create_date,modified_date,author_id,searchable) VALUES (?,?,?,?,\'draft\',NOW(),NOW(),NOW(),?,0)',[$id,$cat,$name,$name,$user->id])) exit(1);
    echo json_encode(['password'=>$password,'page'=>(int)$page->Id(),'news'=>(int)$id]);
} elseif ($argv[1]==='media-version' && $user) {
    $old=$db->GetOne('SELECT version FROM '.$p.'modules WHERE module_name=?',['SiteAgent']);
    $db->Execute('UPDATE '.$p.'modules SET version=? WHERE module_name=?',[cms_utils::get_module('SiteAgent')->GetVersion(),'SiteAgent']);
    \CMSMS\internal\global_cache::clear('modules');
    echo $old;
} elseif ($argv[1]==='restore-version' && $user) {
    $db->Execute('UPDATE '.$p.'modules SET version=? WHERE module_name=?',[stream_get_contents(STDIN),'SiteAgent']);
    \CMSMS\internal\global_cache::clear('modules');
} elseif ($argv[1]==='media-setup' && $user) {
    $tid=$db->GetOne('SELECT template_id FROM '.$p.'content WHERE default_content=1');
    $tpl=new CmsLayoutTemplate();
    $tpl->set_name($name);
    $tpl->set_type(CmsLayoutTemplate::load($tid)->get_type_id());
    $tpl->set_owner($user->id);
    $tpl->set_content('{content}{content block="sidebar"}{content block="footer"}');
    $tpl->save();
    $id=$db->GetOne('SELECT content_id FROM '.$p.'content WHERE content_alias=?',[$name]);
    $page=$ops->LoadContentFromId($id);
    $page->SetTemplateId($tpl->get_id());
    $page->SetPropertyValue('content_en',"<p>Old copy</p><form data-id='upload'>{cms_module module='Pixelion' action='upload'}</form>");
    $page->SetPropertyValue('sidebar','<b>Sidebar</b>');
    $page->SetPropertyValue('footer','<em>Footer</em>');
    $page->Save();
    $token=bin2hex(random_bytes(32));
    cms_userprefs::set_for_user($user->id,'siteagent_grant',(time()+300).':'.hash('sha256',$user->id.'.'.$token).':v2');
    cms_utils::get_module('SiteAgent')->SetPreference(SiteAgentSelection::PREF,json_encode(['tool/pages_read','tool/pages_edit','tool/pages_create','tool/media_upload_image']));
    echo $user->id.'.'.$token;
} elseif ($argv[1]==='media-grant' && $user) {
    $group=Group::load($db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name]));
    $group->GrantPermission('Manage All Content');
    $group->GrantPermission('Use FileManager Advanced');
    $group->GrantPermission('Add Pages');
} elseif ($argv[1]==='grant-create' && $user) {
    $gid=$db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name]);
    Group::load($gid)->GrantPermission('Add Pages');
} elseif ($argv[1]==='grant-subjects' && $user) {
    $gid=$db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name]);
    foreach (['Modify Modules','Manage Jobs','Manage Users','Manage Backups'] as $perm) Group::load($gid)->GrantPermission($perm);
} elseif ($argv[1]==='hide-provider' && $user) {
    if ($db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name.'_access'])) exit;
    $remaining=new Group();
    $remaining->name=$name.'_access';
    $remaining->active=true;
    $remaining->Save();
    $remaining->GrantPermission('Use SiteAgent');
    $gid=$db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name]);
    $db->Execute('UPDATE '.$p.'user_groups SET group_id=? WHERE group_id=? AND user_id=?',[$remaining->id,$gid,$user->id]);
} elseif ($argv[1]==='remove-access' && $user) {
    $db->Execute('DELETE FROM '.$p.'user_groups WHERE user_id=?',[$user->id]);
} elseif ($argv[1]==='cleanup' && $user) {
    $child=$db->GetOne('SELECT content_id FROM '.$p.'content WHERE owner_id=? AND content_alias=?',[$user->id,$name.'_child']);
    if ($child) $ops->LoadContentFromId($child)->Delete();
    $id=$db->GetOne('SELECT content_id FROM '.$p.'content WHERE owner_id=? AND content_alias=?',[$user->id,$name]);
    if ($id) $ops->LoadContentFromId($id)->Delete();
    try { $testTemplate=CmsLayoutTemplate::load($name); } catch (CmsException $e) { $testTemplate=null; }
    if ($testTemplate && $testTemplate->get_owner_id()==$user->id) $testTemplate->delete();
    $db->Execute('DELETE FROM '.$p.'module_news WHERE author_id=? AND news_data=? AND status=\'draft\'',[$user->id,$name]);
    $gid=$db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name]);
    if ($gid) Group::load($gid)->Delete();
    $remaining=$db->GetOne('SELECT group_id FROM '.$p.'groups WHERE group_name=?',[$name.'_access']);
    if ($remaining) Group::load($remaining)->Delete();
    $db->Execute('DELETE FROM '.$p.'userprefs WHERE user_id=?',[$user->id]);
    $db->Execute('DELETE FROM '.$p.'users WHERE user_id=? AND username=?',[$user->id,$name]);
}
