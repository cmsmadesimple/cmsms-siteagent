<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class GroupList extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'group-list' );
        $this->setDescription('Display a list of admin groups');
        $this->addOption( Option::create('b','brief')->setDescription('Output a brief listing'));
    }

    public function handle()
    {
        $grpops = \GroupOperations::get_instance();
        $groups = $grpops->LoadGroups();

        $brief = $this->getOption('brief')->getValue();
        if( $brief ) {
            foreach( $groups as $group ) {
                printf("%s\n",$group->name);
            }
            return;
        }

        $namelen = strlen('Name');
        $idlen = strlen('Id');
        foreach( $groups as $group ) {
            $idlen = max($idlen,strlen($group->id));
            $namelen = max($namelen,strlen($group->name));
        }
        $fmt = "%{$idlen}s  %-{$namelen}s %6s  %s\n";
        printf( $fmt, 'Id', 'Name', 'Active', 'Description' );
        printf( $fmt, '--', '----', '------', '-----------' );
        foreach( $groups as $group ) {
            printf( $fmt, $group->id, $group->name, ($group->active) ? 'Yes' : '', $group->description );
        }
    }
}