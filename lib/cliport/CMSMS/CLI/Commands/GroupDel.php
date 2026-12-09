<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class GroupDel extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'group-del' );
        $this->addOperand( new Operand('name', Operand::REQUIRED ) );
    }

    public function getShortDescription()
    {
        return 'Remove an admin group';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command will permanently remove a group from the CMSMS database.
This may effect the permissions of existing admin users.
There is no output from this command.
EOT;
    }

    public function handle()
    {
        $grpops = \GroupOperations::get_instance();
        $name = $this->getOperand('name')->getValue();;

        // check if this group exists.
        $allGroups = $grpops->LoadGroups();
        if( !$allGroups ) throw new \RuntimeException("No groups exist... this is not a good sign");
        $deleted = false;
        foreach( $allGroups as $group ) {
            if( $group->name != $name ) continue;
            $group->delete();
            $deleted = true;
            break;
        }
        if( !$deleted ) throw new \RuntimeException("Could not find a group named ".$name);
    }
}