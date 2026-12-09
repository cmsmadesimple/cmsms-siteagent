<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ModuleListHidden extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'module-list-hidden' );
    }

    public function getShortDescription()
    {
        return 'List modules hidden from CMSMS';
    }

    public function getLongDescription()
    {
        return "Display a list of modules that are hidden from cmsms";
    }

    protected function get_module_dir( $module )
    {
        $root = $this->getApp()->get_cms_root();
        $list = [ 'lib/modules', 'assets/modules', 'modules' ];

        foreach( $list as $one ) {
            $dir = $root.'/'.$one.'/'.$module.'.hidden';
            if( is_dir( $dir) ) return $dir;
        }
    }

    public function handle()
    {
        $root = $this->getApp()->get_cms_root();
        $search = [ 'lib/modules', 'assets/modules', 'modules' ];
        $hidden = [];
        foreach( $search as $one ) {
            $t_dirs = glob("$root/$one/*.hidden");
            if( !count($t_dirs) ) continue;

            foreach( $t_dirs as $one ) {
                if( !is_dir( $one ) ) continue;
                $basename = basename( $one );
                $basename = substr($basename,0,-7);
                $hidden[] = $basename;
            }
        }

        $hidden = array_unique( $hidden );
        if( !count($hidden) ) return;
        echo implode("\n",$hidden)."\n";
    }
}