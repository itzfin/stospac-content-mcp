<?php
// Run only via WP-CLI against the disposable CI installation.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'true' !== getenv( 'GITHUB_ACTIONS' ) ||
    'local' !== wp_get_environment_type() || 'stospac-ci.invalid' !== wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) ||
    'stospac-ci.invalid' !== wp_parse_url( get_option( 'siteurl' ), PHP_URL_HOST ) || 'Disposable Stospac CI' !== get_option( 'blogname' ) ) {
    throw new RuntimeException( 'Disposable CI environment required.' );
}
function stospac_test( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( 'FAIL: ' . $message );
    }
    WP_CLI::log( 'PASS: ' . $message );
}
function stospac_call( $name, $input = array() ) {
    $ability = wp_get_ability( 'stospac-content/' . $name );
    stospac_test( is_object( $ability ), 'Ability registered: ' . $name );
    return $ability->execute( $input );
}
function stospac_fixture( $status, $type = 'post', $password = '', $author = 1 ) {
    $id = wp_insert_post( array( 'post_title' => 'Synthetic CI content', 'post_content' => 'Synthetic CI body',
        'post_status' => $status, 'post_type' => $type, 'post_password' => $password, 'post_author' => $author ), true );
    stospac_test( ! is_wp_error( $id ) && (int) $id > 0, 'Synthetic fixture created' );
    return (int) $id;
}
function stospac_rpc_json( $data ) {
    if ( is_string( $data ) ) {
        $decoded = json_decode( $data, true );
        if ( is_array( $decoded ) ) return $decoded;
        foreach ( preg_split( '/\r?\n/', $data ) as $line ) {
            if ( 0 === strpos( $line, 'data:' ) ) {
                $decoded = json_decode( trim( substr( $line, 5 ) ), true );
                if ( is_array( $decoded ) && ( isset( $decoded['result'] ) || isset( $decoded['error'] ) ) ) return $decoded;
            }
        }
        return array();
    }
    if ( is_object( $data ) ) return json_decode( wp_json_encode( $data ), true ) ?: array();
    return is_array( $data ) ? $data : array();
}
function stospac_draft_count() {
    return (int) wp_count_posts( 'post' )->draft;
}
$mode = getenv( 'STOSPAC_TEST_MODE' ) ?: 'enabled';
$admin = get_user_by( 'login', 'ci-admin' );
stospac_test( $admin instanceof WP_User, 'Disposable admin exists' );
wp_set_current_user( $admin->ID );
$_SERVER['HTTPS'] = 'on';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$route = '/stospac-content/mcp';
$routes = rest_get_server()->get_routes();
if ( in_array( $mode, array( 'disabled', 'kill' ), true ) ) {
    stospac_test( ! isset( $routes[$route] ), 'Dedicated route absent while disabled' );
    stospac_test( is_wp_error( stospac_call( 'list-site-content', array( 'type' => 'post' ) ) ), 'Disabled ability denied' );
    return;
}
if ( 'empty-ip' === $mode ) {
    stospac_test( is_wp_error( stospac_call( 'list-site-content', array( 'type' => 'post' ) ) ), 'Empty IP allow-list denies access' );
    return;
}
stospac_test( isset( $routes[$route] ), 'Dedicated MCP REST route is registered' );
// Discover and verify exactly the plugin's registered abilities.
$expected = array( 'stospac-content/list-site-content', 'stospac-content/read-site-content', 'stospac-content/save-draft' );
$actual = array_filter( array_keys( wp_get_abilities() ), function ( $name ) { return 0 === strpos( $name, 'stospac-content/' ); } );
sort( $actual ); sort( $expected );
stospac_test( $actual === $expected, 'Only the three community abilities are registered' );
foreach ( $expected as $name ) {
    $a = wp_get_ability( $name );
    stospac_test( ! ( $a->get_meta()['public'] ?? false ), 'Ability is not exposed as public: ' . $name );
}
$draft = stospac_fixture( 'draft', 'post', '', $admin->ID );
$published = stospac_fixture( 'publish', 'post', '', $admin->ID );
$pending = stospac_fixture( 'pending', 'post', '', $admin->ID );
$private = stospac_fixture( 'private', 'post', '', $admin->ID );
$protected = stospac_fixture( 'draft', 'post', 'synthetic-only', $admin->ID );
$page = stospac_fixture( 'draft', 'page', '', $admin->ID );
$reader_id = wp_insert_user( array( 'user_login' => 'ci-subscriber', 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
$author_id = wp_insert_user( array( 'user_login' => 'ci-author', 'user_pass' => wp_generate_password(), 'role' => 'author' ) );
stospac_test( ! is_wp_error( $reader_id ) && ! is_wp_error( $author_id ), 'Synthetic restricted accounts created' );
wp_set_current_user( 0 );
stospac_test( is_wp_error( stospac_call( 'read-site-content', array( 'id' => $draft ) ) ), 'Unauthenticated read denied' );
wp_set_current_user( $reader_id );
stospac_test( is_wp_error( stospac_call( 'read-site-content', array( 'id' => $draft ) ) ), 'Subscriber denied by shared gate' );
wp_set_current_user( $admin->ID );
$_SERVER['HTTPS'] = 'off';
$_SERVER['SERVER_PORT'] = '80';
stospac_test( is_wp_error( stospac_call( 'list-site-content', array( 'type' => 'post' ) ) ), 'Plain HTTP denied' );
$_SERVER['HTTPS'] = 'on';
$_SERVER['REMOTE_ADDR'] = '192.0.2.5';
stospac_test( is_wp_error( stospac_call( 'list-site-content', array( 'type' => 'post' ) ) ), 'Nonmatching IP denied' );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
// Actual registered REST permission callback under anonymous / subscriber identities.
$init = function () use ( $route ) {
    $req = new WP_REST_Request( 'POST', $route );
    $req->set_header( 'Content-Type', 'application/json' );
    $req->set_header( 'Accept', 'application/json, text/event-stream' );
    $req->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
        'params' => array( 'protocolVersion' => '2025-11-25', 'capabilities' => (object) array(),
            'clientInfo' => array( 'name' => 'stospac-disposable-ci', 'version' => '1.0.0' ) ) ) ) );
    return rest_do_request( $req );
};
wp_set_current_user( 0 );
stospac_test( $init()->get_status() >= 400, 'Anonymous MCP REST initialization denied' );
wp_set_current_user( $reader_id );
stospac_test( $init()->get_status() >= 400, 'Restricted MCP REST initialization denied' );
wp_set_current_user( $admin->ID );
$resp = $init();
stospac_test( 200 === $resp->get_status(), 'Authorized MCP REST initialization succeeds' );
$raw = $resp->get_data();
$data = stospac_rpc_json( $raw );
WP_CLI::log( 'MCP initialize response shape: ' . gettype( $raw ) . '; decoded keys: ' . implode( ',', array_keys( $data ) ) );
if ( isset( $data['error']['code'] ) ) WP_CLI::log( 'MCP initialize error code: ' . (int) $data['error']['code'] );
stospac_test( is_array( $data ) && isset( $data['result'] ) && ! isset( $data['error'] ), 'MCP initialize returns JSON-RPC result' );
$headers = array_change_key_case( $resp->get_headers(), CASE_LOWER );
$session = $headers['mcp-session-id'] ?? null;
stospac_test( is_string( $session ) && '' !== $session, 'MCP session established' );
$notice = new WP_REST_Request( 'POST', $route );
$notice->set_header( 'Content-Type', 'application/json' );
$notice->set_header( 'Accept', 'application/json, text/event-stream' );
$notice->set_header( 'Mcp-Session-Id', $session );
$notice->set_header( 'MCP-Protocol-Version', '2025-11-25' );
$notice->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'method' => 'notifications/initialized' ) ) );
$notice_response = rest_do_request( $notice );
stospac_test( $notice_response->get_status() < 400, 'MCP initialized notification accepted' );
$req = new WP_REST_Request( 'POST', $route );
$req->set_header( 'Content-Type', 'application/json' );
$req->set_header( 'Accept', 'application/json, text/event-stream' );
$req->set_header( 'Mcp-Session-Id', $session );
$req->set_header( 'MCP-Protocol-Version', '2025-11-25' );
$req->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => (object) array() ) ) );
$tools = stospac_rpc_json( rest_do_request( $req )->get_data() );
stospac_test( isset( $tools['result']['tools'] ) && 3 === count( $tools['result']['tools'] ), 'MCP lists exactly three tools' );
$names = array_column( $tools['result']['tools'], 'name' );
foreach ( array( 'list-site-content', 'read-site-content', 'save-draft' ) as $suffix ) {
    stospac_test( count( array_filter( $names, function ( $name ) use ( $suffix ) { return false !== strpos( $name, $suffix ); } ) ) === 1, 'MCP tool present: ' . $suffix );
}

