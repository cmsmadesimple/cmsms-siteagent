<?php
if (PHP_SAPI !== 'cli') exit;

// Run the actual adapter against a private deployment catalog and in-memory CMS objects.
$dir=sys_get_temp_dir().'/siteagent-fixture-'.bin2hex(random_bytes(12));
mkdir($dir,0700);
const CMS_DB_PREFIX='test_';
function check_permission($uid,$perm) { return $uid===7; }
function audit(...$args) {}
function munge_string_to_url($name) { return strtolower($name); }
function cmsms() { return new FixtureCms(); }
class UserOperations {
    static function get_instance() { return new self(); }
    function UserInGroup($uid,$gid) { return $uid===7 && $gid===1; }
}
class FixtureCms {
    function GetConfig() { return ['assets_path'=>$GLOBALS['dir']]; }
    function GetDb() { return $this; }
    function GetOne($sql,$args) {
        if (strpos($sql,'layout_tpl_type')!==false || strpos($sql,'events')!==false) return 1;
        return false;
    }
}
class CmsLayoutTemplate {
    public static $saved;
    public $name,$content,$owner;
    static function user_can_edit($name,$uid) {return $uid===7 && $name==='sample';}
    static function load($name) {return self::$saved;}
    function set_name($value) {$this->name=$value;}
    function set_owner($value) {$this->owner=$value;}
    function set_type($value) {}
    function set_content($value) {$this->content=$value;}
    function get_content() {return $this->content;}
    function get_name() {return $this->name;}
    function get_id() {return 1;}
    function get_content_filename() {return $GLOBALS['dir'].'/templates/sample.1.tpl';}
    function save() {self::$saved=$this;}
}
class CmsLayoutStylesheet extends CmsLayoutTemplate {
    public static $sheet;
    function save() {self::$sheet=$this;}
}
class Events {
    public static $args;
    static function SendEvent(...$args) {self::$args=$args;}
}
class Slot {
    public $value;
    function setValue($v=true) {$this->value=$v;}
}
class ImportCommand {
    public $slots=[],$content;
    function getOperand($key) {return $this->slots[$key] ?? ($this->slots[$key]=new Slot());}
    function getOption($key) {return $this->getOperand($key);}
    function handle() {$this->content=file_get_contents($this->slots['file']->value); echo "Imported";}
}
function verify($condition) {if (!$condition) throw new Exception('Failed fixture assertion');}
function denied($fn) {try {$fn();} catch (DomainException $e) {return;} throw new Exception('Expected denial');}
try {
    copy(__DIR__.'/../lib/class.SiteAgentDeployment.php',$dir.'/SiteAgentDeployment.php');
    require $dir.'/SiteAgentDeployment.php';
    $text='Fixture text';
    $ops=[];
    foreach (SiteAgentDeployment::PERMISSIONS as $name=>$perm) {
        $ops[$name]['release']=['name'=>'sample','content'=>$text,'create'=>true];
    }
    $ops['event-send']['release']=['name'=>'Sample::Refresh','params'=>['id'=>1]];
    $ops['template-file-import']['release']['sha256']=hash('sha256',$text);
    file_put_contents($dir.'/deployment-operations.php',"<?php exit; ?>\n".json_encode($ops));
    foreach (array_keys(SiteAgentDeployment::PERMISSIONS) as $name) {
        verify((bool)SiteAgentDeployment::schema($name));
        $args=$name==='template-file-export' ? ['name'=>'sample'] : ['operation'=>'release'];
        $cmd=new ImportCommand();
        denied(fn()=>SiteAgentDeployment::run(9,$name,$cmd,$args));
        denied(fn()=>SiteAgentDeployment::run(7,$name,$cmd,$args+['file'=>'anything']));
        $result=SiteAgentDeployment::run(7,$name,$cmd,$args);
        verify(!empty($result['value']));
        if ($name==='udt-import' || $name==='design-import') {
            verify($cmd->content===$text && !file_exists($cmd->slots['file']->value));
        }
    }
    verify(Events::$args===['Sample','Refresh',['id'=>1]]);
    verify(CmsLayoutTemplate::$saved->owner===7 && CmsLayoutStylesheet::$sheet->content===$text);
    file_put_contents($dir.'/templates/sample.1.tpl','Changed');
    denied(fn()=>SiteAgentDeployment::run(7,'template-file-import',null,['operation'=>'release']));
    denied(fn()=>SiteAgentDeployment::run(7,'template-file-export',null,['name'=>'another']));
    denied(fn()=>SiteAgentDeployment::run(7,'udt-import',null,['operation'=>'unknown']));
    echo "Eight adapter paths, permission and input denials, file integrity and staging cleanup passed.\n";
} finally {
    foreach (['templates/sample.1.tpl','deployment-operations.php','SiteAgentDeployment.php'] as $name) {
        if (is_file($dir.'/'.$name)) unlink($dir.'/'.$name);
    }
    if (is_dir($dir.'/templates')) rmdir($dir.'/templates');
    rmdir($dir);
}