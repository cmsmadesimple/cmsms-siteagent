<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleList extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-list' );
        $this->setDescription('List installed modules');
        $this->addOption( Option::Create('b','brief')->setDescription('Output a brief list of known modules') );
    }

    public function getShortDescription()
    {
        return 'List installed modules';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command will display a list of the modules that are installed in CMSMS, and some information about them.
It is not as complete or as verbose as the moma-list command provided with CMSMS 2.3+ but does provide some useful information.
EOT;
    }

    public function handle()
    {
        $ops = \ModuleOperations::get_instance();
        $info_list = $ops->GetAllModuleInfo();
        if( $this->getOption('brief')->getValue() ) {
            foreach( $info_list as $module_name => $info ) {
                printf("%s\n",$module_name);
            }
            return;
        }

        $name_len = $ver_len = $status_len =  0;
        foreach( $info_list as $module_name => $info ) {
            $name_len = max($name_len,strlen($module_name));
            $ver_len = max($ver_len,strlen($info['version']));
            $status_len = max($status_len,strlen($info['status']));
        }
        $ver_len = max($ver_len,strlen('version'));

        $fmt = "%-{$name_len}s -- %{$ver_len}s -- %{$status_len}s -- %s\n";
        $out = null;
        $out .= sprintf($fmt,'Module','Version','Status','Active');
        $out .= sprintf($fmt,'------','-------','------','------');
        foreach( $info_list as $module_name => $info ) {
            $out .= sprintf($fmt,$module_name,$info['version'],$info['status'],($info['active'])?'yes':'no');
        }
        echo $out;
    }
}