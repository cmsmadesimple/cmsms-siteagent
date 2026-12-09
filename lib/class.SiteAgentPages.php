<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
if (!defined('CMS_VERSION')) exit;
$root=cmsms()->GetConfig()['root_path'];
foreach ([$root.'/modules/cmscli/cmscli.phar',$root.'/cmscli.phar'] as $package) {
    if (is_file($package)) {
        require_once 'phar://'.$package.'/vendor/autoload.php';
        break;
    }
}
if (!class_exists(\CMSMS\CLI\PageOperations::class)) require_once __DIR__.'/CmscliPageOperations.php';

use CMSMS\CLI\PageOperations;

final class SiteAgentPages
{
    private $uid;
    private $db;
    private $global;

    public function __construct($uid)
    {
        $this->uid = $uid;
        $this->db = cmsms()->GetDb();
        $this->global = check_permission($uid,'Manage All Content') || check_permission($uid,'Modify Any Page');
    }

    public function canEdit($id = null)
    {
        if ($this->global) return true;
        $pages = author_pages($this->uid) ?: [];
        return $id === null ? (bool)$pages : in_array($id,$pages);
    }

    public function catalog()
    {
        $id = ['type'=>'integer','minimum'=>1];
        $title = ['type'=>'string','minLength'=>1,'maxLength'=>120];
        $body = ['type'=>'string','maxLength'=>12000,'description'=>'Plain text for the default content block'];
        $tools = [];
        $add = function ($name,$description,$properties,$required) use (&$tools) {
            $tools[] = ['name'=>$name,'description'=>$description,'inputSchema'=>['type'=>'object',
                'properties'=>(object)$properties,'required'=>$required,'additionalProperties'=>false]];
        };
        if ($this->canEdit() || check_permission($this->uid,'Add Pages')) {
            $add('pages_list','List accessible pages in hierarchy order',['parent_id'=>$id],[]);
        }
        if ($this->canEdit()) {
            $add('pages_read','Read an editable standard page and its revision',['id'=>$id],['id']);
            $add('pages_edit','Update title or body using the revision from pages_read',
                ['id'=>$id,'revision'=>['type'=>'string'],'title'=>$title,'body_text'=>$body],['id','revision']);
        }
        if ($this->canEdit() && check_permission($this->uid,'Remove Pages')) {
            $add('pages_delete','Permanently delete an editable standard page that has no child pages, using the revision from pages_read. The default page cannot be deleted.',
                ['id'=>$id,'revision'=>['type'=>'string']],['id','revision']);
        }
        if (check_permission($this->uid,'Add Pages')) {
            $add('pages_create','Create an inactive standard page hidden from menus. Omit parent_id for root if permitted.',
                ['title'=>$title,'alias'=>['type'=>'string','maxLength'=>100],'body_text'=>$body,'parent_id'=>$id],['title','alias']);
        }
        return $tools;
    }

    private function snapshot($page)
    {
        $data = ['id'=>(int)$page->Id(),'title'=>$page->Name(),'body_html'=>(string)$page->GetPropertyValue('content_en'),
            'alias'=>$page->Alias(),'parent_id'=>(int)$page->ParentId(),'owner_id'=>(int)$page->Owner(),'active'=>(bool)$page->Active()];
        $data['revision'] = hash('sha256',serialize($data));
        return $data;
    }

