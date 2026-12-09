<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \GetOpt\Operand;

class MailTest extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'mail-test');
        $this->setDescription('Send a test email');
        $this->addOperand(Operand::create('email', Operand::REQUIRED));
        $this->addOption(Option::Create('s', 'subject', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Custom subject line'));
        $this->addOption(Option::Create('B', 'body', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Custom body text'));
    }

    public function handle()
    {
        $email = $this->getOperand('email')->getValue();
        $subject = $this->getOption('subject')->getValue() ?: 'cmscli test email';
        $body = $this->getOption('body')->getValue()
            ?: 'This is a test email sent via cmscli.';

        $mailer_mod = \cms_utils::get_module('CMSMailer');
        if (!$mailer_mod) {
            throw new \RuntimeException("cms_mailer module is not available");
        }

        $mailer = new \cms_mailer();
        $mailer->AddAddress($email);
        $mailer->SetSubject($subject);
        $mailer->SetBody($body);

        if (!$mailer->Send()) {
            throw new \RuntimeException($mailer->GetErrorInfo());
        }

        echo "Test email sent to $email\n";
    }
}
