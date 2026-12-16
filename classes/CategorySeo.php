<?php

namespace Raschgroup\SeoSuite;

/** SEO metadata belonging to public taxonomy terms, never to post IDs. */
final class CategorySeo
{
    private const DESCRIPTION_KEY = '_rsosesu_term_description';
    private const LEGACY_CATEGORY_KEY = '_rsosesu_category_description';

    public function __construct()
    {
        add_action('admin_init', array($this, 'registerTaxonomies'));
    }

    public function registerTaxonomies(): void
    {
        foreach (get_taxonomies(array('public' => true, 'show_ui' => true), 'names') as $taxonomy) {
            add_action($taxonomy . '_add_form_fields', array($this, 'addFields'));
            add_action($taxonomy . '_edit_form_fields', array($this, 'editFields'));
            add_action('created_' . $taxonomy, array($this, 'saveFields'));
            add_action('edited_' . $taxonomy, array($this, 'saveFields'));
        }
    }

    public function addFields(): void
    {
        ?>
        <div class="form-field">
            <label for="rsosesu-term-description"><?php esc_html_e('RSO Meta-Description', 'raschgroup-seo-suite'); ?></label>
            <textarea id="rsosesu-term-description" name="rsosesu_term_description" rows="4"></textarea>
            <p><?php esc_html_e('Optional. If empty, RSO uses a short version of the term description.', 'raschgroup-seo-suite'); ?></p>
            <?php wp_nonce_field('rsosesu_save_term_seo', 'rsosesu_term_seo_nonce'); ?>
        </div>
        <?php
    }

    public function editFields(\WP_Term $term): void
    {
        ?>
        <tr class="form-field">
            <th scope="row"><label for="rsosesu-term-description"><?php esc_html_e('RSO Meta-Description', 'raschgroup-seo-suite'); ?></label></th>
            <td>
                <textarea id="rsosesu-term-description" name="rsosesu_term_description" rows="4" class="large-text"><?php echo esc_textarea(self::customDescription($term)); ?></textarea>
                <p class="description"><?php esc_html_e('Optional. If empty, RSO uses a short version of the term description.', 'raschgroup-seo-suite'); ?></p>
                <?php if (self::customDescription($term) === '' && self::description($term) !== '') : ?>
                    <p class="description"><strong><?php esc_html_e('Current fallback:', 'raschgroup-seo-suite'); ?></strong> <?php echo esc_html(self::description($term)); ?></p>
                <?php endif; ?>
                <?php wp_nonce_field('rsosesu_save_term_seo', 'rsosesu_term_seo_nonce'); ?>
            </td>
        </tr>
        <?php
    }

    public function saveFields(int $termId): void
    {
        if (!current_user_can('edit_term', $termId)
            || !isset($_POST['rsosesu_term_seo_nonce'])
            || !is_string($_POST['rsosesu_term_seo_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['rsosesu_term_seo_nonce'])), 'rsosesu_save_term_seo')
            || !isset($_POST['rsosesu_term_description'])
            || !is_string($_POST['rsosesu_term_description'])) {
            return;
        }

        $description = sanitize_textarea_field(wp_unslash($_POST['rsosesu_term_description']));
        if ($description === '') {
            delete_term_meta($termId, self::DESCRIPTION_KEY);
            delete_term_meta($termId, self::LEGACY_CATEGORY_KEY);
        } else {
            update_term_meta($termId, self::DESCRIPTION_KEY, $description);
            delete_term_meta($termId, self::LEGACY_CATEGORY_KEY);
        }
        $term = get_term($termId);
        if ($term instanceof \WP_Term) {
            RemoteAnalysisAdapter::clearTermCache($term);
        }
    }

    public static function description(\WP_Term $term): string
    {
        $custom = self::customDescription($term);
        if ($custom !== '') {
            return $custom;
        }

        $fallback = trim(wp_strip_all_tags(strip_shortcodes((string)$term->description)));
        $fallback = preg_replace('/\s+/u', ' ', $fallback) ?? $fallback;
        return $fallback === '' ? '' : self::completeExcerpt($fallback, 160);
    }

    /**
     * Prefer a concise sequence of complete sentences. If the opening sentence
     * alone exceeds the soft target, preserve that sentence rather than saving
     * a fragment with an invented full stop.
     */
    private static function completeExcerpt(string $text, int $targetLength): string
    {
        if (mb_strlen($text) <= $targetLength) {
            return $text;
        }

        $marker = "\u{E000}";
        $protected = preg_replace_callback(
            '/\b(?:z\.\s*b\.|d\.\s*h\.|u\.\s*a\.|e\.g\.|i\.e\.|bzw\.|ca\.|dr\.|prof\.|mr\.|mrs\.|ms\.)/ui',
            static fn(array $match): string => str_replace('.', $marker, $match[0]),
            $text
        ) ?? $text;
        $sentences = preg_split('/(?<=[.!?])\s+(?=[\p{L}\p{N}])/u', $protected) ?: array($protected);
        $sentences = array_map(static fn(string $sentence): string => str_replace($marker, '.', $sentence), $sentences);
        $result = '';
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            $candidate = $result === '' ? $sentence : $result . ' ' . $sentence;
            if (mb_strlen($candidate) > $targetLength) {
                break;
            }
            $result = $candidate;
        }
        if ($result !== '') {
            return $result;
        }

        $firstSentence = trim((string)($sentences[0] ?? ''));
        return preg_match('/[.!?]\s*$/u', $firstSentence) ? $firstSentence : '';
    }

    private static function customDescription(\WP_Term $term): string
    {
        $custom = trim((string)get_term_meta($term->term_id, self::DESCRIPTION_KEY, true));
        if ($custom === '' && $term->taxonomy === 'category') {
            $custom = trim((string)get_term_meta($term->term_id, self::LEGACY_CATEGORY_KEY, true));
        }
        return $custom;
    }
}
