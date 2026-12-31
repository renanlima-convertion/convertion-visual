<?php
/**
 * Atualizações assinadas do Convertion Visual. Não acessa o GitHub no front-end.
 */
defined('ABSPATH') || exit;

const CVX_UPDATE_REPOSITORY = 'renanlima-convertion/convertion-visual';
const CVX_UPDATE_URI = 'https://github.com/' . CVX_UPDATE_REPOSITORY;
const CVX_UPDATE_PLUGIN = 'convertion-editor-visual/convertion-editor-visual.php';
const CVX_UPDATE_SLUG = 'convertion-editor-visual';
const CVX_UPDATE_CACHE = 'cvx_signed_release_v1';
const CVX_UPDATE_SENTINEL = 'https://convertion-update.invalid/plugin/';
const CVX_UPDATE_MAX_MANIFEST = 8192;
const CVX_UPDATE_MAX_PACKAGE = 32 * 1024 * 1024;
const CVX_UPDATE_HOSTS = ['github.com', 'release-assets.githubusercontent.com', 'objects.githubusercontent.com', 'github-releases.githubusercontent.com'];

/** Lê somente uma chave pública Ed25519 de 32 bytes, definida no wp-config.php. */
function cvx_update_public_key(): ?string {
    if (!defined('CVX_UPDATE_PUBLIC_KEY') || !is_string(CVX_UPDATE_PUBLIC_KEY)
        || !function_exists('sodium_crypto_sign_verify_detached')) return null;
    $key = base64_decode(CVX_UPDATE_PUBLIC_KEY, true);
    return $key !== false && strlen($key) === 32 && base64_encode($key) === CVX_UPDATE_PUBLIC_KEY ? $key : null;
}

/** A versão estável aceita não tem sufixos, números negativos ou zeros à esquerda. */
function cvx_update_version($value, bool $require_patch = true): bool {
    if (!is_string($value) || strlen($value) > 32) return false;
    return preg_match($require_patch
        ? '/^(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})$/D'
        : '/^(0|[1-9][0-9]{0,8})\.(0|[1-9][0-9]{0,8})(\.(0|[1-9][0-9]{0,8}))?$/D', $value) === 1;
}

/** URL esperada do ZIP anexado deliberadamente a uma release, jamais do Source code. */
function cvx_update_package_url(string $version): string {
    return CVX_UPDATE_URI . '/releases/download/v' . $version . '/convertion-visual-' . $version . '.zip';
}

