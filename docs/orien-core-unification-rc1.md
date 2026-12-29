# OrienMC core unification RC1

This branch archives the native block registrations and throwable sound fix
from the deployed Lobby-2027OG build, together with the existing stable branch.
Composer's autoload files are generated during the build, not committed.

The new canonical decorative blocks preserve Bedrock state data; they are not
complete survival implementations. In particular, beehive tile inventories,
composter interactions, propagule growth, scaffolding support and honey-block
mechanics require separate review. Do not deploy this RC across survival
servers merely because the lobby renders correctly.

The opt-in built-PHAR check is:
`php tools/orien-test-lobby-block-states.php /path/to/PocketMine-MP.phar`.

Run CI and isolated gameplay tests before deployment. Do not commit worlds,
plugins, configuration secrets, player data or PHAR binaries.
