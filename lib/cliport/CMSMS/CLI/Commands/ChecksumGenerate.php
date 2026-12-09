<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class ChecksumGenerate extends Command
{
    private $_core;
    private $_admin_path; // full path to admin directory
    private $_exclude_fn_patterns = [ '*.bak', '*.tmp', '*.lock', '#*', '.#*', '*~', '*.out', '.svn*', '.git*', 'svn-*' ];
    private $_exclude_dirs; // absolute paths.
    private $_exclude_indexes;

    public function __construct( App $app )
    {
        parent::__construct( $app, 'site-checksum-generate' );
        $this->addOperand( new Operand('file' ) );
        $this->addOption( Option::Create( null, 'core' ) )->setDescription( 'Generate a checksum for core files only' );
        $this->addOption( Option::Create( null, 'noindexes' ) )->setDescription( 'Exclude index.html files (automatically on if core is enabled).' );

    }

    public function getShortDescription()
    {
        return 'Generate a checksum file for use with the site-checksum-verify command.';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command can be used to generate a checksum file from your current CMSMS installation.

By default, this command will include all directories under your CMSMS root (excluding paths that files are regularly written to).  Specify the 'core' option to include
only core directories.

This command will also try to exclude hidden directories (directories who's name starts with the . character) and most common backup files.

The output from this command can be used in the site-checksum-verify command to check changes in your CMSMS installation.
EOT;
    }

    protected function is_core( $fn )
    {
        if( !startswith( $fn, CMS_ROOT_PATH ) ) return;

        // files we own in the root directory
        if( $fn == CMS_ROOT_PATH.'/index.php' ) return TRUE;
        if( $fn == CMS_ROOT_PATH.'/moduleinterface.php' ) return TRUE;

        // directories we absolutely own relative to root.
        if( startswith( $fn, CMS_ROOT_PATH.'/lib' ) ) return TRUE;
        if( startswith( $fn, $this->_admin_path) ) return TRUE;
        if( startswith( $fn, CMS_ROOT_PATH.'/modules') ) {
            if( version_compare(CMS_VERSION,'2.3') < 0 ) {
                $start = CMS_ROOT_PATH.'/modules';
                if( $fn == $start ) return TRUE;
                // extract the module directory from the path (which may include further subdirectories, and a filename.
                $relative = substr( $fn, strlen($start) );
                $parts = explode('/',$relative);
                if( count($parts) < 2 ) return;
                $module_name = $parts[1];
                if( \ModuleOperations::get_instance()->IsSystemModule( $module_name ) ) return TRUE;
            }
        }
        // certainly not a core file.
    }

    protected function is_excluded( $fn )
    {
        $bn = basename( $fn );
        foreach( $this->_exclude_fn_patterns as $pattern ) {
            if( fnmatch( $pattern, $bn, FNM_CASEFOLD ) ) return TRUE;
        }
        foreach( $this->_exclude_dirs as $dir ) {
            if( startswith( $fn, $dir ) ) return TRUE;
        }
    }

    protected function to_relative( $absolute )
    {
        if( !startswith( $absolute, CMS_ROOT_PATH ) ) throw new \RuntimeException("Cannot convert $absolue to a relative path");
        return substr( $absolute, strlen( CMS_ROOT_PATH ) );
    }

    public function handle()
    {
        $this->_exclude_dirs = [ TMP_CACHE_LOCATION, PUBLIC_CACHE_LOCATION, TMP_TEMPLATES_C_LOCATION ];
        $config = \cms_config::get_instance();
        $this->_exclude_dirs[] = $config['uploads_path'];
        $this->_admin_path = CMS_ROOT_PATH.$config['admin_dir'];

        $file = $this->getOperand( 'file' )->getValue();
        if( !$file ) $file = 'checksum.dat';
        $this->_core = $this->getOption( 'core' )->getValue();
        $this->_exclude_indexes = $this->getOption('noindexes')->getValue();
        if( $this->_core || $this->_exclude_indexes ) $this->_exclude_fn_patterns[] = 'index.html';

        $salt = md5_file(CMS_ROOT_PATH."/lib/version.php").md5_file(CMS_ROOT_PATH."/index.php");
        $fmt = "%s --::-- %s\n";
        $fh = fopen($file,'w');
        if( !$fh ) throw new \RuntimeException("Problem opening $file for writing");

        $directory_iterator = new \RecursiveDirectoryIterator( CMS_ROOT_PATH );
        $filter = new \RecursiveCallbackFilterIterator( $directory_iterator, function( $current, $key, $iterator ) {
                $fn = $current->getFileName();
                if( $fn == '.' || $fn == '..' ) return;
                if( $this->is_excluded( $current->getPathName() ) ) return;
                if( $this->_core && !$this->is_core( $current->getPathName() ) ) return;
                return TRUE;
            });
        $iterator = new \RecursiveIteratorIterator( $filter );
        foreach( $iterator as $info ) {
            $fn = $info->getPathname();
            if( !is_file( $fn ) ) continue;
            $md5sum = md5( $salt . md5_file( $fn ) );
            $file = $this->to_relative( $fn );
            fprintf( $fh, $fmt, $md5sum, $file );
            // do the checksum
        }
    }
} // class
