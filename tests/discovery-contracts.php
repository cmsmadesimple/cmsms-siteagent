<?php
if (PHP_SAPI !== 'cli') exit;
// Isolated discovery tests. No CMS bootstrap, cmscli, network connection or site database.
// Module and command names below are sample data. The module code never refers to any of them.
ini_set('error_log','/dev/null');
const CMS_VERSION='test';
const CMS_DB_PREFIX='t_';
const CMS_ROOT_PATH='/nonexistent-siteagent-test-root';

$GLOBALS['active']=['AlphaMod','BetaMod','ThrowMod'];
$GLOBALS['capable']=['BetaMod','InactiveMod','GhostMod','AlphaMod','ThrowMod','SiteAgent','Bad/Name'];
$GLOBALS['modules']=[];
$GLOBALS['pref']='';
$GLOBALS['ran']=[];
function check_permission($uid,$perm){ return false; } // discovered commands must not depend on it
function audit(...$a){}
class cms_utils { static function get_module($name){ return $GLOBALS['modules'][$name] ?? null; } }
class FakeDb { function GetCol($sql){ return $GLOBALS['active']; } }
class FakeCms { function GetDb(){ return new FakeDb(); } function GetConfig(){ return ['root_path'=>CMS_ROOT_PATH]; } }
function cmsms(){ return new FakeCms(); }
class CmsApp { static function get_instance(){ return new FakeCms(); } }
class ModuleOperations { static function get_modules_with_capability($c,$a=''){ return $GLOBALS['capable']; } }
class UserOperations { static function get_instance(){return new self;} function UserInGroup($u,$g){return false;} }
class SaModule { function GetPreference($k,$d=''){ return $GLOBALS['pref']; } }

spl_autoload_register(function ($class) {
    $file = __DIR__.'/../lib/class.'.$class.'.php';
    if (preg_match('/^[A-Za-z0-9_]+$/D',$class) && is_file($file)) require_once $file;
});
if (SiteAgentCliRuntime::ensure()!=='ported') throw new Exception('Expected the ported runtime');
use CMSMS\CLI\App;
use CMSMS\CLI\GetOptExt\Command;
use CMSMS\CLI\GetOptExt\Option;
use CMSMS\CLI\GetOptExt\GetOpt;
use GetOpt\Operand;

/** Written like a real module's command class. */
class ItemCommand extends Command {
    function __construct(App $app,$name){
        parent::__construct($app,$name);
        $this->addOperand(new Operand('id',Operand::REQUIRED));
        $this->addOperand(new Operand('rest',Operand::MULTIPLE));
        $this->addOption(Option::Create('s','status',GetOpt::REQUIRED_ARGUMENT)->setDescription('Status'));
        $this->addOption(Option::Create(null,'tags',GetOpt::MULTIPLE_ARGUMENT));
        $this->addOption(Option::Create('q',null,GetOpt::NO_ARGUMENT));
        $this->addOption(Option::Create('x',null,GetOpt::REQUIRED_ARGUMENT));
    }
    function getShortDescription(){ return 'Sample command '.$this->getName(); }
    function handle(){
        $GLOBALS['ran'][]=['id'=>$this->getOperand('id')->getValue(),'rest'=>$this->getOperand('rest')->getValue(),
            'status'=>$this->getOption('status')->getValue(),'tags'=>$this->getOption('tags')->getValue(),
            'q'=>(bool)$this->getOption('q')->getValue(),'x'=>$this->getOption('x')->getValue()];
        echo 'ok';
    }
}
class FailCommand extends Command {
    function __construct(App $app){ parent::__construct($app,'will-fail'); }
    function handle(){ throw new RuntimeException('secret detail'); }
}
class FakeModule {
    private $names;
    function __construct(array $names){ $this->names=$names; }
    function VisibleToAdminUser(){ return false; }
    function get_cli_commands($app){
        $out=[new stdClass()];
        foreach ($this->names as $n) $out[]=new ItemCommand($app,$n);
        return $out;
    }
}
class ThrowModule { function get_cli_commands($app){ throw new LogicException('broken'); } }

