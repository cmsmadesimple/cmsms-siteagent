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

class LogAdd extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'log-add');
        $this->setDescription('Add an entry to the admin log');
        $this->addOperand(new Operand('source', Operand::REQUIRED));
        $this->addOperand(new Operand('action', Operand::REQUIRED));
        $this->addOption(Option::Create('i', 'item-id', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('Item ID (default: -1)'));
        $this->addOption(Option::Create('u', 'user-id', GetOpt::REQUIRED_ARGUMENT)
            ->setDescription('User ID (default: 1)'));
    }

    public function handle()
    {
        $source = $this->getOperand('source')->getValue();
        $action = $this->getOperand('action')->getValue();
        $itemId = (int)($this->getOption('item-id')->getValue() ?: -1);
        $userId = (int)($this->getOption('user-id')->getValue() ?: 1);

        audit($itemId, $source, $action);

        echo "Logged: [$source] $action\n";
    }
}
