<?php
// Derived from cmscli src/App.php (GPL-2.0-or-later). The run/CLI-only methods were removed:
// run(), load_commands(), load_module_commands(), add_std_options(), is_cmsms_root(), is_valid_cmsms_root().
// connect_to_cmsms() no longer includes lib/include.php, because CMSMS is already loaded in this request.
namespace CMSMS\CLI;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;

class App
{
    const VERSION = '2.0.3';
    const MIN_CMS_VERSION = '2.2.14';

    private $_getopt;
    private $_cmsroot;
    private $_havecmsms;
    private $_db;

    public function __construct()
    {
        $this->_getopt = new GetOpt;
    }

    protected function get_script_name()
    {
        return $this->_getopt->get(GetOpt::SETTING_SCRIPT_NAME);
    }

    public function connect_to_cmsms()
    {
        $this->_cmsroot = defined('CMS_ROOT_PATH') ? CMS_ROOT_PATH : null;
        $this->_db = \CmsApp::get_instance()->GetDb();
        if( !is_object($this->_db) ) throw new \RuntimeException('Could not connect to the CMSMS installation');
        $this->_havecmsms = true;
    }

    public function have_cmsms()
    {
        return $this->_havecmsms;
    }

    public function get_cms_root()
    {
        return $this->_cmsroot;
    }

    public function get_temp_dir()
    {
        // throws an exception if we cannot find a suitable temp dir.
        $tmpdir = ini_get('upload_tmp_dir');
        if( $tmpdir && is_dir($tmpdir) && is_writable($tmpdir) ) return $tmpdir;
        if( function_exists('sys_get_tmp_dir') ) $tmpdir = rtrim(sys_get_temp_dir().'\\/');
        if( $tmpdir && is_dir($tmpdir) && is_writable($tmpdir) ) return $tmpdir;
        $tmpdir = getenv('TMPDIR');
        if( $tmpdir && is_dir($tmpdir) && is_writable($tmpdir) ) return $tmpdir;
        $tmpdir = '/tmp';
        if( $tmpdir && is_dir($tmpdir) && is_writable($tmpdir) ) return $tmpdir;
        throw new \RuntimeException('Could not determine a temporary directory');
    }
} // class
