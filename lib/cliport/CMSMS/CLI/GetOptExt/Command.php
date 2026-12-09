<?php
namespace CMSMS\CLI\GetOptExt;
use \CMSMS\CLI\App;

abstract class Command extends \GetOpt\Command
{
    private $_app;
    private $_requires_cmsms;

    public function __construct( App $app, $name = null, $requires_cmsms = true )
    {
        $this->_app = $app;
        if( !$name ) $name = $this->getName();
        if( !$name ) {
            // automatically try to build a command name
            $name = strtolower(basename(str_replace('\\','/',get_class($this))));
            if( substr($name, strlen('command') * -1 ) == 'command' ) {
                $name = substr($name,0,-7);
            }
        }
        parent::__construct( $name, [ $this, 'handle'] );
        if( ($txt = $this->getLongDescription()) ) {
            $this->setDescription( $txt );
        }
        if( ($txt = $this->getShortDescription()) ) $this->setShortDescription( $txt );

        $this->_requires_cmsms = $requires_cmsms;
        if( $requires_cmsms ) $app->connect_to_cmsms();
    }

    protected function getLongDescription() {}

    protected function getApp()
    {
        return $this->_app;
    }

    protected function getDb()
    {
        return \CmsApp::get_instance()->GetDb();
    }

    final public function requiresCmsms()
    {
        return $this->_requires_cmsms;
    }

    abstract public function handle();
}