// Exercise the actual MCP transport tool-call path, using only disposable content.
$rpc_call = function ( $method, $params, $id ) use ( $route, $session ) {
    $request = new WP_REST_Request( 'POST', $route );
    $request->set_header( 'Content-Type', 'application/json' );
    $request->set_header( 'Accept', 'application/json, text/event-stream' );
    $request->set_header( 'Mcp-Session-Id', $session );
    $request->set_header( 'MCP-Protocol-Version', '2025-11-25' );
    $request->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params ) ) );
    return rest_do_request( $request );
};
$read_name = array_values( array_filter( $names, function ( $name ) { return false !== strpos( $name, 'read-site-content' ); } ) )[0];
$save_name = array_values( array_filter( $names, function ( $name ) { return false !== strpos( $name, 'save-draft' ); } ) )[0];
$read_response = stospac_rpc_json( $rpc_call( 'tools/call', array( 'name' => $read_name, 'arguments' => array( 'id' => $draft ) ), 3 )->get_data() );
stospac_test( isset( $read_response['result'] ) && empty( $read_response['result']['isError'] ) && ! isset( $read_response['error'] ), 'MCP read tool call succeeds' );
$before_mcp = stospac_draft_count();
$mcp_payload = array( 'type' => 'post', 'title' => 'Synthetic MCP transport draft', 'content' => '<p>Transport fixture</p>' );
$dry_response = stospac_rpc_json( $rpc_call( 'tools/call', array( 'name' => $save_name, 'arguments' => $mcp_payload ), 4 )->get_data() );
stospac_test( isset( $dry_response['result'] ) && empty( $dry_response['result']['isError'] ) && $before_mcp === stospac_draft_count(), 'MCP write without confirmation performs no write' );
$save_response = stospac_rpc_json( $rpc_call( 'tools/call', array( 'name' => $save_name, 'arguments' => $mcp_payload + array( 'confirm' => true ) ), 5 )->get_data() );
stospac_test( isset( $save_response['result'] ) && empty( $save_response['result']['isError'] ) && $before_mcp + 1 === stospac_draft_count(), 'MCP confirmed write creates one draft' );
wp_set_current_user( 0 );
stospac_test( $rpc_call( 'tools/list', (object) array(), 6 )->get_status() >= 400, 'MCP session does not bypass authentication' );
wp_set_current_user( $admin->ID );
unset( $session, $headers, $resp );

