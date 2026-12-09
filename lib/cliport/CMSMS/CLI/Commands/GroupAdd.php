<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class GroupAdd extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'group-add' );
        $this->addOperand( new Operand('name', Operand::REQUIRED ) );
        $this->addOperand( new Operand('description' ) );
    }

    public function getShortDescription()
    {
        return 'Add a new admin group';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command defines a new admin group in the cmsms database.  It does not associate any permissions with the group.
There is no output from this command.
EOT;
    }

    public function handle()
    {
        $grpops = \GroupOperations::get_instance();
        $name = $this->getOperand('name')->getValue();;
        $desc = $this->getOperand('description')->getValue();

        // check if this group exists.
        $allGroups = $grpops->LoadGroups();
        if( !$allGroups ) throw new \RuntimeException("No groups exist... this is not a good sign");
        foreach( $allGroups as $group ) {
            if( $group->name == $name ) throw new \RuntimeException("A group with the name '$name' already exists.");
        }

        $group = new \Group;
        $group->name = $name;
        $group->description = $desc;
        $group->active = 1;
        $group->save();
    }
}