function fails(callable $f,$what){
    try { $f(); } catch (DomainException $e) { return; }
    throw new Exception('Expected denial: '.$what);
}
function ok($cond,$what){ if (!$cond) throw new Exception('Failed: '.$what); }
function setup(){
    $GLOBALS['modules']=['SiteAgent'=>new SaModule(),
        'AlphaMod'=>new FakeModule(['item-edit','item-delete','item-remove-all','item-deliver','user-add','Bad_Name','item-dup']),
        'BetaMod'=>new FakeModule(['thing-edit','item-dup']),
        'ThrowMod'=>new ThrowModule(),
        'InactiveMod'=>new FakeModule(['inactive-cmd'])];
    // GhostMod is listed by capability but cannot be loaded.
}
function select(array $keys){ $GLOBALS['pref']=json_encode($keys); }
function names($result,$module){ return array_column((array)($result['modules']->$module ?? []),'name'); }
function rowOf($result,$module,$name){ foreach ($result['modules']->$module as $r) if ($r['name']===$name) return $r; return null; }
setup();

// (a) discovery only reports installed, active modules; nothing for the rest.
$result=SiteAgentCommandCatalog::read();
$found=array_keys((array)$result['modules']);
ok($found===['AlphaMod','BetaMod','CMSCLI'],'only installed and active providers plus the built-ins: '.implode(',',$found));
ok(in_array('ThrowMod',$result['unavailable'],true) && !in_array('CMSCLI',$result['unavailable'],true),'failing provider reported, built-ins available without the cmscli package');
// (a2) without the phar, the CMSCLI group lists exactly the exposed built-ins, each with an argument layout and its permission.
$expectedNames=array_keys(SiteAgentCli::builtins());
sort($expectedNames,SORT_STRING);
ok(names($result,'CMSCLI')===$expectedNames,'CMSCLI group is the exposed built-ins');
foreach ($result['modules']->CMSCLI as $r) {
    ok($r['exposed']===true && $r['source']==='cmscli' && $r['permission']!=='' && $r['description']!=='','built-in row '.$r['name']);
}
$objects=[];
SiteAgentCommandCatalog::read($objects);
foreach ($objects['CMSCLI'] as $n=>$cmd) ok(SiteAgentCli::layout($cmd)!==null,'argument layout for '.$n);
ok(count($objects['CMSCLI'])===count($expectedNames),'every exposed built-in has a command object');
foreach (['content-list','content-delete','db-reset','db-import','cmsms-download','module-purge'] as $n) ok(rowOf($result,'CMSCLI',$n)===null,'not exposed: '.$n);
foreach (['site-info','module-list','db-dump','config-set','about'] as $n) ok(rowOf($result,'CMSCLI',$n)!==null,'listed: '.$n);
ok(is_file(SiteAgentCliRuntime::aboutFile($objects['CMSCLI']['about'])),'about text ships with the port');
// (a3) the ported command files hold no phar or CLI-only code.
foreach (new DirectoryIterator(__DIR__.'/../lib/cliport/CMSMS/CLI/Commands') as $file) {
    if ($file->isDot()) continue;
    $text=file_get_contents($file->getPathname());
    ok(!preg_match('/\bSTDIN\b|php:\/\/stdin|\bPhar\b|phar:\/\/|\bexit\b|\bdie\b|\bpassthru\s*\(|\bshell_exec\s*\(|\bexec\s*\(|\bproc_open\s*\(|\bpopen\s*\(|\bposix_|\btput\b|\breadline\b|\$_SERVER\[.SCRIPT_FILENAME/',$text),'no CLI-only code in '.$file->getFilename());
}
// (b) options and operands come from the command objects.
$row=rowOf($result,'AlphaMod','item-edit');
ok($row['exposed']===true && $row['source']==='AlphaMod' && $row['description']==='Sample command item-edit','row basics');
$opts=array_column($row['options'],'mode','name');
ok($opts['status']===GetOpt::REQUIRED_ARGUMENT && $opts['tags']===GetOpt::MULTIPLE_ARGUMENT && $opts['q']===GetOpt::NO_ARGUMENT && $opts['x']===GetOpt::REQUIRED_ARGUMENT,'option modes from object');
ok($row['operands']===[['name'=>'id','required'=>true,'multiple'=>false],['name'=>'rest','required'=>false,'multiple'=>true]],'operands from object');
// (c) no module is special-cased: the same rules hold for two differently named providers.
ok(rowOf($result,'BetaMod','thing-edit')['exposed']===true,'second provider command listed');
// (i) reserved names, bad names and non-commands are skipped; duplicates go to the first module in name order.
ok(rowOf($result,'AlphaMod','user-add')===null && rowOf($result,'AlphaMod','Bad_Name')===null,'built-in collision and bad name skipped');
ok(rowOf($result,'AlphaMod','item-dup')['exposed']===true && rowOf($result,'BetaMod','item-dup')['exposed']===false,'duplicate claimed by first module');
// (h) destructive is a display flag on name tokens only.
ok(rowOf($result,'AlphaMod','item-delete')['destructive']===true && rowOf($result,'AlphaMod','item-remove-all')['destructive']===true,'destructive label');
ok(rowOf($result,'AlphaMod','item-deliver')['destructive']===false && rowOf($result,'AlphaMod','item-edit')['destructive']===false,'deliver is not destructive');

