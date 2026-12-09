<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class About extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'about', false );
        $this->setDescription('Display information about this utility, including installation and basic usage.');
    }

    public function handle()
    {
        // SiteAgent: the text ships with the port, no phar or script path lookup.
        $fn = dirname(__DIR__, 3).'/doc/about.txt';
        $txt = file_get_contents( $fn );
        if( ! $txt ) throw new \LogicException("Internal: could not get about text at ".$fn);
        echo $txt;
    }
}