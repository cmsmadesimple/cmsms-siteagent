<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
if (!defined('CMS_VERSION')) exit;
/** Operations supplied by the site deployment. Never load a request-supplied file. */
final class SiteAgentDeployment
{
    const PERMISSIONS = [
        'design-import'=>'Manage Designs', 'gcb-set'=>'Modify Templates',
        'stylesheet-import'=>'Manage Stylesheets', 'template-import'=>'Modify Templates',
        'template-file-export'=>'Modify Templates', 'template-file-import'=>'Modify Templates',
        'event-send'=>'Modify Events', 'udt-import'=>'Modify User-defined Tags',
    ];

    public static function operations($name)
    {
        $manifest = __DIR__.'/deployment-operations.php';
        if (!is_file($manifest)) return [];
        $prefix = "<?php exit; ?>";
        $raw = file_get_contents($manifest);
        if (!is_string($raw) || strncmp($raw,$prefix,strlen($prefix))!==0) throw new DomainException('Invalid deployment manifest');
        $all = json_decode(substr($raw,strlen($prefix)),true);
        if (!is_array($all) || (isset($all[$name]) && !is_array($all[$name]))) throw new DomainException('Invalid deployment manifest');
        return $all[$name] ?? [];
    }

    public static function permitted($uid,$name)
    {
        if (!check_permission($uid,self::PERMISSIONS[$name])) return false;
        if (in_array($name,['design-import','udt-import'],true) &&
            !UserOperations::get_instance()->UserInGroup($uid,1)) return false;
        return $name!=='design-import' || (check_permission($uid,'Modify Templates') && check_permission($uid,'Manage Stylesheets'));
    }

    public static function schema($name)
    {
        if ($name==='template-file-export') {
            return ['type'=>'object','properties'=>(object)['name'=>['type'=>'string','description'=>'Name of an editable CMSMS template']],
                'required'=>['name'],'additionalProperties'=>false];
        }
        $ids = array_keys(self::operations($name));
        if (!$ids) return null;
        return ['type'=>'object','properties'=>(object)['operation'=>[
            'type'=>'string','enum'=>$ids,'description'=>'Site-approved operation to apply',
        ]],'required'=>['operation'],'additionalProperties'=>false];
    }

    public static function run($uid,$name,$cmd,$args)
    {
        if ($name==='template-file-export') {
            if (!self::permitted($uid,$name) || !is_array($args) || array_keys($args)!==['name'] ||
                !is_string($args['name']) || $args['name']==='') throw new DomainException('Invalid template or insufficient permission');
            $result=self::templateFile($uid,$name,$args['name'],[]);
            audit(0,'SiteAgent',$name.' by CMSMS user '.(int)$uid);
            return ['value'=>$result];
        }
        if (!self::permitted($uid,$name) ||
            !is_array($args) || array_keys($args)!==['operation'] || !is_string($args['operation'])) {
            throw new DomainException('Invalid operation or insufficient permission');
        }
        $op = self::operations($name)[$args['operation']] ?? null;
        if (!is_array($op)) throw new DomainException('Operation is unavailable');
        $target = $op['name'] ?? '';
        if ($name==='event-send') {
            if (!preg_match('/^([A-Za-z][A-Za-z0-9_]*)::([A-Za-z][A-Za-z0-9_]*)$/D',$target,$parts)) {
                throw new DomainException('Invalid configured event');
            }
            $db=cmsms()->GetDb();
            if (!$db->GetOne('SELECT event_id FROM '.CMS_DB_PREFIX.'events WHERE originator=? AND event_name=?',[$parts[1],$parts[2]])) {
                throw new DomainException('Event unavailable');
            }
            $params=$op['params'] ?? [];
            Events::SendEvent($parts[1],$parts[2],$params);
            $result='Event sent';
        } elseif ($name==='template-file-import') {
            $result=self::templateFile($uid,$name,$target,$op);
        } elseif ($name==='gcb-set' || $name==='template-import') {
            $result=self::template($uid,$name,$op);
        } elseif ($name==='stylesheet-import') {
            $id=cmsms()->GetDb()->GetOne('SELECT id FROM '.CMS_DB_PREFIX.'layout_stylesheets WHERE name=?',[$target]);
            if (!$id && empty($op['create'])) throw new DomainException('Stylesheet unavailable');
            $sheet=$id ? CmsLayoutStylesheet::load($id) : new CmsLayoutStylesheet();
            if (!$id) $sheet->set_name($target);
            $sheet->set_content(self::content($op));
            $sheet->save();
            $result='Stylesheet saved';
        } else {
            // Native XML/UDT readers take filenames. Give them only the approved bytes.
            $stream=tmpfile();
            if (!$stream) throw new RuntimeException('Private staging file unavailable');
            try {
                $content=self::content($op);
                if (fwrite($stream,$content)!==strlen($content) || !fflush($stream)) throw new RuntimeException('Could not stage import');
                $file=stream_get_meta_data($stream)['uri'];
                if ($name==='udt-import') {
                    $cmd->getOperand('name')->setValue($target);
                    $cmd->getOption('file')->setValue($file);
                    if (!empty($op['create'])) $cmd->getOption('create')->setValue();
                } else {
                    $cmd->getOperand('file')->setValue($file);
                }
                $result=self::output($cmd);
            } finally { fclose($stream); }
        }
        audit(0,'SiteAgent',$name.' '.$args['operation'].' by CMSMS user '.(int)$uid);
        return ['value'=>$result];
    }