// (d) default off: no selection, or a selection without the key, exposes nothing.
$GLOBALS['pref']='';
ok(SiteAgentCli::entries(1,SiteAgentSelection::saved())===[],'nothing before an administrator saves');
select(['tool/settings_get']);
ok(SiteAgentCli::entries(1,SiteAgentSelection::saved())===[],'no run key, nothing exposed');
select(['run/AlphaMod/item-delete','run/GhostMod/ghost-cmd','run/InactiveMod/inactive-cmd','run/BetaMod/item-dup']);
$entries=SiteAgentCli::entries(1,SiteAgentSelection::saved());
ok(array_keys($entries)===['item-delete'],'only ticked commands of installed, active modules: '.implode(',',array_keys($entries)));
$schema=$entries['item-delete']['tool']['inputSchema'];
ok(!isset($schema['properties']->confirm) && !isset($entries['item-delete']['tool']['annotations']),'no confirm argument, no destructive annotation');
ok(array_keys((array)$schema['properties'])===['status','tags','q','x','id','rest'] && $schema['required']===['id'],'schema derived from the command object');
ok($schema['properties']->tags['type']==='array' && $schema['properties']->q['type']==='boolean' && $schema['properties']->status['type']==='string','schema types');
$out=SiteAgentCli::execute(1,'item-delete',$entries['item-delete'],['id'=>'7']);
ok($out['value']==='ok' && $GLOBALS['ran'][0]['id']==='7','destructive-looking command runs on selection alone');

// (e) the gate is re-checked in execute(), even for an entry that is handed in directly.
select(['tool/settings_get']);
fails(function() use ($entries){ SiteAgentCli::execute(1,'item-delete',$entries['item-delete'],['id'=>'7']); },'selection removed');
$forged=$entries['item-delete']; $forged['key']='run/AlphaMod/other';
select(['run/AlphaMod/item-delete']);
fails(function() use ($forged){ SiteAgentCli::execute(1,'item-delete',$forged,['id'=>'7']); },'forged key');
unset($forged['key']);
fails(function() use ($forged){ SiteAgentCli::execute(1,'item-delete',$forged,['id'=>'7']); },'missing key');