$list = stospac_call( 'list-site-content', array( 'type' => 'post', 'limit' => 100 ) );
stospac_test( ! is_wp_error( $list ) && isset( $list['items'] ), 'Authorized list works' );
$ids = array_column( $list['items'], 'id' );
stospac_test( in_array( $draft, $ids, true ) && in_array( $published, $ids, true ) && ! in_array( $private, $ids, true ) && ! in_array( $protected, $ids, true ) && ! in_array( $page, $ids, true ), 'List omits private, protected and unrelated content' );
foreach ( array( $private, $protected, 999999999 ) as $id ) {
    stospac_test( is_wp_error( stospac_call( 'read-site-content', array( 'id' => $id ) ) ), 'Unavailable content denied' );
}
stospac_test( is_wp_error( stospac_call( 'list-site-content', array( 'type' => 'invalid' ) ) ), 'Invalid type denied' );
stospac_test( is_wp_error( stospac_call( 'list-site-content', array( 'type' => 'post', 'limit' => 999 ) ) ), 'Invalid limit denied' );
$before = stospac_draft_count();
$payload = array( 'title' => 'Synthetic CI new draft', 'content' => '<p>Safe test body</p><script>synthetic</script>', 'type' => 'post' );
$r = stospac_call( 'save-draft', $payload );
stospac_test( ! is_wp_error( $r ) && ! empty( $r['dry_run'] ) && $before === stospac_draft_count(), 'Omitted confirmation is a dry run' );
$r = stospac_call( 'save-draft', $payload + array( 'confirm' => false ) );
stospac_test( ! is_wp_error( $r ) && ! empty( $r['dry_run'] ) && $before === stospac_draft_count(), 'False confirmation is a dry run' );
$r = stospac_call( 'save-draft', $payload + array( 'confirm' => 'true' ) );
stospac_test( $before === stospac_draft_count(), 'Non-boolean confirmation does not write' );
$r = stospac_call( 'save-draft', $payload + array( 'confirm' => true ) );
stospac_test( ! is_wp_error( $r ) && ! empty( $r['performed'] ) && 'draft' === get_post_status( $r['id'] ) && $before + 1 === stospac_draft_count(), 'Confirmed request creates a draft only' );
$new_id = (int) $r['id'];
stospac_test( false === strpos( get_post( $new_id )->post_content, '<script' ) && false !== strpos( get_post( $new_id )->post_content, '<p>' ), 'Disallowed HTML removed; safe markup retained' );
$read = stospac_call( 'read-site-content', array( 'id' => $new_id ) );
stospac_test( ! is_wp_error( $read ) && ! empty( $read['revision_hash'] ), 'Read returns revision hash' );
$edit = array( 'id' => $new_id, 'title' => 'Updated test draft', 'content' => '<p>New test body</p>', 'confirm' => true );
stospac_test( is_wp_error( stospac_call( 'save-draft', $edit ) ), 'Missing hash denied' );
stospac_test( is_wp_error( stospac_call( 'save-draft', $edit + array( 'revision_hash' => str_repeat( '0', 64 ) ) ) ), 'Incorrect hash denied' );
stospac_test( is_wp_error( stospac_call( 'save-draft', $edit + array( 'revision_hash' => $read['revision_hash'], 'type' => 'page' ) ) ), 'Post type change denied' );
$r = stospac_call( 'save-draft', $edit + array( 'revision_hash' => $read['revision_hash'] ) );
stospac_test( ! is_wp_error( $r ) && ! empty( $r['performed'] ) && 'draft' === get_post_status( $new_id ) && 'Updated test draft' === get_post( $new_id )->post_title, 'Fresh hash permits editing draft' );
stospac_test( is_wp_error( stospac_call( 'save-draft', $edit + array( 'revision_hash' => $read['revision_hash'] ) ) ), 'Stale hash denied after draft changed' );
foreach ( array( $published, $pending ) as $id ) {
    $p = stospac_call( 'read-site-content', array( 'id' => $id ) );
    $original = get_post_status( $id );
    $r = stospac_call( 'save-draft', array( 'id' => $id, 'title' => 'Not allowed', 'content' => 'Not allowed', 'confirm' => true, 'revision_hash' => $p['revision_hash'] ) );
    stospac_test( is_wp_error( $r ) && $original === get_post_status( $id ), 'Existing non-draft remains untouched' );
}
// Grant synthetic author gate only within this isolated WordPress install; per-object checks still apply.
$author = get_user_by( 'id', $author_id );
$author->add_cap( 'manage_options' );
wp_set_current_user( $author_id );
stospac_test( is_wp_error( stospac_call( 'read-site-content', array( 'id' => $draft ) ) ), 'Object-level permissions deny another author draft' );
stospac_test( is_wp_error( stospac_call( 'save-draft', array_replace( $payload, array( 'type' => 'page', 'confirm' => true ) ) ) ), 'Restricted account cannot create pages' );
wp_set_current_user( $admin->ID );
// Exercise retention at the configured limit without 200 external requests.
for ( $i = 0; $i < 205; $i++ ) {
    stospac_content_mcp_audit( 'synthetic-audit-fixture', array(), array( 'performed' => true ) );
}
$log = get_option( 'stospac_content_mcp_audit', array() );
stospac_test( is_array( $log ) && 200 === count( $log ), 'Audit records exist and are bounded' );
$audit_ok = true;
foreach ( $log as $entry ) {
    $audit_ok = $audit_ok && array_keys( $entry ) === array( 't', 'user', 'ability', 'status' );
}
stospac_test( $audit_ok, 'Audit contains only documented metadata' );
WP_CLI::success( 'WordPress staging checks completed.' );
