<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class SiteVerify extends Command
{
    private $_brief;
    private $_include_missing_lang = false;
    private $_error_count = 0;
    private $_fail_count = 0;
    private $_missing_count = 0;
    private $_perms_count = 0;

    public function __construct( App $app )
    {
        parent::__construct( $app, 'site-checksum-verify' );
        $this->addOperand( new Operand('file', Operand::REQUIRED ) );
        $this->addOption( Option::Create( 'b', 'brief' )->setDescription('Output only a brief report of statistics, no details.') );
        $this->addOption( Option::Create( null, 'withlang' )->setDescription('include lang files in missing files report.') );
    }

    public function getShortDescription()
    {
        return 'Verify the integrity of your CMSMS installation.';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command is useful to check for hacked files in your CMSMS installation. It compares the checksum of all files in your CMSMS directory against those found in the provided checksum file.

This command will list files that do not match the expected checksum, and files that are missing, or that have permissions problems.
EOT;
    }

    protected function setBrief( $flag = true )
    {
        $this->_brief = (bool) $flag;
    }

    protected function includeMissingLangs( $flag = true )
    {
        $this->_include_missing_lang = (bool) $flag;
    }

    protected function error( $msg, $line )
    {
        $this->_error_count++;
        if( !$this->_brief ) echo "ERROR at line $line: $line\n";
    }

    protected function to_relative( $filename )
    {
        if( startswith( $filename, CMS_ROOT_PATH ) ) $filename = substr( $filename, strlen( CMS_ROOT_PATH ) );
        return $filename;
    }

    protected function is_nonenglish_langfile( $filename )
    {
        $bn = basename( $filename );
        if( in_array( $bn, [ 'en_US.php', 'en_US.json', 'en_US.nls.php', 'en_GB.js'] ) ) return;
        $dirs = [ 'lang/ext', '/lib/nls', '/lib/lang', '/lib/lang/tasks/ext', 'tinymce/langs' ];
        foreach( $dirs as $one ) {
            if( $one[0] == '/' && startswith( $this->to_relative( $filename ), $one) ) return TRUE;
            if( strstr( $filename, $one ) ) return TRUE;
        }
    }

    protected function missing_file( $filename )
    {
        $this->_missing_count++;
        if( !$this->_brief ) echo "MISSING FILE: $filename\n";
    }

    protected function permissions_error( $filename )
    {
        $this->_perms_count++;
        if( !$this->_brief ) echo "CANNOT READ: $filename\n";
    }

    protected function checksum_error( $filename )
    {
        $this->_fail_count++;
        if( !$this->_brief ) echo "CHECKSUM ERROR: $filename\n";
    }

    protected function test_file( $salt, $relative_file, $md5sum )
    {
        $inst_file = CMS_ROOT_PATH . $relative_file;
        if( !file_exists( $inst_file ) ) {
            if( !$this->_include_missing_lang && $this->is_nonenglish_langfile( $inst_file ) ) return;
            $this->missing_file( $inst_file );
            return;
        }
        if( is_dir( $inst_file ) ) return;
        if( !is_readable( $inst_file ) ) {
            $this->permissions_error( $inst_file );
            return;
        }

        $md5 = md5( $salt.md5_file( $inst_file )  );
        if( !$md5 ) {
            $this->error( "Cannot calculate MD5sum of ".$inst_file, $line_number );
            return;
        }
        if( $md5sum != $md5 ) {
            $this->checksum_error( $inst_file );
        }
    }

    public function handle()
    {
        $brief = $this->getOption('brief')->getValue();
        $this->setBrief( $brief );
        $withlang = $this->getOption('withlang')->getValue();
        $this->includeMissingLangs( $withlang );

        $file = $this->getOperand('file')->getValue();
        $fh = null;

        // if it is a url
        $start = strtolower(substr($file,0,4));
        if( $start == 'http' || $start == 'ftp' ) {
            // it is a URL
            throw new \RuntimeException('URLs are not supported'); // SiteAgent: no URL probe on a web request
        }
        else {
            if( !is_file( $file ) ) throw new \RuntimeException('File not found: '.$file);
        }

        $salt = md5_file(CMS_ROOT_PATH."/lib/version.php").md5_file(CMS_ROOT_PATH."/index.php");
        $fh = fopen( $file, 'r' );

        $line_number = $count_passed =  0;
        while( !feof( $fh) ) {
            $line = fgets($fh,4096);
            $line_number++;

            // strip out comments.
            $pos = strpos($line,'#');
            if( $pos !== FALSE ) $line = substr($line,0,$pos);
            $line = trim($line);
            if( empty($line) ) continue;

            // split it into fields.
            if( strstr($line,'--::--') === FALSE ) {
                $this->error( "Invalid file format", $line_number );
                continue;
            }
            list($md5sum,$file) = explode('--::--',$line,2);
            $md5sum = trim($md5sum);
            $file = trim($file);
            if( !$md5sum || !$file ) {
                $this->error( "Invalid file format", $line_number );
                continue;
            }

            $this->test_file( $salt, $file, $md5sum );

            // all tests here worked.
            $count_passed++;
        }

        // output the report.
        echo "FORMAT ERRORS:     ".$this->_error_count."\n";
        echo "CHECKSUM ERRORS:   ".$this->_fail_count."\n";
        echo "MISSING FILES:     ".$this->_missing_count."\n";
        echo "PERMISSION ERRORS: ".$this->_perms_count."\n";
    }
} // class