// (f) names that are not selected, or belong to uninstalled or inactive modules, cannot be called through the tool layer.
select(['run/AlphaMod/item-edit','run/InactiveMod/inactive-cmd','run/GhostMod/ghost-cmd']);
$tools=new SiteAgentTools(1);
$names=array_column($tools->catalog(),'name');
ok(in_array('item-edit',$names,true) && !in_array('item-delete',$names,true) && !in_array('inactive-cmd',$names,true),'catalog lists ticked commands only');
foreach (['item-delete','inactive-cmd','ghost-cmd','thing-edit'] as $n) {
    fails(function() use ($n){ (new SiteAgentTools(1))->call($n,['id'=>'1']); },'direct call '.$n);
}
$GLOBALS['active']=['BetaMod','ThrowMod']; // AlphaMod deactivated after selection
fails(function(){ (new SiteAgentTools(1))->call('item-edit',['id'=>'1']); },'deactivated module');
$GLOBALS['active']=['AlphaMod','BetaMod','ThrowMod'];
ok((new SiteAgentTools(1))->call('item-edit',['id'=>'1'])['value']==='ok','selected command runs through the tool layer without a CMSMS permission');

// (g) arguments reach the command through its own parser, as an argv array, never through a shell.
select(['run/AlphaMod/item-edit']);
$run=function(array $args){ $e=SiteAgentCli::entries(1,SiteAgentSelection::saved()); return SiteAgentCli::execute(1,'item-edit',$e['item-edit'],$args); };
$GLOBALS['ran']=[];
$odd="a;b \$(touch x) `id` \"q\" 'r'\nline2";
$run(['id'=>'-5','rest'=>['-x',$odd,'--status=1'],'status'=>$odd,'tags'=>['one','--two'],'q'=>true,'x'=>'-v']);
$r=$GLOBALS['ran'][0];
ok($r['id']==='-5' && $r['rest']===['-x',$odd,'--status=1'] && $r['status']===$odd && $r['tags']===['one','--two'] && $r['q']===true && $r['x']==='-v','special values arrive unchanged');
fails(function() use ($run){ $run([]); },'missing required operand');
fails(function() use ($run){ $run(['id'=>'1','nope'=>'x']); },'unknown argument');
fails(function() use ($run){ $run(['id'=>'1','tags'=>'one']); },'wrong type for multiple option');
fails(function() use ($run){ $run(['id'=>'1','q'=>'yes']); },'wrong type for flag');
fails(function() use ($run){ $run(['id'=>'1','x'=>'']); },'empty value for short-only option');
fails(function() use ($run){ $run(['id'=>['1']]); },'array for single operand');
fails(function() use ($run){ $run(['id'=>'1','status'=>str_repeat('a',70000)]); },'oversized value');
fails(function() use ($run){ SiteAgentCli::execute(1,'item-edit',['module'=>'AlphaMod','key'=>'run/AlphaMod/item-edit','command'=>new stdClass()],[]); },'object that is not a command');
// A failing command reports a generic message, not its own text.
select(['run/AlphaMod/item-edit']);
try {
    $fail=new FailCommand(new SiteAgentCliApp());
    $GLOBALS['modules']['AlphaMod']=new class($fail) { private $c; function __construct($c){$this->c=$c;} function get_cli_commands($app){ return [$this->c]; } };
    select(['run/AlphaMod/will-fail']);
    $e=SiteAgentCli::entries(1,SiteAgentSelection::saved());
    SiteAgentCli::execute(1,'will-fail',$e['will-fail'],[]);
    throw new Exception('Expected failure');
} catch (DomainException $ex) { ok(strpos($ex->getMessage(),'secret')===false,'failure text is generic'); }
setup();

