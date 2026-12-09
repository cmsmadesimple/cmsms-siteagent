Ported cmscli runtime, used when cmscli.phar is not installed.
GetOpt/      ulrichsg/getopt-php v4.0.4 (MIT, see GetOpt/LICENSE), copied from cmscli vendor/ (one change, see below).
CMSMS/CLI/   cmscli src (GPL-2.0-or-later) copied unchanged, except App.php (CLI-only methods removed).
Not copied: cmscli built-in commands (src/Commands) and the help template.
Changes to copied files: GetOpt/src/Help.php no longer shells out to 'tput cols' to find the screen width (it falls back to 90 columns). SiteAgent never prints help.
Not copied: CMSMS/CLI/Utils.php (a URL probe used only by cmscli built-ins).
