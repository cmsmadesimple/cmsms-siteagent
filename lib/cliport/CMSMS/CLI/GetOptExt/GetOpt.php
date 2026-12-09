<?php
namespace CMSMS\CLI\GetOptExt;

use \GetOpt\CommandInterface;

class GetOpt extends \GetOpt\GetOpt
{
    public function addCommand( CommandInterface $command ): \GetOpt\GetOpt
    {
        if( ! $command instanceof Command ) {
            throw new \LogicException("Invalid object passed to ".__METHOD__);
        }
        return parent::addCommand( $command );
    }
}
