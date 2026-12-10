# SiteAgent

SiteAgent lets a local MCP client work with this CMS Made Simple site. The client connects to the HTTPS endpoint `siteagent/mcp` and signs in through OAuth (authorization code with PKCE, bearer tokens).

## Setup

1. Grant the group **Use SiteAgent** to users who may connect. Grant **Manage SiteAgent Commands** to users who choose the commands that the site offers.
2. Open Site Admin > Site Agent. On the Connection tab, the signed-in user starts or approves a connection and sets its duration in hours (1 to 720, default 24). Disconnect ends the connection.
3. On the MCP commands tab, select the commands and tools that agents may call.

## How access works

- Each call runs with the connected user's current CMSMS permissions. Enabling a command never grants a permission.
- Logging out of CMSMS does not end a connection. It lasts until it expires or is disconnected.
- Connecting again replaces the user's previous grant for this site.

## Commands and tools

- Pages tools list, read, create and edit standard pages (titles and body text). Site name tools read and update the site name.
- Callable CMSCLI commands run through the bundled CMSCLI adapter. The adapter checks permissions and arguments for each command.
- Database backups are created as private, prefix-scoped SQL files on the server. They are not sent over MCP.
- Deployment operations use a site-specific manifest that the site maintainer deploys.

## Automatic command discovery

SiteAgent does not name or depend on any other module, and it does not need cmscli. It scans installed and active modules that report the `clicommands` capability and reads the command classes each module returns from `get_cli_commands()`, the same convention cmscli uses. If a module is not installed or active, nothing is exposed for it.

Discovery runs on the ported cmscli runtime in `lib/cliport/` (the getopt-php library, the cmscli command base classes and the cmscli built-in commands SiteAgent can run). It works without cmscli. When `cmscli.phar` is installed, SiteAgent uses the real classes instead, and the same built-in commands are offered either way. Built-in commands that SiteAgent does not expose (for example `content-*`, `db-import`, `db-reset`) are not included. Each discovered command declares its own options and operands, and SiteAgent builds the tool schema and parses arguments from those declarations, exactly as cmscli does. Nothing is described in SiteAgent data.

Commands carry no permission metadata, so an administrator's selection is the approval. On the MCP commands tab, each module's commands are listed under the module name and are off until ticked. The selection is checked on every call, on the server, and a command that is not ticked, or whose module is not installed and active, cannot be run even if its name is sent directly. The connected account must still be a valid, authenticated CMSMS administrator user through OAuth. No per-command CMSMS permission check is applied to discovered commands. Names that contain `delete`, `remove` or `del` are labelled destructive in the tab only. A command name that matches a built-in name, or one already taken by another module, is not offered. Arguments are passed to the command as an argument array and are never part of a shell command.

## Tests

- `php tests/cli-contracts.php`, `php tests/discovery-contracts.php` and `php tests/deployment-contracts.php` run from the module directory on the CLI.
- `tests/e2e.py` exercises the live site through an admin session. It needs a running site and admin login.

## License

GNU General Public License, version 2 or later. See `../LICENSE`.
