<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class Info extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'site-info' );
        $this->setDescription('Retrieve CMSMS Version Info');
    }

    public function handle()
    {
        $arr = ['Sitname' => \cms_siteprefs::get('sitename') ];
        $arr['Version'] = CMS_VERSION.' ('.CMS_VERSION_NAME.')';
        $arr['Schema Version'] = CMS_SCHEMA_VERSION;

        foreach( $arr as $key => $val ) {
            printf("%-14s: %s\n",$key,$val);
        }
    }
}