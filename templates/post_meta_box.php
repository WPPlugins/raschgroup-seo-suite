<?php
defined('ABSPATH') || exit;

$rsosesu_meta = get_post_meta($post->ID, '_rsosesu_meta', true);
$rsosesu_meta = is_array($rsosesu_meta) ? $rsosesu_meta : array();
$rsosesuSchemaMethod = isset($rsosesu_meta['structured_data_method']) ? (string)$rsosesu_meta['structured_data_method'] : 'plugin';
$rsosesuSchemaType = isset($rsosesu_meta['schema_type']) ? (string)$rsosesu_meta['schema_type'] : '';
wp_nonce_field('rsosesu_save_meta', 'rsosesu_meta_nonce');
?>

<div id="post-meta-box">
    <p class="rsosesu-panel-loading"><?php esc_html_e('Loading the RSO panel …', 'raschgroup-seo-suite'); ?></p>
</div>
<noscript><p class="notice notice-error"><?php esc_html_e('JavaScript must be enabled to use the RSO panel.', 'raschgroup-seo-suite'); ?></p></noscript>
