<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class DbDump extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'db-dump' );
        $this->addOption( Option::Create('f','full')->setDescription('Dump the full database, not just the tables beginning with the CMSMS db prefix'));
        $this->addOption( Option::Create('F','file', GetOpt::REQUIRED_ARGUMENT )->setDescription('Specify the output filename..') );
    }

    public function getShortDescription()
    {
        return 'Generate a mysql dump of your CMSMS install';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command will generate a mysqldump of your CMSMS database, and output it in the specified file.  The default behavior is to
dump the output to stdout.
EOT;
    }

    public function handle()
    {
        // SiteAgent: the original handle() runs mysqldump through a shell. Disabled on a web request.
        // SiteAgentCli runs SiteAgentDatabaseBackup for db-dump.
        throw new \RuntimeException('db-dump is handled by SiteAgentDatabaseBackup');
    }
}