// (k) the inventory hides commands that are not ticked.
select(['run/AlphaMod/item-edit']);
$inv=SiteAgentSelection::inventory(SiteAgentCommandCatalog::read(),SiteAgentSelection::saved(),1);
ok(array_keys((array)$inv['modules'])===['AlphaMod'] && names($inv,'AlphaMod')===['item-edit'],'inventory shows ticked commands only');
$GLOBALS['pref']='';
ok(array_diff(array_keys((array)SiteAgentSelection::inventory(SiteAgentCommandCatalog::read(),null,1)['modules']),['CMSCLI'])===[],'inventory has no discovered module commands before any selection');
ok(SiteAgentSelection::allows('run/AlphaMod/item-edit')===false,'allows() is false when nothing saved');

// (j) ported class signatures match cmscli and getopt-php (guards against accidental edits).
$expected=[
 'GetOpt\GetOpt'=>['process'=>1,'addCommand'=>1,'addCommands'=>1,'getOption'=>2,'getOptions'=>0,'getOperands'=>0,'getOperand'=>1,'getCommand'=>1,'getCommands'=>0,'set'=>2,'get'=>1,'getHelpText'=>1,'addOption'=>1,'addOperand'=>1],
 'GetOpt\Operand'=>['isRequired'=>0,'isMultiple'=>0,'getValue'=>0,'setValue'=>1,'getName'=>0,'getDescription'=>0,'setDescription'=>1,'required'=>1,'create'=>2],
 'GetOpt\Option'=>['getName'=>0,'getShort'=>0,'getLong'=>0,'getMode'=>0,'getValue'=>0,'setValue'=>1,'getDescription'=>0,'setDescription'=>1,'setDefaultValue'=>1,'setValidation'=>2,'create'=>3],
 'GetOpt\Command'=>['getName'=>0,'getOptions'=>0,'getOperands'=>0,'getOption'=>1,'getOperand'=>1,'addOption'=>1,'addOperand'=>1,'setDescription'=>1,'setShortDescription'=>1,'getShortDescription'=>0,'getDescription'=>0,'getHandler'=>0],
 'CMSMS\CLI\GetOptExt\Command'=>['handle'=>0,'requiresCmsms'=>0,'__construct'=>3],
 'CMSMS\CLI\GetOptExt\GetOpt'=>['addCommand'=>1],
 'CMSMS\CLI\App'=>['connect_to_cmsms'=>0,'have_cmsms'=>0,'get_cms_root'=>0,'get_temp_dir'=>0],
];
foreach ($expected as $class=>$methods) {
    foreach ($methods as $method=>$count) {
        ok(method_exists($class,$method) && (new ReflectionMethod($class,$method))->getNumberOfParameters()===$count,"signature $class::$method");
    }
}
ok(Option::Create('a','b',GetOpt::NO_ARGUMENT) instanceof \GetOpt\Option && GetOpt::MULTIPLE_ARGUMENT===':multipleArg' && Operand::MULTIPLE===2,'constants');

// No module names, contract files or shell calls in the module code.
foreach (['lib','templates','lang'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../'.$dir,FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file->isFile() || strpos($file->getPathname(),'/cliport/')!==false) continue;
        // The existing db-dump built-in starts mysqldump with an argv array (no shell) and is unrelated to discovery.
        if ($file->getFilename()==='class.SiteAgentDatabaseBackup.php') continue;
        $text=file_get_contents($file->getPathname());
        ok(!preg_match('/contracts?\b|get_siteagent|\b(exec|shell_exec|system|passthru|proc_open|popen)\s*\(/i',$text),'no contract or shell use in '.$file->getFilename());
    }
}
ok(!is_dir(__DIR__.'/../contracts'),'contracts folder removed');
// Subject groups need no module names.
ok(SiteAgentSelection::group('anything_else')==='Tools' && SiteAgentSelection::group('pages_list')==='Pages','group fallback');
ok(SiteAgentSelection::subject('Sample','x')==='Sample','provider subject is the module name');
echo "Discovery, selection gate, argument parsing and ported runtime passed.\n";