    private static function output($cmd)
    {
        ob_start();
        try { $cmd->handle(); return trim(ob_get_contents()); }
        finally { ob_end_clean(); }
    }

    private static function content($op)
    {
        $value=$op['content'] ?? null;
        if (!is_string($value) || $value==='' || strlen($value)>8388608) throw new DomainException('Invalid deployment content');
        return $value;
    }

    private static function template($uid,$name,$op)
    {
        $target=$op['name'];
        $db=cmsms()->GetDb();
        $id=$db->GetOne('SELECT id FROM '.CMS_DB_PREFIX.'layout_templates WHERE name=?',[$target]);
        if ($id) {
            if (!CmsLayoutTemplate::user_can_edit($id,$uid)) throw new DomainException('Template unavailable');
            $tpl=CmsLayoutTemplate::load($id);
            if ($tpl->has_content_file()) throw new DomainException('Template uses a content file');
        } else {
            if (empty($op['create']) || !check_permission($uid,'Add Templates')) throw new DomainException('Template creation unavailable');
            $tpl=new CmsLayoutTemplate();
            $tpl->set_name($target);
            $tpl->set_owner($uid);
        }
        if (!$id || $name==='gcb-set') {
            $type=$db->GetOne('SELECT id FROM '.CMS_DB_PREFIX.'layout_tpl_type WHERE originator=? AND name=?',['__CORE__','generic']);
            if (!$type || ($id && (int)$tpl->get_type_id()!==(int)$type)) throw new DomainException('Generic template required');
            if (!$id) $tpl->set_type($type);
        }
        $tpl->set_content(self::content($op));
        $tpl->save();
        return 'Template saved';
    }

    private static function templateFile($uid,$name,$target,$op)
    {
        if (!CmsLayoutTemplate::user_can_edit($target,$uid)) throw new DomainException('Template unavailable');
        $tpl=CmsLayoutTemplate::load($target);
        $path=$tpl->get_content_filename();
        $dir=cmsms()->GetConfig()['assets_path'].'/templates';
        if (dirname($path)!==$dir || basename($path)!==munge_string_to_url($tpl->get_name()).'.'.$tpl->get_id().'.tpl' ||
            realpath(dirname($dir))!==dirname($dir) || is_link($dir) || is_link($path)) throw new DomainException('Invalid template file');
        if ($name==='template-file-export') {
            if (!is_dir($dir) && !mkdir($dir,0755) && !is_dir($dir)) throw new DomainException('Template directory unavailable');
            if (file_exists($path)) throw new DomainException('Template file already exists');
            $temp=tempnam($dir,'.siteagent-');
            if (!$temp) throw new RuntimeException('Cannot stage template');
            try {
                $content=$tpl->get_content();
                if (dirname($temp)!==$dir || file_put_contents($temp,$content)!==strlen($content) || !link($temp,$path)) {
                    throw new DomainException('Template file could not be exported');
                }
            } finally { unlink($temp); }
            return 'Template file exported';
        }
        if (!is_file($path) || filesize($path)>8388608) throw new DomainException('Template file unavailable');
        $content=file_get_contents($path,false,null,0,8388609);
        if (!is_string($content) || strlen($content)>8388608 || !hash_equals($op['sha256'] ?? '',hash('sha256',$content))) {
            throw new DomainException('Template file differs from approved content');
        }
        $tpl->set_content($content);
        $tpl->save();
        return 'Template imported; source file retained';
    }
}