    public function call($name,$args,$schema)
    {
        $properties = (array)$schema['properties'];
        if (!is_array($args) || array_diff(array_keys($args),array_keys($properties)) ||
            array_diff($schema['required'],array_keys($args))) throw new DomainException('Invalid arguments');
        foreach ($args as $key=>$v) {
            $spec=$properties[$key];
            if ($spec['type']==='integer') {
                if (!is_int($v) || $v<1) throw new DomainException('Invalid page ID');
            } elseif (!is_string($v) || mb_strlen($v)>($spec['maxLength'] ?? 128)) throw new DomainException('Invalid '.$key);
        }
        if (isset($args['title']) && (trim($args['title'])==='' || preg_match('/[<>{}\x00-\x1f]/u',$args['title']))) throw new DomainException('Invalid title');
        if (isset($args['alias']) && !preg_match('/^[a-z][a-z0-9_-]{0,99}$/D',$args['alias'])) throw new DomainException('Invalid alias');
        $parent=$args['parent_id'] ?? -1;
        if ($parent>0 && !$this->canEdit($parent)) throw new DomainException('Parent unavailable');
        if ($name==='pages_list') {
            $where=[]; $params=[];
            if (!$this->global) {
                $params=array_values(author_pages($this->uid) ?: []);
                if (!$params) return ['value'=>[]];
                $where[]='c.content_id IN ('.implode(',',array_fill(0,count($params),'?')).')';
            }
            if ($parent>0) { $where[]='c.parent_id=?'; $params[]=$parent; }
            return ['value'=>PageOperations::rows($this->db,$where,$params)];
        }
        $ops=ContentOperations::get_instance();
        $table=CMS_DB_PREFIX.'content';
        $body=isset($args['body_text']) ? strtr(htmlspecialchars($args['body_text'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'),['{'=>'&#123;','}'=>'&#125;']) : null;
        $this->db->BeginTrans();
        try {
            if ($name==='pages_create') {
                if ($parent===-1 && !$this->global) throw new DomainException('Choose an accessible parent');
                $defaults=CmsContentManagerUtils::get_pagedefaults();
                if ($parent>0) {
                    $parentPage=$ops->LoadContentFromId($parent);
                    if (!$parentPage || !$parentPage->WantsChildren()) throw new DomainException('Parent cannot accept children');
                }
                $alias=$args['alias'];
                if ($this->db->GetOne('SELECT content_id FROM '.$table.' WHERE content_alias=? LIMIT 1 FOR UPDATE',[$alias])) throw new DomainException('Alias already exists');
                $page=PageOperations::create('content',$args['title'],$parent,$defaults['template_id'],$this->uid,false,false,
                    $args['title'],$alias,$body);
            } else {
                $id=$args['id'];
                if (!$this->canEdit($id)) throw new DomainException('Page unavailable');
                $this->db->GetOne('SELECT content_id FROM '.$table.' WHERE content_id=? LIMIT 1 FOR UPDATE',[$id]);
                $page=$ops->LoadContentFromId($id,true);
                if (!$page || $page->Type()!=='content') throw new DomainException('Standard page required');
                if ($name==='pages_delete') {
                    if (!check_permission($this->uid,'Remove Pages')) throw new DomainException('Page deletion is not permitted');
                    if ($page->DefaultContent()) throw new DomainException('The default page cannot be deleted');
                    if ((int)$this->db->GetOne('SELECT COUNT(*) FROM '.$table.' WHERE parent_id=?',[$id]) > 0) throw new DomainException('Delete the child pages first');
                    if ($args['revision']!==$this->snapshot($page)['revision']) throw new DomainException('Page changed. Read it again.');
                    $deleted=['id'=>$id,'title'=>$page->Name(),'deleted'=>true];
                    $page->Delete();
                }
                if ($name==='pages_edit') {
                    if ($args['revision']!==$this->snapshot($page)['revision']) throw new DomainException('Page changed. Read it again.');
                    if (!isset($args['title']) && $body===null) throw new DomainException('Supply a title or body_text');
                    PageOperations::applyText($page,$args['title'] ?? null,$body);
                    $page->SetLastModifiedBy($this->uid);
                    $page->Save();
                }
            }
            if ($name!=='pages_read') audit($page->Id(),'SiteAgent',$name.' by CMSMS user '.(int)$this->uid);
            $result=isset($deleted) ? $deleted : $this->snapshot($page);
            if (!$this->db->CommitTrans()) throw new RuntimeException('Page commit failed');
            if (isset($deleted)) {
                $ops->SetAllHierarchyPositions();
                $ops->SetContentModified();
            }
            return ['value'=>$result];
        } catch (Throwable $e) {
            $this->db->RollbackTrans();
            throw $e;
        }
    }
}
