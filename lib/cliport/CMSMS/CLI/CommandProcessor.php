<?php
namespace CMSMS\CLI;
use \CMSMS\CLI\GetOptExt\GetOpt;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;;

trait CommandProcessor
{
    private $_getopt;

    public function initProcessor()
    {
        $this->_getopt = new GetOpt();
        $this->_getopt->getHelp()->setCommandsTemplate(__DIR__.'/resources/commands.php');
    }

    protected function load_commands() {}

    protected function add_option( Option $option )
    {
        $this->_getopt->addOption( $option );
    }

    protected function add_command( Command $cmd )
    {
        $this->_getopt->addCommand( $cmd );
    }

    protected function get_script_name()
    {
        return $this->_getopt->get(GetOpt::SETTING_SCRIPT_NAME);
    }

    protected function process( $arguments = null )
    {
        return $this->_getopt->process( $arguments );
    }

    protected function get_option( $name, $object = false )
    {
        return $this->_getopt->getOption( $name, $object );
    }

    protected function get_operands()
    {
        return $this->_getopt->getOperands();
    }

    protected function get_command( $name = null )
    {
        return $this->_getopt->getCommand( $name );
    }

    protected function get_help_text()
    {
        return $this->_getopt->getHelpText();
    }

} // class