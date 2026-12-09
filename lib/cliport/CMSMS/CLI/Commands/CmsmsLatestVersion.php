<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class CmsmsLatestVersion extends Command
{
    const URL = 'https://www.cmsmadesimple.org/latest_version.php';

    public function __construct( App $app )
    {
        parent::__construct( $app, 'cmsms-latestversion', false );
        $this->SetDescription('Get the latest released CMSMS version number');
    }

    public function handle()
    {
        $ch = curl_init(self::URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'cmscli/' . App::VERSION);
        $txt = curl_exec($ch);
        curl_close($ch);
        if( !$txt ) throw new \RuntimeException('Could not retrieve version info');
        $parts = explode(':',$txt);
        if( count($parts) != 2 ) throw new \RuntimeException('Problem parsing version info');
        echo trim($parts[1])."\n";
    }
}