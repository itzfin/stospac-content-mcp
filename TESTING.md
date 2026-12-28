# Staging acceptance checklist

Use a disposable WordPress staging installation with synthetic posts and accounts, HTTPS, a compatible adapter and a verified backup. Do not use live customer data or production credentials.

## Checks before publishing

- [ ] Confirm PHP syntax with `php -l stospac-content-mcp.php` using every targeted PHP version.
- [ ] Activate with and without the adapter; confirm no fatal errors. Confirm supported adapter version and exact registered tools.
- [ ] Confirm that without the explicit enable constant, the dedicated endpoint does not expose abilities and direct ability execution denies requests.
- [ ] Confirm unauthenticated calls, wrong-capability accounts and non-HTTPS calls cannot discover or execute the tools.
- [ ] Confirm the emergency disable switch denies access even if enabled.
- [ ] Confirm configured matching IP succeeds, nonmatching and empty allow-lists deny; test under the site's actual proxy architecture.
- [ ] Confirm no options, user roles, installations, deletion, production publishing or source-file abilities appear.
- [ ] Compare page/post list and read results for users with different object-level editing privileges. Private, protected and unrelated content must be excluded.
- [ ] Confirm invalid IDs/types/limits and malformed JSON are rejected.
- [ ] Confirm draft creation can be performed only with appropriate permissions, and that no draft is created without literal boolean confirmation.
- [ ] Confirm editing requires a fresh matching revision hash, valid UTF-8 and appropriate permissions. Confirm omitted/false/non-boolean confirmation does not write.
- [ ] Confirm existing published and pending posts cannot be updated, and post type cannot change.
- [ ] Confirm HTML sanitization, escaped display of audit entries, and no accidental publication through active third-party hooks.
- [ ] Confirm audit retention, no credential/content/IP values in the plugin audit, and administrator-only access to the audit screen.
- [ ] Check concurrency with a second editor; ensure the client warns users about non-atomic revision checks.
- [ ] Confirm supported MCP clients can read and save drafts with documented authentication, and that clients obtain real human approval.
- [ ] Review source and dependencies independently; complete the security and licensing checklist privately.

A substantial automated subset of this plan passed on a disposable runner. See [STAGING-RESULTS.md](STAGING-RESULTS.md) for the precise scope. The remaining manual/environment-specific checks are still required before production deployment, including real client/authentication, proxy/TLS, admin UI, concurrent edits, dependency and licensing review. Do not interpret a green CI run as a guarantee of security.