/** Autentica bytes exatos e valida todos os metadados antes de usá-los. Sem fallback. */
function cvx_update_validate(string $raw, string $encoded_signature, string $key, string $installed, string $wp, string $php): ?array {
    if ($raw === '' || strlen($raw) > CVX_UPDATE_MAX_MANIFEST || strlen($encoded_signature) > 256
        || strlen($key) !== 32 || !function_exists('sodium_crypto_sign_verify_detached')) return null;
    $signature = base64_decode(trim($encoded_signature), true);
    if ($signature === false || strlen($signature) !== 64 || base64_encode($signature) !== trim($encoded_signature)) return null;
    try {
        if (!sodium_crypto_sign_verify_detached($signature, $raw, $key)) return null;
    } catch (Throwable $error) {
        // O polyfill do WordPress pode lançar exceção para pontos/chaves inválidos.
        return null;
    }
    $m = json_decode($raw, true, 8);
    if (!is_array($m) || count($m) !== 7 || ($m['schema'] ?? null) !== 1
        || ($m['repository'] ?? null) !== CVX_UPDATE_REPOSITORY
        || !cvx_update_version($m['version'] ?? null)
        || !cvx_update_version($m['requires_wp'] ?? null, false)
        || !cvx_update_version($m['requires_php'] ?? null, false)
        || ($m['package'] ?? null) !== cvx_update_package_url($m['version'])
        || !is_string($m['sha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $m['sha256'])) return null;
    if (!version_compare($m['version'], $installed, '>')
        || !version_compare($wp, $m['requires_wp'], '>=')
        || !version_compare($php, $m['requires_php'], '>=')) return null;
    return $m;
}

/** Aceita HTTPS exclusivamente nos hosts de entrega de assets do GitHub. */
function cvx_update_http_url(string $url): bool {
    $p = wp_parse_url($url);
    return is_array($p) && ($p['scheme'] ?? '') === 'https'
        && in_array($p['host'] ?? '', CVX_UPDATE_HOSTS, true)
        && !isset($p['user']) && !isset($p['pass'])
        && (!isset($p['port']) || $p['port'] === 443) && !isset($p['fragment']);
}

/**
 * Obtém um recurso limitado. Segue no máximo 4 redirecionamentos HTTPS validados.
 * Quando há arquivo temporário, usa streaming; não armazena o ZIP na memória.
 */
function cvx_update_request(string $url, int $limit, ?string $file = null) {
    for ($hop = 0; $hop <= 4; $hop++) {
        if (!cvx_update_http_url($url)) return new WP_Error('cvx_update_url', 'Destino de atualização não autorizado.');
        $options = [
            'timeout' => $file === null ? 10 : 60, 'redirection' => 0, 'sslverify' => true,
            'limit_response_size' => $limit + 1,
            'headers' => ['Accept' => 'application/octet-stream'],
            'user-agent' => 'Convertion Visual update checker'
        ];
        if ($file !== null) {
            $options['stream'] = true;
            $options['filename'] = $file;
        }
        $response = wp_safe_remote_get($url, $options);
        if (is_wp_error($response)) return $response;
        $code = (int)wp_remote_retrieve_response_code($response);
        if (in_array($code, [301, 302, 303, 307, 308], true)) {
            $location = wp_remote_retrieve_header($response, 'location');
            if (!is_string($location) || $location === '') break;
            $url = $location;
            continue;
        }
        if ($code !== 200) break;
        if ($file !== null) {
            clearstatcache(true, $file);
            $size = filesize($file);
            return $size !== false && $size > 0 && $size <= $limit ? $file : new WP_Error('cvx_update_size', 'ZIP fora do limite de tamanho.');
        }
        $body = wp_remote_retrieve_body($response);
        return is_string($body) && strlen($body) <= $limit ? $body : new WP_Error('cvx_update_size', 'Metadados de atualização fora do limite.');
    }
    return new WP_Error('cvx_update_http', 'Não foi possível obter a atualização assinada.');
}

/** Cacheia só bytes e assinatura; nunca confia em um objeto já validado no banco. */
function cvx_update_fetch(?string $version = null): ?array {
    $key = cvx_update_public_key();
    if ($key === null || ($version !== null && !cvx_update_version($version))) return null;
    $cache_key = CVX_UPDATE_CACHE . '_' . substr(hash('sha256', $key), 0, 16);
    $cached = $version === null ? get_site_transient($cache_key) : false;
    if ($cached === 'failed') return null;
    if (!is_array($cached) || !is_string($cached['raw'] ?? null) || !is_string($cached['sig'] ?? null)) {
        $base = CVX_UPDATE_URI . ($version === null ? '/releases/latest/download/' : '/releases/download/v' . $version . '/');
        $raw = cvx_update_request($base . 'update.json', CVX_UPDATE_MAX_MANIFEST);
        $sig = cvx_update_request($base . 'update.sig', 256);
        if (is_wp_error($raw) || is_wp_error($sig)) {
            if ($version === null) set_site_transient($cache_key, 'failed', 300);
            return null;
        }
        $cached = ['raw' => $raw, 'sig' => $sig];
    }
    $manifest = cvx_update_validate($cached['raw'], $cached['sig'], $key, CVX_VERSION, get_bloginfo('version'), PHP_VERSION);
    if ($version === null) {
        if ($manifest === null) set_site_transient($cache_key, 'failed', 300);
        else if (get_site_transient($cache_key) === false) set_site_transient($cache_key, $cached, 3600);
    }
    return $manifest !== null && ($version === null || $manifest['version'] === $version) ? $manifest : null;
}

/**
 * WordPress cuida do agendamento, da tela de atualizações e da preferência do usuário.
 * O URL reservado não funciona sem o verificador ativo; protege também cache antigo após desativação.
 */
function cvx_update_offer($update, array $plugin_data, string $plugin_file, array $locales) {
    if ($plugin_file !== CVX_UPDATE_PLUGIN || plugin_basename(__DIR__ . '/convertion-editor-visual.php') !== CVX_UPDATE_PLUGIN) return $update;
    if (($plugin_data['UpdateURI'] ?? '') !== CVX_UPDATE_URI) return false;
    $m = cvx_update_fetch();
    if ($m === null) return false;
    return [
        'id' => CVX_UPDATE_URI, 'slug' => CVX_UPDATE_SLUG, 'plugin' => CVX_UPDATE_PLUGIN,
        'version' => $m['version'], 'url' => CVX_UPDATE_URI . '/releases/tag/v' . $m['version'],
        'package' => CVX_UPDATE_SENTINEL . 'v' . $m['version'],
        'requires' => $m['requires_wp'], 'requires_php' => $m['requires_php']
    ];
}

/**
 * Antes de descompactar, exige manifest da versão solicitada, assinatura e hash do ZIP local.
 * Devolve arquivo temporário validado ao WordPress para sua instalação nativa.
 */
function cvx_update_download($reply, string $package, $upgrader, array $hook_extra) {
    if (($hook_extra['plugin'] ?? '') !== CVX_UPDATE_PLUGIN || ($hook_extra['type'] ?? '') !== 'plugin'
        || ($hook_extra['action'] ?? '') !== 'update') return $reply;
    if (is_wp_error($reply)) return $reply;
    if ($reply !== false || !str_starts_with($package, CVX_UPDATE_SENTINEL . 'v')) {
        return new WP_Error('cvx_update_untrusted', 'Pacote de atualização do Convertion Visual não autorizado.');
    }
    $version = substr($package, strlen(CVX_UPDATE_SENTINEL . 'v'));
    if (!cvx_update_version($version)) return new WP_Error('cvx_update_untrusted', 'Versão de atualização inválida.');
    $m = cvx_update_fetch($version);
    if ($m === null) return new WP_Error('cvx_update_signature', 'Atualização sem assinatura válida ou incompatível.');
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $file = wp_tempnam('convertion-visual.zip');
    if (!$file) return new WP_Error('cvx_update_temp', 'Não foi possível criar o arquivo temporário.');
    $result = cvx_update_request($m['package'], CVX_UPDATE_MAX_PACKAGE, $file);
    if (is_wp_error($result)) { @unlink($file); return $result; }
    $hash = hash_file('sha256', $file);
    if ($hash === false || !hash_equals($m['sha256'], $hash)) {
        @unlink($file);
        return new WP_Error('cvx_update_hash', 'Hash do pacote de atualização inválido. Instalação interrompida.');
    }
    return $file;
}

add_filter('update_plugins_github.com', 'cvx_update_offer', PHP_INT_MAX, 4);
add_filter('upgrader_pre_download', 'cvx_update_download', PHP_INT_MAX, 4);
