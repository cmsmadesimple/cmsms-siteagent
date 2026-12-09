<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;
use \CmsApp;
use \cms_url;

class CacheClear extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'cache-clear' );
        $this->setDescription('Clear the server cache');
    }

    public function handle()
    {
        $gCms = CmsApp::get_instance();
	if( version_compare(CMS_VERSION,'2.2.900') < 1 ) {
            $gCms->clear_cached_files( 0 );
	} else {
	    // generate a random signature
	    $signature = sha1(__FILE__.time().rand());
	    $filename = TMP_CACHE_LOCATION.'/.f'.$signature;
	    touch($filename);
	    $root_file = TMP_CACHE_LOCATION.'/.root_url';
	    if( !is_file($root_file) ) throw new \RuntimeException('Could not determine a root URL of the website');
	    $root_url = file_get_contents($root_file);
	    if( !$root_url ) throw new \RuntimeException('Could not determine a root URL of the website');
	    $url_ob = new cms_url($root_url);
	    $url_ob->set_queryvar('_auth',$signature);
	    $url_ob->set_queryvar('_op','clearcache');
	    $data = file_get_contents($url_ob);
	    if( $data ) echo "Cache will be cleared on the next request\n";
	}
    }
}
