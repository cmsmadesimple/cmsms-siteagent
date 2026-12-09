<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
if (!defined('CMS_VERSION')) exit;
/** CMSCLI application object for in-process use: CMSMS is already loaded, so the root is known. Load through SiteAgentCliRuntime::ensure(). */
final class SiteAgentCliApp extends \CMSMS\CLI\App
{
    public function get_cms_root() { return CMS_ROOT_PATH; }
}
