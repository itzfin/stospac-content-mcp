# Changelog

## 0.1.0-rc.1 (release candidate)

- Initial community release candidate derived from Stospac Admin Abilities for MCP 1.3.0.
- New plugin name, namespace, configuration keys and audit option; no migration of private installations.
- Limited the tool surface to listing and reading editable content and creating/updating drafts.
- Kept and tightened the original capability, IP, kill-switch, confirmation and audit controls; made HTTPS and explicit enablement mandatory.
- Added per-object authorization, content-type/status restrictions, sanitization and advisory draft revision checking.
- Removed broad administrative, user, plugin, settings, deletion, publication and executable-file abilities from this edition.
- Included GPL licensing, documentation and a staging test plan.

Automated WordPress/MCP staging tests passed for WordPress 6.9, PHP 8.5.4, and MCP Adapter 0.7.4. No production deployment or independent security audit has been performed.
