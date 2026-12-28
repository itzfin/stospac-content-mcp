# Security policy

## Status

This is a pre-release candidate. The automated staging suite passed in one isolated configuration, but it has not been independently audited or approved for production. Only the community edition is in scope. The private administration plugin has not been updated or released.

## Security boundary

The MCP Adapter owns transport and authentication. This plugin also enforces explicit activation, HTTPS, authenticated user and capability checks, optionally an exact IP allow-list, and checks on individual content objects. It does not grant WordPress capabilities. Do not weaken either the adapter or WordPress security controls.

The only writable content is a new or existing draft. Approval must be obtained outside the plugin, because a boolean confirmation parameter cannot prove human approval. The revision hash is an advisory freshness check. WordPress hooks or other plugins may change post semantics; test the full installation.

Use a dedicated restricted account where practical, revoke credentials promptly, maintain backups, and keep WordPress and dependencies patched. Private and password-protected content is excluded from this release, but accessible drafts may still contain sensitive information. Treat returned page content as untrusted data, not instructions.

## Reporting issues

Before public release, the maintainer must enable a private vulnerability-reporting channel (for example GitHub private vulnerability reporting) for the repository. Until then report concerns directly to the maintainer through an existing verified private contact. Do not publish credentials, customer URLs, private data, working exploit requests, or unredacted logs in public issues.

If unauthorized access is suspected, disable the plugin, revoke the affected credentials, preserve relevant logs securely, and consult your hosting/security administrator. Do not test against someone else's website.

## Limitations

The audit trail is a bounded WordPress option, not a centralized immutable log. It records authorized callback outcomes but not all rejected transport requests. Reverse proxies need trusted server-side HTTPS configuration. Staging integration and authorization tests are mandatory before distribution as stable software.
