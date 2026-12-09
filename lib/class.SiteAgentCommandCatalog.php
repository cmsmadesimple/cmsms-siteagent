<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
if (!defined('CMS_VERSION')) exit;
/** Metadata from the CLI commands of cmscli (when present) and of installed, active sibling modules. */
final class SiteAgentCommandCatalog
{
    const MODULE = '/^[A-Za-z][A-Za-z0-9_]*$/D';
    const NAME = '/^[a-z][a-z0-9-]{0,63}$/D';
    /** Display hint only: a command whose name has one of these words is labelled, never blocked or confirmed. */
    const DESTRUCTIVE = '/(^|-)(delete|remove|del)(-|$)/D';
    /** Display hint only, from the command name: a command is labelled read-only when it has a reading word and no writing word. Never an authorization decision. */
    const READ_WORDS = ['list','get','info','scan','show','status','verify','about','check','view','search','find','read'];
    const WRITE_WORDS = ['delete','remove','del','create','add','edit','set','update','import','install','uninstall','upgrade','activate','deactivate','clear','run','save','send','write','generate','dump','export','reset','move','copy','rename','publish','approve','up','down','password','user'];

    public static function readOnly($name)
    {
        $words = explode('-',(string)$name);
        return (bool)array_intersect($words,self::READ_WORDS) && !array_intersect($words,self::WRITE_WORDS);
    }

    private static function describe($cmd)
    {
        $options = [];
        foreach ($cmd->getOptions() as $option) {
            $options[]=['name'=>$option->getName(),'short'=>$option->getShort(),'mode'=>$option->getMode(),'description'=>$option->getDescription()];
        }
        $operands = [];
        foreach ($cmd->getOperands() as $operand) {
            $operands[]=['name'=>$operand->getName(),'required'=>$operand->isRequired(),'multiple'=>$operand->isMultiple()];
        }
        return ['name'=>$cmd->getName(),'description'=>$cmd->getShortDescription() ?: $cmd->getDescription(),
            'options'=>$options,'operands'=>$operands];
    }

    public static function read(&$objects = null, $uid = null)
    {
        $runtime = SiteAgentCliRuntime::ensure();
        $result = [];
        $unavailable = [];
        $app = new SiteAgentCliApp();
        $reserved = array_merge(array_keys(SiteAgentCli::BUILTINS),array_keys(SiteAgentDeployment::PERMISSIONS),['module_commands']);
        if ($runtime === 'phar') {
            // CMSCLI loads its built-ins from this directory before consulting module providers.
            $directory=dirname((new ReflectionClass(\CMSMS\CLI\App::class))->getFileName()).'/Commands';
            $builtins=SiteAgentCli::builtins();
            foreach (new DirectoryIterator($directory) as $file) {
                if ($file->isDot() || $file->getExtension()!=='php') continue;
                $class='CMSMS\\CLI\\Commands\\'.$file->getBasename('.php');
                require_once $file->getPathname();
                if (!is_subclass_of($class, \CMSMS\CLI\GetOptExt\Command::class)) continue;
                $cmd=new $class($app);
                $row=self::describe($cmd);
                $row['exposed']=isset($builtins[$cmd->getName()]);
                $row['permission']=$builtins[$cmd->getName()][0] ?? '';
                $row['destructive']=false;
                $row['readonly']=self::readOnly($cmd->getName());
                $row['source']='cmscli';
                $result['CMSCLI'][]=$row;
                $reserved[]=$cmd->getName();
                if (is_array($objects)) $objects['CMSCLI'][$cmd->getName()]=$cmd;
            }
            usort($result['CMSCLI'],function($a,$b){return strcmp($a['name'],$b['name']);});
        } else {
            $unavailable[]='CMSCLI';
        }
        // The same discovery cmscli performs: modules that declare the 'clicommands' capability and supply get_cli_commands().
        $active = cmsms()->GetDb()->GetCol('SELECT module_name FROM '.CMS_DB_PREFIX.'modules WHERE active=1');
        $candidates = ModuleOperations::get_modules_with_capability('clicommands') ?: [];
        sort($candidates,SORT_STRING);
        $claimed = [];
        foreach ($candidates as $name) {
            if (!is_string($name) || !preg_match(self::MODULE,$name) || $name==='SiteAgent' || $name==='CMSCLI') continue;
            if (!in_array($name,$active,true)) continue;
            $module = cms_utils::get_module($name);
            if (!$module || !method_exists($module,'get_cli_commands')) continue;
            try {
                $commands = [];
                $found = [];
                foreach ($module->get_cli_commands($app) ?: [] as $cmd) {
                    if (!$cmd instanceof \CMSMS\CLI\GetOptExt\Command) continue;
                    $cmdName = $cmd->getName();
                    if (!is_string($cmdName) || !preg_match(self::NAME,$cmdName) || in_array($cmdName,$reserved,true) ||
                        isset($found[$cmdName]) || SiteAgentCli::layout($cmd)===null) continue;
                    $found[$cmdName] = $cmd;
                }
                foreach ($found as $cmdName=>$cmd) {
                    $row = self::describe($cmd);
                    $row['exposed'] = !isset($claimed[$cmdName]);
                    $row['permission'] = '';
                    $row['destructive'] = (bool)preg_match(self::DESTRUCTIVE,$cmdName);
                    $row['readonly'] = self::readOnly($cmdName);
                    $row['source'] = $name;
                    if ($row['exposed']) {
                        $claimed[$cmdName] = $name;
                        if (is_array($objects)) $objects[$name][$cmdName] = $cmd;
                    } else {
                        audit('','SiteAgent','Command discovery: duplicate command name '.$cmdName.' in '.$name);
                    }
                    $commands[] = $row;
                }
                $result[$name] = $commands;
            } catch (Throwable $e) {
                $unavailable[]=$name;
                audit('','SiteAgent','Command discovery failed for '.$name.': '.get_class($e));
            }
        }
        ksort($result);
        return ['modules'=>(object)$result,'unavailable'=>$unavailable];
    }
}
