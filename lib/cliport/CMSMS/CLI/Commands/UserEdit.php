<?php
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class UserEdit extends Command
{
    public function __construct( App $app )
    {
        parent::__construct( $app, 'user-edit' );
        $this->addOperand( new Operand('user', Operand::REQUIRED ) );
        $this->addOption( Option::create('e','email', GetOpt::REQUIRED_ARGUMENT )->setDescription('Set the account email address. use - to erase.') );
        $this->addOption( Option::create('f','firstname', GetOpt::REQUIRED_ARGUMENT )->setDescription('Set the account first name. use - to erase.') );
        $this->addOption( Option::create('l','lastname', GetOpt::REQUIRED_ARGUMENT )->setDescription('Set the account last name. use - to erase') );
        $this->addOption( Option::create('u','username', GetOpt::REQUIRED_ARGUMENT )->setDescription('Adjust the account username') );
        $this->addOption( Option::create('p','password', GetOpt::REQUIRED_ARGUMENT )->setDescription('Adjust the account password') );
    }

    public function getShortDescription() { return 'Edit details for a specific admin account'; }

    public function getLongDescription() { return <<<'EOT'
Modify details for a specific admin account.
This command can be used to adjust the email address associated with an account, and/or optionally to change the username of the account';
EOT;
    }

    public function handle()
    {
        $username = $this->getOperand('user')->getValue();
        if( !$username ) throw new \RuntimeException("Please specify a valid username for the user-activate command.");

        $o_email = $this->getOption('email')->getValue();
        $o_firstname = $this->getOption('firstname')->getValue();
        $o_lastname = $this->getOption('lastname')->getValue();
        $o_username = $this->getOption('username')->getValue();
        $o_password = $this->getOption('password')->getValue();
        if( !$o_email && !$o_firstname && !$o_lastname && !$o_username && !$o_password ) {
            throw new \RuntimeException('Please specify at least one of the --username, --password, --firstname, --lastname or --email options');
        }

        $ops = \UserOperations::get_instance();
        $user = $ops->LoadUserByUsername( $username, '', false );
        if( !$user ) throw new \RuntimeException("User $username not found");

        if( $o_firstname ) {
            if( $o_firstname == '-' ) $o_firstname = null;
            $user->firstname = $o_firstname;
        }
        if( $o_lastname ) {
            if( $o_lastname == '-' ) $o_lastname = null;
            $user->lastname = $o_lastname;
        }
        if( $o_username && $o_username != $user->username ) {
            // check to make sure that this username is not already taken.
            $user2 = $ops->LoadUserByUsername( $o_username, '', false );
            if( $user2 ) throw new \RuntimeException("Username $o_username is already taken");
            $user->username = $o_username;
        }
        if( $o_email ) {
            if( $o_email == '-' ) $o_email = null;
            if( $o_email && !filter_var( $o_email, FILTER_VALIDATE_EMAIL ) ) throw new \RuntimeException("$o_email is not a valid email address");
            $user->email = $o_email;
        }
        if( $o_password ) $user->SetPassword( $o_password );
        $user->Save();
    }
}