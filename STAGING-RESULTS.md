# Disposable staging results — 0.1.0-rc.1

**Date:** 28 December 2026. **Result:** automated suite passed.

- [Passing GitHub Actions run](https://github.com/itzfin/stospac-content-mcp/actions/runs/52233381600)
- Tested source commit: `620d4e80c0745c2a53175a54eb3eae0ecec831eb`.
- WordPress: 6.9; PHP: 8.5.4; MCP Adapter: 0.7.4.
- Disposable GitHub-hosted runner, local test MySQL service, synthetic users and content; no production sites or customer data.
- 93 PASS assertion messages (includes repeated ability-registration and fixture assertions), successful PHP lint on both PHP files, completed workflow with success.

## Verified in this environment

- Plugin activation, ability registration, dedicated REST route and exactly three scoped tools.
- Explicit enablement, emergency disable, HTTPS flag, empty/nonmatching IP allow-list and user/capability checks.
- Anonymous and restricted-user denial at ability execution and MCP REST initialization.
- MCP JSON-RPC initialization, session establishment, tool discovery, authenticated read and confirmed draft creation through the registered REST dispatcher. Session alone did not bypass login.
- Private, password-protected and unrelated content excluded; object and post-type-specific capabilities enforced.
- Missing, false and non-boolean confirmation did not write. Confirmed requests created drafts only. Existing draft updates required a matching fresh revision hash.
- Incorrect, missing and stale hashes and attempted type/status changes were refused; HTML sanitized.
- Audit metadata limited to documented fields and retention tested at 200 records.

## Not verified

- A real remote HTTPS network connection, actual WordPress authentication credential exchange or third-party Claude/ChatGPT client session. REST requests exercised the live WordPress dispatcher in-process with synthetic WordPress identities and a simulated HTTPS flag.
- PHP 7.4, other supported PHP or WordPress versions, other MCP Adapter releases, multisite, hosting-specific proxies, or other plugin/theme combinations.
- All browser-admin UI interactions, concurrent-editor races, independent penetration testing or a supply-chain and legal ownership audit.

This is a functional smoke/integration test, not a security certification. The candidate is intended for staging/public source review, not unattended production. The maintainer must still establish licensing rights, review operational security in their own environment, and arrange independent review before a stable production release.
