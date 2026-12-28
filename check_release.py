"""Static release sanity checks; not a substitute for PHP or integration tests."""
from pathlib import Path
import re
source = (Path(__file__).parent / "stospac-content-mcp.php").read_text(encoding="utf-8")
allowed = {"list-site-content", "read-site-content", "save-draft"}
assert set(re.findall(r"\$reg\( '([^']+)'", source)) == allowed
assert set(re.findall(r"'stospac-content/([^']+)'", source)) == allowed
for forbidden in ("file_get_contents(", "file_put_contents(", "proc_open(", "activate_plugin(", "wp_trash_post(", "set_role(", "Core_Upgrader", "Plugin_Upgrader"):
    assert forbidden not in source, forbidden
for expected in ("GPL-2.0-or-later", "is_user_logged_in()", "is_ssl()", "STOSPAC_CONTENT_MCP_DISABLED",
                 "STOSPAC_CONTENT_MCP_ENABLED", "STOSPAC_CONTENT_MCP_ALLOW_IPS", "current_user_can( 'edit_post'",
                 "current_user_can( $post_type->cap->create_posts )", "true !== ( $input['confirm'] ?? false )",
                 "'post_status' => 'draft'", "hash_equals(", "wp_kses_post(", "stospac_content_mcp_audit"):
    assert expected in source, expected
# Delimiter balance outside quoted strings and comments (not full PHP syntax validation).
tokens = re.compile(r"//[^\n]*|/\*[\s\S]*?\*/|'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\"|[(){}\[\]]")
stack = []
pairs = {")":"(", "}":"{", "]":"["}
for token in tokens.findall(source):
    if token in "({[" and len(token) == 1:
        stack.append(token)
    elif token in pairs:
        assert stack and stack.pop() == pairs[token], token
assert not stack, stack
assert not re.search(r'BEGIN [A-Z ]*PRIVATE KEY|sk-[A-Za-z0-9_-]{20,}|ghp_[A-Za-z0-9]{20,}|AKIA[A-Z0-9]{16}', source)
assert (Path(__file__).parent / "LICENSE").stat().st_size > 17000
print("PASS: ability scope, expected control markers, delimiter balance, basic secret-pattern scan, license presence.")
print("NOT TESTED: PHP syntax/runtime, WordPress, MCP authentication, integration, actual authorization behavior.")
