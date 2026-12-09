<?php
if (PHP_SAPI !== 'cli') exit;
// Isolated adapter tests. No CMS bootstrap, network connection or site database.
const CMS_VERSION='test';
spl_autoload_register(function ($class) {
    $file = __DIR__.'/../lib/class.'.$class.'.php';
    if (preg_match('/^[A-Za-z0-9_]+$/D',$class) && is_file($file)) require_once $file;
});
class cms_utils { static function get_module($name){return null;} }
function check_permission($uid,$perm){return true;}
class UserOperations {
    public static $users=[];
    static function get_instance(){return new self;}
    function LoadUserByUsername($name,...$flags){return self::$users[$name] ?? null;}
    function UserInGroup($uid,$gid){return $uid===1 && $gid===1;}
}
class User {
    public $username,$active,$id,$hash;
    function SetPassword($value){$this->hash=password_hash($value,PASSWORD_DEFAULT);}
    function Save(){$this->id=12; UserOperations::$users[$this->username]=$this;return true;}
}
function audit(...$args){}
class StubCommand {
    function handle(){throw new Exception('Unexpected CLI call');}
}
function invokeCommand($name,$args) {
    [$perm,$fields]=SiteAgentCli::BUILTINS[$name];
    $properties=[];
    foreach(explode(' ',$fields) as $field) $properties[$field]=['type'=>'string'];
    $entry=['module'=>'CMSCLI','command'=>new StubCommand(),'tool'=>['inputSchema'=>['properties'=>$properties,'required'=>[]]]];
    return SiteAgentCli::execute(2,$name,$entry,$args);
}
function denied($name,$args){
    try {invokeCommand($name,$args);} catch(DomainException $e){return;}
    throw new Exception('Expected denial: '.$name);
}
$user=['user'=>'test-editor','password'=>'fixture-password'];
$result=invokeCommand('user-add',$user);
if ($result['value']['id']!==12 || !password_verify($user['password'],UserOperations::$users['test-editor']->hash)) throw new Exception('Create failed');
denied('user-add',$user);
denied('user-add',$user+['group'=>'Administrators']);
$admin=new User(); $admin->id=1;
UserOperations::$users['protected']=$admin;
foreach (['user-activate','user-deactivate','user-del','user-password','user-edit','user-group'] as $name) {
    denied($name,['user'=>'protected']);
}
denied('template-export',['name'=>'sample','file'=>'x']);
denied('module-install',['module'=>'Sample','forge'=>true]);
denied('module-upgrade',['module'=>'../outside']);
if (isset(SiteAgentCli::BUILTINS['module-pref-get']) || isset(SiteAgentCli::BUILTINS['module-pref-set'])) throw new Exception('Module preference commands must not be offered');
denied('mail-test',['email'=>"user@example.test\nCc:another@example.test"]);
echo "Isolated account creation and argument/target denials passed.\n";