<?php
/**
 * Teste de integração descartável. Execute apenas pelo harness tests/run-updater.py.
 * Chaves da fixture existem somente na memória; HTTP é simulado, nenhum GitHub real é contatado.
 */
if (!defined('CVX_TEST_DIR') || !defined('ABSPATH')) throw new RuntimeException('Teste somente em laboratório.');
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once ABSPATH . 'wp-admin/includes/class-automatic-upgrader-skin.php';
wp_set_current_user(1);

$test_results = [];
function check_cvx_update($ok, string $name) {
    global $test_results;
    $test_results[] = ['name' => $name, 'ok' => (bool)$ok];
    file_put_contents(CVX_TEST_DIR . '/result.json', json_encode(['wp'=>get_bloginfo('version'),'php'=>PHP_VERSION,'native_sodium'=>extension_loaded('sodium'),'tests'=>$test_results], JSON_PRETTY_PRINT));
    if (!$ok) throw new RuntimeException('Falhou: ' . $name);
}
function cvx_test_manifest(string $json, string $secret): string {
    return base64_encode(sodium_crypto_sign_detached($json, $secret));
}
function cvx_test_response(string $body, int $status=200, array $headers=[]): array {
    return ['headers'=>$headers,'body'=>$body,'response'=>['code'=>$status,'message'=>'fixture'],'cookies'=>[],'filename'=>null];
}

check_cvx_update(function_exists('sodium_crypto_sign_verify_detached') && function_exists('sodium_crypto_sign_keypair'), 'Ed25519 disponível via WordPress');
$installer = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
$result = $installer->install(CVX_TEST_DIR . '/installed.zip');
check_cvx_update($result === true, 'Instalação 1.0.1 pelo instalador nativo a partir do ZIP');
$activation = activate_plugin('convertion-editor-visual/convertion-editor-visual.php');
check_cvx_update(!is_wp_error($activation) && is_plugin_active('convertion-editor-visual/convertion-editor-visual.php'), 'Ativação nativa');
check_cvx_update(CVX_VERSION === '1.0.1' && cvx_update_public_key() === null, 'Falha fechada sem chave pública');
$plugin_info = get_plugin_data(WP_PLUGIN_DIR.'/'.CVX_UPDATE_PLUGIN);
check_cvx_update($plugin_info['UpdateURI'] === CVX_UPDATE_URI && cvx_update_offer(false, $plugin_info, CVX_UPDATE_PLUGIN, []) === false, 'Cabeçalho Update URI e nenhuma oferta sem chave');

$keypair = sodium_crypto_sign_keypair();
$secret = sodium_crypto_sign_secretkey($keypair);
$key = sodium_crypto_sign_publickey($keypair);
define('CVX_UPDATE_PUBLIC_KEY', base64_encode($key));
check_cvx_update(cvx_update_public_key() === $key, 'Chave pública válida');
$package = file_get_contents(CVX_TEST_DIR . '/next.zip');
$manifest = ['schema'=>1,'repository'=>CVX_UPDATE_REPOSITORY,'version'=>'1.0.2','requires_wp'=>'6.5','requires_php'=>'8.1','package'=>cvx_update_package_url('1.0.2'),'sha256'=>hash('sha256',$package)];
$raw = json_encode($manifest);
$sig = cvx_test_manifest($raw,$secret);
$wp = get_bloginfo('version');
check_cvx_update(cvx_update_validate($raw, $sig, $key, CVX_VERSION, $wp, PHP_VERSION) === $manifest, 'Manifesto legítimo');
check_cvx_update(cvx_update_validate($raw." ",$sig,$key,CVX_VERSION,$wp,PHP_VERSION) === null,'Mudança de bytes invalida assinatura');
check_cvx_update(cvx_update_validate($raw,'signature-invalid',$key,CVX_VERSION,$wp,PHP_VERSION) === null,'Assinatura malformada recusada');
check_cvx_update(cvx_update_validate($raw,$sig,str_repeat('x',32),CVX_VERSION,$wp,PHP_VERSION) === null,'Chave pública distinta recusada');
check_cvx_update(cvx_update_validate($raw,$sig,$key,'1.0.2',$wp,PHP_VERSION) === null,'Versão já instalada');
check_cvx_update(cvx_update_validate($raw,$sig,$key,'1.0.3',$wp,PHP_VERSION) === null,'Downgrade');
check_cvx_update(cvx_update_validate($raw,$sig,$key,CVX_VERSION,'6.4',PHP_VERSION) === null,'WP incompatível');
check_cvx_update(cvx_update_validate($raw,$sig,$key,CVX_VERSION,$wp,'8.0') === null,'PHP incompatível');
foreach ([
    ['repository'=>'wrong-owner/convertion-visual'],
    ['package'=>'https://evil.invalid/file.zip'],
    ['package'=>CVX_UPDATE_URI.'/archive/refs/tags/v1.0.2.zip'],
    ['version'=>'1.0.2-beta'],
    ['sha256'=>'bad'],
    ['schema'=>'1'],
    ['requires_wp'=>'latest'],
    ['extra'=>'invalid'],
] as $change) {
    $changed = json_encode(array_replace($manifest, $change));
    check_cvx_update(cvx_update_validate($changed,cvx_test_manifest($changed,$secret),$key,CVX_VERSION,$wp,PHP_VERSION) === null,'Manifesto assinado porém inválido: '.array_key_first($change));
}
check_cvx_update(!cvx_update_http_url('http://github.com/file')&&!cvx_update_http_url('https://github.com.evil.invalid/file')&&!cvx_update_http_url('https://example@github.com/file')&&!cvx_update_http_url('https://github.com:444/file')&&cvx_update_http_url('https://release-assets.githubusercontent.com/resource?fixture=1'),'HTTPS, host e porta restritos');

