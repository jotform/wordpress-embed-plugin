<?php
/**
 * Run with php tests/connection-storage.php. All options and credentials are local to this process.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

// Match WordPress core on PHP builds without the native Sodium extension.
if (!function_exists('sodium_crypto_secretbox')) {
    $compat = dirname(__DIR__, 4) . '/wp-includes/sodium_compat/autoload.php';
    if (!is_file($compat)) {
        throw new RuntimeException('Use PHP with Sodium or run inside a WordPress plugin directory.');
    }
    require_once $compat;
}

define('ABSPATH', __DIR__ . '/');
require_once dirname(__DIR__) . '/includes/class-jotform-embed-token-store.php';

$options = array();
$failWrite = false;
$salt = random_bytes(32);

class WP_Error {
    public $code;

    public function __construct($code) {
        $this->code = $code;
    }
}

function wp_salt($scheme) {
    return $GLOBALS['salt'] . $scheme;
}

function get_option($name, $default = false) {
    return $GLOBALS['options'][$name] ?? $default;
}

function update_option($name, $value, $autoload) {
    if ($GLOBALS['failWrite']) {
        return false;
    }
    check($autoload === false, 'Credentials should not autoload.');
    $GLOBALS['options'][$name] = $value;
    return true;
}

function delete_option($name) {
    unset($GLOBALS['options'][$name]);
    return true;
}

function maybe_serialize($value) {
    return serialize($value);
}

function wp_cache_delete($name, $group) {}

$wpdb = new class {
    public $options = 'test_options';
    public $beforeUpdate;

    public function update($table, $data, $where) {
        if ($this->beforeUpdate) {
            call_user_func($this->beforeUpdate);
        }
        $name = $where['option_name'];
        if (maybe_serialize(get_option($name)) !== $where['option_value']) {
            return 0;
        }
        $updated = get_option($name);
        $updated['needsReconnect'] = true;
        check($data['option_value'] === maybe_serialize($updated), 'Only reconnect status may change.');
        $GLOBALS['options'][$name] = $updated;
        return 1;
    }
};

function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$store = Jotform_Embed_Token_Store::class;
$first = array('host' => 'forms.example.com', 'server' => 'enterprise', 'username' => 'first', 'needsReconnect' => false);
$second = array('host' => 'www.jotform.com', 'server' => 'us', 'username' => 'second', 'needsReconnect' => false);
$firstKey = bin2hex(random_bytes(24));
$secondKey = bin2hex(random_bytes(24));

$options[$store::CONNECTION_OPTION] = $first;
$options[$store::API_KEY_OPTION] = 'old standalone key';
check($store::getConnection()['needsReconnect'], 'Split records require reconnection.');
check($store::getCredentials()->code === 'jotform_needs_reconnect', 'Do not send an unpaired key.');

check($store::saveConnection($first, $firstKey), 'Initial save failed.');
check(!isset($options[$store::API_KEY_OPTION]), 'The standalone option should be removed.');
check(strpos(serialize($options), $firstKey) === false, 'Key was stored in plaintext.');
check($store::getConnection() === $first, 'Metadata should exclude the ciphertext.');
$original = $store::getCredentials();
check($original['host'] === $first['host'] && $original['apiKey'] === $firstKey, 'Incorrect credentials.');

$failWrite = true;
check(!$store::saveConnection($second, $secondKey), 'A failed write must report failure.');
check($store::getCredentials() === $original, 'A failed switch must preserve both previous credentials.');
$failWrite = false;

$firstRecord = get_option($store::CONNECTION_OPTION);
foreach (array('host', 'server', 'username') as $field) {
    $options[$store::CONNECTION_OPTION] = $firstRecord;
    $options[$store::CONNECTION_OPTION][$field] = $second[$field];
    check($store::getCredentials()->code === 'jotform_needs_reconnect', 'Mismatched ' . $field . ' was accepted.');
}
$options[$store::CONNECTION_OPTION] = $firstRecord;

$wpdb->beforeUpdate = function () use ($store, $second, $secondKey) {
    check($store::saveConnection($second, $secondKey), 'Concurrent account switch failed.');
};
$store::markNeedsReconnect($original['connectionId']);
$wpdb->beforeUpdate = null;
$store::markNeedsReconnect($original['connectionId']);
$current = $store::getCredentials();
check($current['host'] === $second['host'] && $current['apiKey'] === $secondKey, 'Late rejection replaced the new account.');
$store::markNeedsReconnect($current['connectionId']);
check($store::getConnection()['needsReconnect'], 'Current account rejection was ignored.');
check($store::getCredentials()->code === 'jotform_needs_reconnect', 'Revoked key was returned.');

echo "Connection storage checks passed.\n";
