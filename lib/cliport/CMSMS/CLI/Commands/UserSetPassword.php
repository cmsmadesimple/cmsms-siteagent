<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserSetPassword extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-password' );
        $this->addOperand( new Operand('user', Operand::REQUIRED ) );
        $this->addOperand( new Operand('password', Operand::REQUIRED ) );
    }

    public function getShortDescription()
    {
        return 'Adjust the password of an admin user';
    }

    public function getLongDescription()
    {
        return <<<'EOT'
This command can be used to adjust the password of anny admin user.  It does not return any output.
EOT;
    }

    public function handle()
    {
        $username = $this->getOperand('user')->getValue();
        $password = $this->getOperand('password')->getValue();
        if( !$username || !$password ) {
            throw new \RuntimeException("Please specify a valid username and password for the user-password command.");
        }

        $ops = \UserOperations::get_instance();
        $user = $ops->LoadUserByUsername( $username, '', false );
        if( !$user ) throw new \RuntimeException("User $username not found");

        $user->SetPassword( $password );
        $user->Save();
    }
}