$mode = 'ok';
$calls = [];
// Simula o transporte HTTP do WordPress sem acesso a rede; mantém verificação criptográfica real.
add_filter('pre_http_request',function($pre,$args,$url)use(&$mode,&$calls,$raw,$sig,$package){
    $calls[]=$url;
    if ($url === 'https://api.wordpress.org/plugins/update-check/1.1/') return cvx_test_response('{"plugins":{},"no_update":{},"translations":[]}');
    if (!str_starts_with($url,CVX_UPDATE_URI.'/releases/') && !str_starts_with($url,'https://release-assets.githubusercontent.com/')) return new WP_Error('fixture_http','Proibido fora do laboratório');
    if ($mode==='offline') return new WP_Error('fixture_http','Rede indisponível');
    if (str_ends_with($url,'/update.json')) {
        if ($mode==='redirect-bad') return cvx_test_response('',302,['location'=>'https://evil.invalid/manifest']);
        return cvx_test_response($raw);
    }
    if (str_ends_with($url,'/update.sig')) return cvx_test_response($mode==='bad-signature'?base64_encode(str_repeat('x',64)):$sig);
    if ($url === cvx_update_package_url('1.0.2')) return cvx_test_response('',302,['location'=>'https://release-assets.githubusercontent.com/test-fixture.zip']);
    if ($url === 'https://release-assets.githubusercontent.com/test-fixture.zip' && isset($args['filename'])) {
        file_put_contents($args['filename'],$mode==='bad-package'?'ZIP corrupto':$package);
        return cvx_test_response('');
    }
    return new WP_Error('fixture_http','URL sem fixture');
},10,3);
$cache_key = CVX_UPDATE_CACHE . '_' . substr(hash('sha256',$key),0,16);
$mode='redirect-bad';
check_cvx_update(cvx_update_fetch() === null && !in_array('https://evil.invalid/manifest',$calls,true),'Redirecionamento para outro host bloqueado');
delete_site_transient($cache_key);
$mode='bad-signature';
check_cvx_update(cvx_update_fetch() === null,'Descoberta bloqueia assinatura adulterada');
delete_site_transient($cache_key);
$mode='offline';
check_cvx_update(cvx_update_fetch() === null,'Erro de rede não oferece atualização');
delete_site_transient($cache_key);
$mode='ok';
$prior_auto_options = get_site_option('auto_update_plugins',[]);
delete_site_transient('update_plugins');
wp_clean_plugins_cache(true);
wp_update_plugins();
$update = get_site_transient('update_plugins')->response[CVX_UPDATE_PLUGIN] ?? null;
check_cvx_update(is_object($update)&&$update->new_version==='1.0.2'&&$update->package===CVX_UPDATE_SENTINEL.'v1.0.2','wp_update_plugins anuncia release assinada com sentinela');
check_cvx_update(get_site_option('auto_update_plugins',[])===$prior_auto_options&&!isset($update->autoupdate),'Preferência de atualização automática preservada');
$requests = count($calls);
check_cvx_update(cvx_update_fetch() === $manifest && count($calls)===$requests,'Manifesto cacheado reverificado sem nova rede');
$h = ['plugin'=>CVX_UPDATE_PLUGIN,'type'=>'plugin','action'=>'update'];
$upgrader = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
$mode='bad-package';
$result=$upgrader->download_package($update->package,false,$h);
check_cvx_update(is_wp_error($result)&&$result->get_error_code()==='cvx_update_hash','Hash divergente bloqueia download do instalador');
$mode='bad-signature';
$result=$upgrader->download_package($update->package,false,$h);
check_cvx_update(is_wp_error($result)&&$result->get_error_code()==='cvx_update_signature','Assinatura reverificada na instalação, mesmo com cache válido');
$mode='ok';
$result=$upgrader->download_package(cvx_update_package_url('1.0.2'),false,$h);
check_cvx_update(is_wp_error($result)&&$result->get_error_code()==='cvx_update_untrusted','Atualização com URL direta do ZIP recusada (mesmo host)');
check_cvx_update(cvx_update_download(false,'https://example.invalid/unrelated.zip',$upgrader,['plugin'=>'outro/outro.php','type'=>'plugin','action'=>'update'])===false,'Outros plugins não são atingidos');
$file=$upgrader->download_package($update->package,false,$h);
check_cvx_update(is_string($file)&&file_get_contents($file)===$package,'ZIP verificado entregue ao instalador nativo');
unlink($file);
// Grava conteúdo simulado e testa atualização integral do plugin mantendo dados.
$post_id=wp_insert_post(['post_type'=>'page','post_title'=>'Fixture fictícia','post_status'=>'draft']);
update_post_meta($post_id,'_cvx',['blocks'=>[],'title'=>'Fixture']);
$result=(new Plugin_Upgrader(new Automatic_Upgrader_Skin()))->upgrade(CVX_UPDATE_PLUGIN);
check_cvx_update($result===true,'Plugin_Upgrader instalou a atualização assinada');
$after = get_plugin_data(WP_PLUGIN_DIR.'/'.CVX_UPDATE_PLUGIN);
check_cvx_update($after['Version']==='1.0.2' && get_post_meta($post_id,'_cvx',true)['title']==='Fixture','Versão atualizada, metadado de conteúdo preservado');
// Chave fictícia, descartada junto com o processo isolado.
unset($secret, $keypair);
