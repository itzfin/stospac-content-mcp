# Stospac Content MCP

**0.1.0-rc.1 — experimental release candidate; not recommended for production.**

Stospac Content MCP is a small, GPL-licensed WordPress plugin that lets an authorized website owner review pages and posts and prepare drafts through AI assistants compatible with the WordPress MCP Adapter. It originated from an AI-assisted WordPress administration integration used by the maintainer and privately made available to customers.

This community edition deliberately focuses on content workflows. It is not a full-admin integration and is not a drop-in update for the private Stospac Admin Abilities for MCP 1.3.0 plugin. It does not provide arbitrary settings access, plugin installation, user-role changes, source-file access or editing, publishing, deletion, or core updates.

## What it does

- List editable pages and posts.
- Read permitted content and return a revision hash.
- Create new drafts and make confirmed edits to existing drafts.
- Keep a rolling audit trail of authorized ability calls (up to 200 records).

Access is disabled by default. The plugin requires HTTPS, authenticated WordPress access, a configured site-wide capability (administrator capability by default) and object-level permissions. An optional exact IP allow-list and a separate emergency kill switch provide additional protection. Confirmation is a tool input, not independently verified human consent.

## Requirements

- WordPress 6.9+ with the Abilities API, as declared by the original code.
- PHP 7.4+ language-level target; use a currently supported PHP version in production.
- The [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter), with a compatible HTTP transport and custom transport permission callback.
- HTTPS and an authenticated MCP client on a staging site you control.

Automated disposable staging tests passed with WordPress 6.9, PHP 8.5.4 and MCP Adapter 0.7.4. See [STAGING-RESULTS.md](STAGING-RESULTS.md) for evidence and limits. Other versions and real hosted/client deployments remain unverified. No claim of endorsement by WordPress, Anthropic or OpenAI is made.

## Installation on staging

1. Back up your staging site. Confirm the WordPress MCP Adapter and Abilities API are active.
2. Place this folder in the staging site's WordPress plugins directory, or zip this folder and upload it using the normal plugin installer.
3. Activate Stospac Content MCP. It remains disabled unless explicitly enabled.
4. Review [SECURITY.md](SECURITY.md) and the [staging test plan](TESTING.md). If all pre-enable checks pass, a site administrator may add the following configuration to staging's `wp-config.php`:

   ```php
   define( 'STOSPAC_CONTENT_MCP_ENABLED', true );
   ```

5. In WordPress, open Tools → Stospac Content MCP. Use the displayed endpoint with a supported MCP client configured using the adapter's documented authentication. Do not paste credentials into chats, commit them, or share them in issue reports.
6. Complete the staging tests before relying on the plugin. Review generated drafts in WordPress before publishing manually.

For all setup details specific to the adapter, consult its [documentation](https://github.com/WordPress/mcp-adapter/tree/trunk/docs). Do not expose a staging or production admin endpoint anonymously.

### Optional configuration

- `STOSPAC_CONTENT_MCP_DISABLED`: set to boolean true to disable the server and deny calls even when enabled.
- `STOSPAC_CONTENT_MCP_GATE_CAP`: defaults to `manage_options`. Configure only after evaluating the risk and confirming the account's exact capabilities. Empty values are rejected.
- `STOSPAC_CONTENT_MCP_ALLOW_IPS`: optional comma-separated exact IP addresses, using the web server's REMOTE_ADDR. An empty configured list denies access. Behind a proxy this is not necessarily the user's IP; verify your architecture.

HTTPS is mandatory. The plugin does not trust forwarding headers directly. After enabling, use the most restricted compatible WordPress account and authentication credential possible. Never change the original private plugin's configuration to enable the community edition.

## Workflow

Ask your authorized MCP client to review a post and prepare a draft. The client should request human approval before calling the write ability with confirmation. Changes to an existing draft require the revision hash returned by a fresh read. This reduces stale edits but is not an atomic concurrency guarantee. Only drafts can be written; publication remains a manual WordPress action.

## Privacy

The plugin sends content to the MCP client when requested, subject to the client's own data-handling policies. Avoid sending sensitive material. The rolling WordPress audit option stores timestamp, authenticated WordPress user ID, ability and outcome; it does not intentionally store content, credentials, or client IPs. WordPress, the adapter, hosting infrastructure and AI provider may keep their own logs. The audit trail is diagnostic, not tamper-proof or guaranteed to retain concurrent events.

## Contributing

Before opening a pull request, discuss the proposed change, include a test plan, and confirm that you have rights to contribute it under GPL-2.0-or-later. Do not submit customer data or real credentials. Do not remove security checks or introduce arbitrary settings, executable file access or privilege-management capabilities.

## License

GPL-2.0-or-later; see [LICENSE](LICENSE) for the full GPL version 2 text. The source declares the later-version option. Before publishing, the maintainer should confirm ownership and any third-party notices. No third-party dependencies are bundled in this archive.
