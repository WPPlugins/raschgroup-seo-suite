<?php

namespace Raschgroup\SeoSuite;

use WP_Error;

/** Optional bring-your-own-key AI refinement for review-only SEO suggestions. */
final class AiSuggestions
{
    private const OPTION = 'rsosesu_ai_suggestions';
    private const USAGE_OPTION = 'rsosesu_ai_usage';
    private const NOTICE_PREFIX = 'rsosesu_ai_notice_';
    private const DEFAULT_MODEL = 'gpt-6.2-sol';
    private const KEY_PREFIX = 'rso:ai:v1:';
    private const MAX_PAGE_TEXT = 18000;
    private const MAX_BATCH_TEXT = 36000;

    private static ?self $instance = null;

    private function __construct()
    {
        add_action('admin_post_rsosesu_ai_settings_save', array($this, 'handleSave'));
        add_action('admin_post_rsosesu_ai_settings_test', array($this, 'handleTest'));
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function settings(): array
    {
        $stored = get_option(self::OPTION, array());
        $stored = is_array($stored) ? $stored : array();
        $providers = array('openai', 'anthropic', 'gemini');
        $storedProvider = (string)($stored['provider'] ?? 'openai');
        $provider = in_array($storedProvider, $providers, true) ? $storedProvider : 'openai';
        $defaultModels = array('openai' => self::DEFAULT_MODEL, 'anthropic' => 'claude-sonnet-5-5', 'gemini' => 'gemini-3.8-flash');
        $model = $storedProvider === $provider ? (string)($stored['model'] ?? $defaultModels[$provider]) : $defaultModels[$provider];
        $usage = $this->usage();
        return array(
            'engine' => ($stored['engine'] ?? 'rules') === 'ai' ? 'ai' : 'rules',
            'provider' => $provider,
            'model' => $this->sanitizeModel($model),
            'has_key' => $this->apiKey($provider) !== '',
            'key_source' => $this->constantApiKey($provider) !== '' ? 'constant' : 'database',
            'consent_at' => sanitize_text_field((string)($stored['consent_at'] ?? '')),
            'verified_at' => absint($stored['verified_at'] ?? 0),
            'daily_request_limit' => max(1, min(500, absint($stored['daily_request_limit'] ?? 20))),
            'monthly_token_limit' => max(1000, min(100000000, absint($stored['monthly_token_limit'] ?? 500000))),
            'max_output_tokens' => max(500, min(12000, absint($stored['max_output_tokens'] ?? 6000))),
            'monthly_cost_limit' => max(0, (float)($stored['monthly_cost_limit'] ?? 0)),
            'input_price_per_million' => max(0, (float)($stored['input_price_per_million'] ?? 0)),
            'output_price_per_million' => max(0, (float)($stored['output_price_per_million'] ?? 0)),
            'usage_today' => absint($usage['day_count'] ?? 0),
            'usage_month_tokens' => absint($usage['month_tokens'] ?? 0),
            'usage_month_cost' => max(0, (float)($usage['month_cost'] ?? 0)),
        );
    }

    public function enabled(): bool
    {
        $settings = $this->settings();
        return $settings['engine'] === 'ai' && $settings['has_key'] && $settings['consent_at'] !== '';
    }

    public function handleSave(): void
    {
        $this->guard();
        $result = $this->savePostedSettings();
        if (is_wp_error($result)) {
            $this->redirect('error', $result->get_error_message());
        }
        $this->redirect('success', 'Suggestion engine settings saved.');
    }

    public function handleTest(): void
    {
        $this->guard();
        $result = $this->savePostedSettings();
        if (is_wp_error($result)) {
            $this->redirect('error', $result->get_error_message());
        }
        $result = $this->testConnection();
        if (is_wp_error($result)) {
            $this->redirect('error', $result->get_error_message());
        }
        $stored = get_option(self::OPTION, array());
        $stored = is_array($stored) ? $stored : array();
        $stored['verified_at'] = time();
        update_option(self::OPTION, $stored, false);
        $this->redirect('success', 'The AI provider connection is valid for the selected model.');
    }

    public function pullNotice(): ?array
    {
        $key = self::NOTICE_PREFIX . get_current_user_id();
        $notice = get_transient($key);
        delete_transient($key);
        return is_array($notice) ? $notice : null;
    }

    /** Refines deterministic metadata results; every item remains usable on failure. */
    public function refineMetaDocuments(array $documents, array $baseline, bool $forceRefresh = false): array
    {
        $currentByRef = array();
        foreach ($documents as $document) {
            if (!is_array($document) || trim((string)($document['ref'] ?? '')) === '') {
                continue;
            }
            $currentByRef[(string)$document['ref']] = array(
                'title' => sanitize_text_field((string)(trim((string)($document['current_title'] ?? '')) !== '' ? $document['current_title'] : ($document['title'] ?? ''))),
                'description' => sanitize_text_field((string)($document['current_description'] ?? '')),
                'keywords' => sanitize_text_field((string)($document['current_keywords'] ?? '')),
            );
        }
        foreach ($baseline as &$item) {
            if (is_array($item)) {
                $item['_suggestion_engine'] = 'rules';
                $ref = (string)($item['ref'] ?? '');
                if (isset($currentByRef[$ref]) && is_array($item['metadata'] ?? null)) {
                    $item['metadata'] = $this->qualityGateMetadata($currentByRef[$ref], $item['metadata']);
                }
            }
        }
        unset($item);
        if (!$this->enabled()) {
            return $baseline;
        }

        $inputDocuments = array();
        $baselineByRef = array();
        foreach ($baseline as $item) {
            if (is_array($item) && isset($item['ref'])) {
                $baselineByRef[(string)$item['ref']] = $item;
            }
        }
        $remaining = self::MAX_BATCH_TEXT;
        foreach ($documents as $document) {
            if (!is_array($document) || $remaining < 500 || count($inputDocuments) >= 10) {
                break;
            }
            $ref = (string)($document['ref'] ?? '');
            if ($ref === '' || !isset($baselineByRef[$ref])) {
                continue;
            }
            $text = $this->plainText((string)($document['html'] ?? ''), min(6000, $remaining));
            $remaining -= mb_strlen($text);
            $inputDocuments[] = array(
                'ref' => $ref,
                'page_title' => sanitize_text_field((string)($document['title'] ?? '')),
                'current' => array(
                    'title' => sanitize_text_field((string)(trim((string)($document['current_title'] ?? '')) !== '' ? $document['current_title'] : ($document['title'] ?? ''))),
                    'description' => sanitize_text_field((string)($document['current_description'] ?? '')),
                    'keywords' => sanitize_text_field((string)($document['current_keywords'] ?? '')),
                ),
                'rule_based' => $this->baselineMetadata($baselineByRef[$ref]),
                'taxonomy' => array_slice(array_values(array_filter(array_map('sanitize_text_field', (array)($document['terms'] ?? array())))), 0, 12),
                'page_text' => $text,
            );
        }
        if ($inputDocuments === array()) {
            return $baseline;
        }

        $response = $this->request(
            $this->metadataSystemPrompt(),
            array('language' => Localization::language(), 'documents' => $inputDocuments),
            $this->metadataSchema(),
            $forceRefresh
        );
        if (is_wp_error($response)) {
            return $this->markFallback($baseline, $response);
        }

        $aiByRef = array();
        foreach ((array)($response['items'] ?? array()) as $item) {
            if (is_array($item) && trim((string)($item['ref'] ?? '')) !== '') {
                $aiByRef[(string)$item['ref']] = $item;
            }
        }
        foreach ($baseline as &$item) {
            if (!is_array($item) || !isset($item['ref'], $item['metadata']) || !is_array($item['metadata'])) {
                continue;
            }
            $ref = (string)$item['ref'];
            if (!isset($aiByRef[$ref])) {
                continue;
            }
            $currentDocument = null;
            foreach ($inputDocuments as $candidateDocument) {
                if ($candidateDocument['ref'] === $ref) {
                    $currentDocument = $candidateDocument;
                    break;
                }
            }
            if (!$currentDocument) {
                continue;
            }
            $refined = $this->refinedMetadata(
                $currentDocument['current'],
                $item['metadata'],
                $aiByRef[$ref]
            );
            $item['metadata'] = $refined['values'];
            $item['_alternatives'] = $refined['alternatives'];
            $item['_suggestion_engine'] = 'ai';
        }
        unset($item);
        return $baseline;
    }

    /** Refines a licensed Search Opportunity plan without changing its shape. */
    public function refineSearchPlan(array $document, array $plan, bool $forceRefresh = false): array
    {
        $plan['suggestion_engine'] = 'rules';
        $plan = $this->qualityGateSearchPlan($document, $plan);
        if (!$this->enabled()) {
            return $plan;
        }
        $changes = is_array($plan['changes'] ?? null) ? $plan['changes'] : array();
        $payload = array(
            'language' => Localization::language(),
            'primary_query' => sanitize_text_field((string)($document['query'] ?? '')),
            'query_portfolio' => array_slice(array_values(array_map(static function (array $query): array {
                return array(
                    'query' => sanitize_text_field((string)($query['query'] ?? '')),
                    'impressions' => max(0, (float)($query['impressions'] ?? 0)),
                    'clicks' => max(0, (float)($query['clicks'] ?? 0)),
                    'position' => max(0, (float)($query['position'] ?? 0)),
                );
            }, array_filter((array)($document['queries'] ?? array()), 'is_array'))), 0, 20),
            'current' => array(
                'title' => sanitize_text_field((string)($document['current_title'] ?? '')),
                'description' => sanitize_text_field((string)($document['current_description'] ?? '')),
                'keywords' => sanitize_text_field((string)($document['current_keywords'] ?? '')),
            ),
            'rule_based' => array(
                'title' => sanitize_text_field((string)($changes['seo_title']['suggested'] ?? '')),
                'description' => sanitize_text_field((string)($changes['meta_description']['suggested'] ?? '')),
                'keywords' => sanitize_text_field((string)($changes['keywords']['suggested'] ?? '')),
                'content_sections' => array_values(array_filter((array)($changes['content_sections'] ?? array()), 'is_array')),
            ),
            'page_text' => $this->plainText((string)($document['html'] ?? ''), self::MAX_PAGE_TEXT),
        );
        $response = $this->request($this->searchSystemPrompt(), $payload, $this->searchSchema(), $forceRefresh);
        if (is_wp_error($response)) {
            $plan['ai_fallback'] = array('code' => $response->get_error_code(), 'message' => $response->get_error_message());
            return $plan;
        }

        $fieldMap = array('title' => 'seo_title', 'description' => 'meta_description', 'keywords' => 'keywords');
        foreach ($fieldMap as $aiField => $planField) {
            if (!is_array($response[$aiField] ?? null) || !is_array($plan['changes'][$planField] ?? null)) {
                continue;
            }
            $current = (string)($plan['changes'][$planField]['current'] ?? '');
            $baselineValue = (string)($plan['changes'][$planField]['suggested'] ?? '');
            $value = $aiField === 'keywords'
                ? $this->selectKeywords($current, $baselineValue, $response[$aiField])
                : $this->selectText($aiField, $current, $baselineValue, $response[$aiField]);
            $plan['changes'][$planField]['suggested'] = $value;
            $plan['changes'][$planField]['alternatives'] = $this->approvedAlternatives($aiField, $current, $baselineValue, $response[$aiField], $value);
            $reason = sanitize_text_field((string)($response[$aiField]['reason'] ?? ''));
            if ($reason !== '') {
                $plan['changes'][$planField]['reason'] = $reason;
            }
        }
        $sections = ($response['confidence'] ?? 'low') === 'low'
            ? array()
            : $this->sanitizeSections((array)($response['content_sections'] ?? array()));
        if ($sections !== array()) {
            $plan['changes']['content_sections'] = $sections;
        } elseif (isset($plan['changes']['content_sections'])) {
            $plan['changes']['content_sections'] = array();
        }
        $summary = sanitize_text_field((string)($response['summary'] ?? ''));
        if ($summary !== '') {
            $plan['summary'] = $summary;
        }
        $plan['confidence'] = sanitize_key((string)($response['confidence'] ?? $plan['confidence'] ?? 'medium'));
        $plan['suggestion_engine'] = 'ai';
        return $plan;
    }

    private function savePostedSettings()
    {
        $engine = sanitize_key((string)wp_unslash($_POST['rsosesu_suggestion_engine'] ?? 'rules'));
        $engine = $engine === 'ai' ? 'ai' : 'rules';
        $provider = sanitize_key((string)wp_unslash($_POST['rsosesu_ai_provider'] ?? 'openai'));
        $provider = in_array($provider, array('openai', 'anthropic', 'gemini'), true) ? $provider : 'openai';
        $model = $this->sanitizeModel((string)wp_unslash($_POST['rsosesu_ai_model'] ?? self::DEFAULT_MODEL));
        if ($model === '') {
            return new WP_Error('ai_model_invalid', 'Enter a valid model identifier.');
        }
        $stored = get_option(self::OPTION, array());
        $stored = is_array($stored) ? $stored : array();
        $hadConsent = !empty($stored['consent_at']);
        $previousProvider = (string)($stored['provider'] ?? 'openai');
        $previousModel = (string)($stored['model'] ?? self::DEFAULT_MODEL);
        $stored['engine'] = $engine;
        $stored['provider'] = $provider;
        $stored['model'] = $model;
        if ($previousProvider !== $provider || $previousModel !== $model) {
            unset($stored['verified_at']);
        }
        $stored['daily_request_limit'] = max(1, min(500, absint($_POST['rsosesu_ai_daily_request_limit'] ?? 20)));
        $stored['monthly_token_limit'] = max(1000, min(100000000, absint($_POST['rsosesu_ai_monthly_token_limit'] ?? 500000)));
        $stored['max_output_tokens'] = max(500, min(12000, absint($_POST['rsosesu_ai_max_output_tokens'] ?? 6000)));
        $stored['monthly_cost_limit'] = max(0, (float)wp_unslash($_POST['rsosesu_ai_monthly_cost_limit'] ?? 0));
        $stored['input_price_per_million'] = max(0, (float)wp_unslash($_POST['rsosesu_ai_input_price'] ?? 0));
        $stored['output_price_per_million'] = max(0, (float)wp_unslash($_POST['rsosesu_ai_output_price'] ?? 0));

        $constantKeyActive = $this->constantApiKey($provider) !== '';
        $removeKeyRequested = !empty($_POST['rsosesu_ai_remove_key']) && !$constantKeyActive;
        if ($removeKeyRequested) {
            unset($stored['api_keys'][$provider], $stored['verified_at']);
            if ($provider === 'openai') {
                unset($stored['api_key']);
            }
        }
        $newKey = trim((string)wp_unslash($_POST['rsosesu_ai_api_key'] ?? ''));
        if ($newKey !== '') {
            if (strlen($newKey) < 20 || strlen($newKey) > 400 || preg_match('/\s/', $newKey)) {
                return new WP_Error('ai_key_invalid', 'The API key format is invalid.');
            }
            $encrypted = $this->encryptApiKey($newKey);
            if (!is_string($encrypted) || $encrypted === '') {
                return new WP_Error('ai_key_encryption_failed', 'The API key could not be encrypted securely on this server.');
            }
            $stored['api_keys'] = is_array($stored['api_keys'] ?? null) ? $stored['api_keys'] : array();
            $stored['api_keys'][$provider] = $encrypted;
            unset($stored['verified_at']);
        }
        $consentGiven = !empty($_POST['rsosesu_ai_consent']);
        if ($engine === 'ai') {
            if (!$consentGiven) {
                if ($hadConsent) {
                    $engine = 'rules';
                    $stored['engine'] = 'rules';
                } else {
                    return new WP_Error('ai_consent_required', 'Confirm the external AI data transfer before enabling AI suggestions.');
                }
            }
            if ($engine === 'ai' && $this->apiKeyFrom($stored, $provider) === '') {
                if ($removeKeyRequested) {
                    $engine = 'rules';
                    $stored['engine'] = 'rules';
                } else {
                    return new WP_Error('ai_key_required', 'Add an API key before enabling AI suggestions.');
                }
            }
        }
        if ($consentGiven) {
            if (empty($stored['consent_at'])) {
                $stored['consent_at'] = current_time('mysql');
            }
        } else {
            unset($stored['consent_at']);
        }
        update_option(self::OPTION, $stored, false);
        return true;
    }

    private function testConnection()
    {
        $settings = $this->settings();
        $key = $this->apiKey($settings['provider']);
        if ($key === '') {
            return new WP_Error('ai_key_required', 'Add an API key before testing the connection.');
        }
        if ($settings['provider'] === 'anthropic') {
            $url = 'https://api.anthropic.com/v1/models/' . rawurlencode($settings['model']);
        } elseif ($settings['provider'] === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($settings['model']);
        } else {
            $url = 'https://api.openai.com/v1/models/' . rawurlencode($settings['model']);
        }
        $response = wp_remote_get($url, array('timeout' => 20, 'headers' => $this->headers($key, $settings['provider'])));
        if (is_wp_error($response)) {
            return $this->connectionError($response);
        }
        $status = (int)wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            return $this->providerError($response, $status);
        }
        return true;
    }

    private function request(string $systemPrompt, array $payload, array $schema, bool $forceRefresh = false)
    {
        $settings = $this->settings();
        $key = $this->apiKey($settings['provider']);
        if ($key === '') {
            return new WP_Error('ai_key_missing', 'The AI API key is unavailable.');
        }
        $cacheKey = 'rsosesu_ai_' . substr(hash('sha256', $settings['provider'] . '|' . $settings['model'] . '|' . hash('sha256', $key) . '|' . $systemPrompt . '|' . wp_json_encode($payload)), 0, 40);
        $cached = $forceRefresh ? false : get_transient($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
        $budgetError = $this->budgetError($settings);
        if (is_wp_error($budgetError)) {
            return $budgetError;
        }
        $request = $this->providerRequest($settings, $key, $systemPrompt, $payload, $schema);
        $this->recordRequest();
        $response = wp_remote_request($request['url'], array(
            'method' => 'POST',
            'timeout' => 90,
            'headers' => $request['headers'],
            'body' => wp_json_encode($request['body']),
        ));
        if (is_wp_error($response)) {
            return $this->connectionError($response);
        }
        $status = (int)wp_remote_retrieve_response_code($response);
        if ($status < 200 || $status >= 300) {
            return $this->providerError($response, $status);
        }
        $decoded = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($decoded)) {
            return new WP_Error('ai_response_incomplete', 'The AI provider returned an incomplete response.');
        }
        $parsed = $this->parseProviderResponse($settings['provider'], $decoded);
        if (is_wp_error($parsed)) {
            return $parsed;
        }
        $text = $parsed['text'];
        $result = json_decode($text, true);
        if (!is_array($result)) {
            return new WP_Error('ai_response_invalid', 'The AI provider returned an invalid structured response.');
        }
        $this->recordTokens(absint($parsed['input_tokens']), absint($parsed['output_tokens']), $settings);
        set_transient($cacheKey, $result, HOUR_IN_SECONDS);
        return $result;
    }

    private function metadataSystemPrompt(): string
    {
        return 'You are a conservative SEO metadata editor. Return structured JSON only. Compare current metadata, the deterministic draft, and the actual page text. Preserve a good current value. Set use_current=true unless a candidate is clearly more accurate, natural, informative, and in the requested language. For every field return up to two genuinely different high-quality alternatives; return an empty alternatives array when none is reliable. Never prepend a query mechanically, mix languages, invent facts, create keyword stuffing, or replace specific information with a generic sentence. Titles must read naturally. Descriptions must be complete meaningful sentences. Keywords must be distinct useful phrases, not isolated stopwords, URL fragments, countries, language labels, or near-duplicate singular/plural variants.';
    }

    private function searchSystemPrompt(): string
    {
        return $this->metadataSystemPrompt() . ' Search query metrics are evidence, not text to copy blindly. Prefer themes supported by several meaningful queries and by the page. Content section suggestions must be concrete headings with a clear purpose. Do not output generic headings such as Important aspects of, Overview, German, de, or a domain fragment. Return no content sections when no reliable missing topic exists.';
    }

    private function metadataSchema(): array
    {
        return array(
            'type' => 'object',
            'properties' => array('items' => array(
                'type' => 'array',
                'items' => $this->metadataItemSchema(true),
            )),
            'required' => array('items'),
            'additionalProperties' => false,
        );
    }

    private function searchSchema(): array
    {
        $field = $this->fieldSchema(false);
        $keywords = $this->fieldSchema(true);
        return array(
            'type' => 'object',
            'properties' => array(
                'title' => $field,
                'description' => $field,
                'keywords' => $keywords,
                'content_sections' => array('type' => 'array', 'items' => array(
                    'type' => 'object',
                    'properties' => array('heading' => array('type' => 'string'), 'purpose' => array('type' => 'string')),
                    'required' => array('heading', 'purpose'),
                    'additionalProperties' => false,
                )),
                'summary' => array('type' => 'string'),
                'confidence' => array('type' => 'string', 'enum' => array('low', 'medium', 'high')),
            ),
            'required' => array('title', 'description', 'keywords', 'content_sections', 'summary', 'confidence'),
            'additionalProperties' => false,
        );
    }

    private function metadataItemSchema(bool $includeRef): array
    {
        $properties = array(
            'title' => $this->fieldSchema(false),
            'description' => $this->fieldSchema(false),
            'keywords' => $this->fieldSchema(true),
        );
        $required = array('title', 'description', 'keywords');
        if ($includeRef) {
            $properties = array('ref' => array('type' => 'string')) + $properties;
            array_unshift($required, 'ref');
        }
        return array('type' => 'object', 'properties' => $properties, 'required' => $required, 'additionalProperties' => false);
    }

    private function fieldSchema(bool $multiple): array
    {
        $valueSchema = $multiple ? array('type' => 'array', 'items' => array('type' => 'string')) : array('type' => 'string');
        return array(
            'type' => 'object',
            'properties' => array(
                'value' => $valueSchema,
                'alternatives' => array('type' => 'array', 'items' => $valueSchema),
                'use_current' => array('type' => 'boolean'),
                'confidence' => array('type' => 'string', 'enum' => array('low', 'medium', 'high')),
                'reason' => array('type' => 'string'),
            ),
            'required' => array('value', 'alternatives', 'use_current', 'confidence', 'reason'),
            'additionalProperties' => false,
        );
    }

    private function refinedMetadata(array $current, array $baseline, array $ai): array
    {
        $values = array(
            'title' => $this->selectText('title', (string)($current['title'] ?? ''), (string)($baseline['title'] ?? ''), (array)($ai['title'] ?? array())),
            'description' => $this->selectText('description', (string)($current['description'] ?? ''), (string)($baseline['description'] ?? ''), (array)($ai['description'] ?? array())),
            'keywords' => $this->selectKeywords((string)($current['keywords'] ?? ''), $baseline['keywords'] ?? '', (array)($ai['keywords'] ?? array())),
        );
        return array('values' => $values, 'alternatives' => array(
            'title' => $this->approvedAlternatives('title', (string)($current['title'] ?? ''), (string)($baseline['title'] ?? ''), (array)($ai['title'] ?? array()), $values['title']),
            'description' => $this->approvedAlternatives('description', (string)($current['description'] ?? ''), (string)($baseline['description'] ?? ''), (array)($ai['description'] ?? array()), $values['description']),
            'keywords' => $this->approvedAlternatives('keywords', (string)($current['keywords'] ?? ''), (string)($baseline['keywords'] ?? ''), (array)($ai['keywords'] ?? array()), $values['keywords']),
        ));
    }

    private function selectText(string $type, string $current, string $baseline, array $field): string
    {
        $candidate = sanitize_text_field((string)($field['value'] ?? ''));
        $confidence = sanitize_key((string)($field['confidence'] ?? 'low'));
        if (!empty($field['use_current']) && trim($current) !== '') {
            return $current;
        }
        if (trim($current) !== '' && $confidence !== 'high') {
            return $current;
        }
        if (!$this->textCandidateIsReliable($type, $candidate)) {
            return trim($current) !== '' ? $current : ($this->textCandidateIsReliable($type, $baseline) ? $baseline : '');
        }
        if ($type === 'title' && trim($current) !== '') {
            $normalizedCurrent = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $current) ?? $current));
            $normalizedCandidate = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $candidate) ?? $candidate));
            if ($normalizedCandidate !== $normalizedCurrent && str_contains($normalizedCandidate, $normalizedCurrent)) {
                return $current;
            }
            $currentTokens = $this->significantTokens($current);
            $candidateTokens = $this->significantTokens($candidate);
            if (count($currentTokens) >= 4 && count(array_intersect($currentTokens, $candidateTokens)) < (int)ceil(count($currentTokens) * 0.6)) {
                return $current;
            }
        }
        if ($type === 'description') {
            if (trim($current) !== '' && mb_strlen($candidate) < (int)floor(mb_strlen($current) * 0.6)) {
                return $current;
            }
            $currentTokens = $this->significantTokens($current);
            $candidateTokens = $this->significantTokens($candidate);
            if (count($currentTokens) >= 6 && count(array_intersect($currentTokens, $candidateTokens)) < (int)ceil(count($currentTokens) * 0.45)) {
                return $current;
            }
        }
        return $candidate;
    }

    private function textCandidateIsReliable(string $type, string $candidate): bool
    {
        $candidate = trim($candidate);
        if ($candidate === '') {
            return false;
        }
        if ($type === 'title') {
            if (mb_strlen($candidate) < 15 || mb_strlen($candidate) > 90 || preg_match('/[,;]\s*$/u', $candidate)) {
                return false;
            }
            $tokens = $this->significantTokens($candidate);
            return count($tokens) >= 2 && count($tokens) <= 14;
        }
        return $type === 'description'
            && mb_strlen($candidate) >= 60
            && mb_strlen($candidate) <= 200
            && (bool)preg_match('/[.!?…][\"”’»)]?$/u', $candidate)
            && count($this->significantTokens($candidate)) >= 7;
    }

    private function selectKeywords(string $current, $baseline, array $field): string
    {
        if ((!empty($field['use_current']) || ($field['confidence'] ?? 'low') !== 'high') && trim($current) !== '') {
            return $current;
        }
        $values = is_array($field['value'] ?? null) ? $field['value'] : array();
        $keywords = $this->sanitizeKeywords($values);
        if ($keywords === '') {
            $keywords = $this->sanitizeKeywords($baseline);
        }
        if (trim($current) !== '' && $keywords !== '') {
            $currentTokens = $this->significantTokens($current);
            $candidateTokens = $this->significantTokens($keywords);
            if (count($currentTokens) >= 5 && count(array_intersect($currentTokens, $candidateTokens)) < (int)ceil(count($currentTokens) * 0.5)) {
                return $current;
            }
        }
        return $keywords !== '' ? $keywords : $current;
    }

    private function approvedAlternatives(string $type, string $current, string $baseline, array $field, string $selected): array
    {
        $rawAlternatives = is_array($field['alternatives'] ?? null) ? $field['alternatives'] : array();
        $approved = array();
        foreach ($rawAlternatives as $raw) {
            $candidateField = array('value' => $raw, 'use_current' => false, 'confidence' => 'high');
            $candidate = $type === 'keywords'
                ? $this->selectKeywords('', $baseline, $candidateField)
                : $this->selectText($type, '', $baseline, $candidateField);
            $normalized = $this->normalizedValue($candidate);
            if ($candidate === '' || $normalized === $this->normalizedValue($selected) || $normalized === $this->normalizedValue($current)) {
                continue;
            }
            $approved[$normalized] = $candidate;
            if (count($approved) >= 2) {
                break;
            }
        }
        return array_values($approved);
    }

    private function qualityGateMetadata(array $current, array $metadata): array
    {
        $keywords = $this->sanitizeKeywords($metadata['keywords'] ?? array());
        return array(
            'title' => $this->selectText('title', (string)($current['title'] ?? ''), '', array('value' => (string)($metadata['title'] ?? ''), 'confidence' => 'high', 'use_current' => false)),
            'description' => $this->selectText('description', (string)($current['description'] ?? ''), '', array('value' => (string)($metadata['description'] ?? ''), 'confidence' => 'high', 'use_current' => false)),
            'keywords' => $this->selectKeywords((string)($current['keywords'] ?? ''), '', array('value' => preg_split('/\s*,\s*/u', $keywords) ?: array(), 'confidence' => 'high', 'use_current' => false)),
        );
    }

    private function qualityGateSearchPlan(array $document, array $plan): array
    {
        $current = array(
            'title' => sanitize_text_field((string)($document['current_title'] ?? '')),
            'description' => sanitize_text_field((string)($document['current_description'] ?? '')),
            'keywords' => sanitize_text_field((string)($document['current_keywords'] ?? '')),
        );
        foreach (array('seo_title' => 'title', 'meta_description' => 'description', 'keywords' => 'keywords') as $planField => $type) {
            if (!is_array($plan['changes'][$planField] ?? null)) {
                continue;
            }
            $candidate = (string)($plan['changes'][$planField]['suggested'] ?? '');
            $value = $type === 'keywords'
                ? $this->selectKeywords($current[$type], '', array('value' => preg_split('/\s*,\s*/u', $candidate) ?: array(), 'confidence' => 'high', 'use_current' => false))
                : $this->selectText($type, $current[$type], '', array('value' => $candidate, 'confidence' => 'high', 'use_current' => false));
            $plan['changes'][$planField]['suggested'] = $value;
            $plan['changes'][$planField]['alternatives'] = array();
        }
        $plan['changes']['content_sections'] = $this->sanitizeSections((array)($plan['changes']['content_sections'] ?? array()));
        return $plan;
    }

    private function normalizedValue(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? $value));
    }

    private function sanitizeKeywords($value): string
    {
        $items = is_array($value) ? $value : preg_split('/\s*,\s*/u', (string)$value);
        $result = array();
        foreach ((array)$items as $item) {
            $item = trim(preg_replace('/\s+/u', ' ', sanitize_text_field((string)$item)) ?? '');
            $normalized = mb_strtolower($item);
            if ($item === '' || mb_strlen($item) < 3 || mb_strlen($item) > 60 || in_array($normalized, array('de', 'deutsch', 'german', 'zwischen', 'und', 'oder'), true)) {
                continue;
            }
            $duplicate = false;
            foreach (array_keys($result) as $existing) {
                if ($existing === $normalized || ($this->singularKey($existing) === $this->singularKey($normalized))) {
                    $duplicate = true;
                    break;
                }
            }
            if (!$duplicate) {
                $result[$normalized] = $item;
            }
            if (count($result) >= 8) {
                break;
            }
        }
        return implode(', ', array_values($result));
    }

    private function sanitizeSections(array $sections): array
    {
        $result = array();
        foreach ($sections as $section) {
            if (!is_array($section)) {
                continue;
            }
            $heading = sanitize_text_field((string)($section['heading'] ?? ''));
            $purpose = sanitize_text_field((string)($section['purpose'] ?? ''));
            if ($heading === '' || $purpose === '' || mb_strlen($heading) < 8 || preg_match('/^(wichtige aspekte|important aspects)\b|^(überblick|overview|deutsch|german|de)$/iu', $heading)) {
                continue;
            }
            $result[] = array('heading' => $heading, 'purpose' => $purpose);
            if (count($result) >= 4) {
                break;
            }
        }
        return $result;
    }

    private function baselineMetadata(array $item): array
    {
        $metadata = is_array($item['metadata'] ?? null) ? $item['metadata'] : array();
        return array(
            'title' => sanitize_text_field((string)($metadata['title'] ?? '')),
            'description' => sanitize_text_field((string)($metadata['description'] ?? '')),
            'keywords' => $this->sanitizeKeywords($metadata['keywords'] ?? array()),
        );
    }

    private function markFallback(array $items, WP_Error $error): array
    {
        foreach ($items as &$item) {
            if (is_array($item)) {
                $item['_suggestion_engine'] = 'rules';
                $item['_ai_fallback'] = array('code' => $error->get_error_code(), 'message' => $error->get_error_message());
            }
        }
        unset($item);
        return $items;
    }

    private function providerRequest(array $settings, string $key, string $systemPrompt, array $payload, array $schema): array
    {
        $userText = wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $maxTokens = absint($settings['max_output_tokens']);
        if ($settings['provider'] === 'anthropic') {
            return array(
                'url' => 'https://api.anthropic.com/v1/messages',
                'headers' => $this->headers($key, 'anthropic'),
                'body' => array(
                    'model' => $settings['model'],
                    'max_tokens' => $maxTokens,
                    'system' => $systemPrompt,
                    'messages' => array(array('role' => 'user', 'content' => $userText)),
                    'output_config' => array('format' => array('type' => 'json_schema', 'schema' => $schema)),
                ),
            );
        }
        if ($settings['provider'] === 'gemini') {
            return array(
                'url' => 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($settings['model']) . ':generateContent',
                'headers' => $this->headers($key, 'gemini'),
                'body' => array(
                    'systemInstruction' => array('parts' => array(array('text' => $systemPrompt))),
                    'contents' => array(array('role' => 'user', 'parts' => array(array('text' => $userText)))),
                    'generationConfig' => array(
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => $schema,
                        'maxOutputTokens' => $maxTokens,
                    ),
                ),
            );
        }
        return array(
            'url' => 'https://api.openai.com/v1/responses',
            'headers' => $this->headers($key, 'openai'),
            'body' => array(
                'model' => $settings['model'],
                'store' => false,
                'reasoning' => array('effort' => 'medium'),
                'max_output_tokens' => $maxTokens,
                'input' => array(
                    array('role' => 'system', 'content' => $systemPrompt),
                    array('role' => 'user', 'content' => $userText),
                ),
                'text' => array('format' => array('type' => 'json_schema', 'name' => 'rso_seo_suggestions', 'strict' => true, 'schema' => $schema)),
            ),
        );
    }

    private function parseProviderResponse(string $provider, array $decoded)
    {
        $text = '';
        $inputTokens = 0;
        $outputTokens = 0;
        if ($provider === 'anthropic') {
            foreach ((array)($decoded['content'] ?? array()) as $content) {
                if (($content['type'] ?? '') === 'text') {
                    $text .= (string)($content['text'] ?? '');
                }
            }
            $inputTokens = absint($decoded['usage']['input_tokens'] ?? 0);
            $outputTokens = absint($decoded['usage']['output_tokens'] ?? 0);
        } elseif ($provider === 'gemini') {
            foreach ((array)($decoded['candidates'][0]['content']['parts'] ?? array()) as $part) {
                $text .= (string)($part['text'] ?? '');
            }
            $inputTokens = absint($decoded['usageMetadata']['promptTokenCount'] ?? 0);
            $outputTokens = absint($decoded['usageMetadata']['candidatesTokenCount'] ?? 0);
        } else {
            if (($decoded['status'] ?? '') !== 'completed') {
                return new WP_Error('ai_response_incomplete', 'The AI provider returned an incomplete response.');
            }
            foreach ((array)($decoded['output'] ?? array()) as $output) {
                foreach ((array)($output['content'] ?? array()) as $content) {
                    if (($content['type'] ?? '') === 'refusal') {
                        return new WP_Error('ai_response_refused', 'The AI provider declined this request.');
                    }
                    if (($content['type'] ?? '') === 'output_text') {
                        $text .= (string)($content['text'] ?? '');
                    }
                }
            }
            $inputTokens = absint($decoded['usage']['input_tokens'] ?? 0);
            $outputTokens = absint($decoded['usage']['output_tokens'] ?? 0);
        }
        if (trim($text) === '') {
            return new WP_Error('ai_response_incomplete', 'The AI provider returned an incomplete response.');
        }
        return array('text' => $text, 'input_tokens' => $inputTokens, 'output_tokens' => $outputTokens);
    }

    private function usage(): array
    {
        $usage = get_option(self::USAGE_OPTION, array());
        $usage = is_array($usage) ? $usage : array();
        $day = current_time('Y-m-d');
        $month = current_time('Y-m');
        return array(
            'day' => $day,
            'day_count' => ($usage['day'] ?? '') === $day ? absint($usage['day_count'] ?? 0) : 0,
            'month' => $month,
            'month_tokens' => ($usage['month'] ?? '') === $month ? absint($usage['month_tokens'] ?? 0) : 0,
            'month_cost' => ($usage['month'] ?? '') === $month ? max(0, (float)($usage['month_cost'] ?? 0)) : 0.0,
        );
    }

    private function budgetError(array $settings)
    {
        $usage = $this->usage();
        if ($usage['day_count'] >= absint($settings['daily_request_limit'])) {
            return new WP_Error('ai_daily_limit_reached', 'The local daily AI request limit has been reached.');
        }
        if ($usage['month_tokens'] >= absint($settings['monthly_token_limit'])) {
            return new WP_Error('ai_monthly_limit_reached', 'The local monthly AI token limit has been reached.');
        }
        if ((float)$settings['monthly_cost_limit'] > 0 && $usage['month_cost'] >= (float)$settings['monthly_cost_limit']) {
            return new WP_Error('ai_monthly_cost_limit_reached', 'The local monthly AI cost limit has been reached.');
        }
        return true;
    }

    private function recordRequest(): void
    {
        $usage = $this->usage();
        $usage['day_count']++;
        update_option(self::USAGE_OPTION, $usage, false);
    }

    private function recordTokens(int $inputTokens, int $outputTokens, array $settings): void
    {
        $usage = $this->usage();
        $usage['month_tokens'] += max(0, $inputTokens) + max(0, $outputTokens);
        $usage['month_cost'] += ($inputTokens / 1000000) * max(0, (float)$settings['input_price_per_million'])
            + ($outputTokens / 1000000) * max(0, (float)$settings['output_price_per_million']);
        $usage['month_cost'] = round($usage['month_cost'], 6);
        update_option(self::USAGE_OPTION, $usage, false);
    }

    private function providerError($response, int $status): WP_Error
    {
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        $remoteCode = sanitize_key((string)($payload['error']['code'] ?? $payload['error']['type'] ?? $payload['error']['status'] ?? ''));
        if ($status === 401 || $status === 403) {
            return new WP_Error('ai_authentication_failed', 'The AI API key is invalid, revoked, or cannot access the selected model.');
        }
        if ($status === 429) {
            $code = in_array($remoteCode, array('insufficient_quota', 'billing_hard_limit_reached'), true) ? 'ai_quota_exhausted' : 'ai_rate_limited';
            $message = $code === 'ai_quota_exhausted' ? 'The AI account quota or billing limit has been reached.' : 'The AI provider rate limit has been reached.';
            return new WP_Error($code, $message);
        }
        if ($status === 404) {
            return new WP_Error('ai_model_unavailable', 'The selected AI model is unavailable for this account.');
        }
        return new WP_Error('ai_provider_error', 'The AI provider returned an error. Rule-based suggestions remain available.', array('status' => $status));
    }

    private function connectionError(WP_Error $error): WP_Error
    {
        $message = $error->get_error_message();
        if (preg_match('/(?:timed?\s*out|timeout|cURL\s+error\s+28)/i', $message)) {
            return new WP_Error('ai_connection_timeout', 'The AI provider took too long to respond. Rule-based suggestions remain available.');
        }
        return new WP_Error('ai_connection_failed', 'The AI provider could not be reached.');
    }

    private function apiKey(?string $provider = null): string
    {
        $stored = get_option(self::OPTION, array());
        $provider = $provider ?: (string)((is_array($stored) ? $stored : array())['provider'] ?? 'openai');
        return $this->apiKeyFrom(is_array($stored) ? $stored : array(), $provider);
    }

    private function apiKeyFrom(array $stored, string $provider): string
    {
        $constant = $this->constantApiKey($provider);
        if ($constant !== '') {
            return $constant;
        }
        $keys = is_array($stored['api_keys'] ?? null) ? $stored['api_keys'] : array();
        $encrypted = (string)($keys[$provider] ?? ($provider === 'openai' ? ($stored['api_key'] ?? '') : ''));
        $decrypted = $encrypted !== '' ? $this->decryptApiKey($encrypted) : '';
        return is_string($decrypted) ? trim($decrypted) : '';
    }

    private function constantApiKey(string $provider): string
    {
        $constants = array('openai' => 'RSOSESU_OPENAI_API_KEY', 'anthropic' => 'RSOSESU_ANTHROPIC_API_KEY', 'gemini' => 'RSOSESU_GEMINI_API_KEY');
        $name = $constants[$provider] ?? '';
        return $name !== '' && defined($name) ? trim((string)constant($name)) : '';
    }

    private function encryptApiKey(string $key)
    {
        if (!function_exists('sodium_crypto_secretbox')) {
            return false;
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($key, $nonce, $this->apiKeyEncryptionKey());
        return self::KEY_PREFIX . base64_encode($nonce . $ciphertext);
    }

    private function decryptApiKey(string $encrypted)
    {
        if (!str_starts_with($encrypted, self::KEY_PREFIX) || !function_exists('sodium_crypto_secretbox_open')) {
            return false;
        }
        $packed = base64_decode(substr($encrypted, strlen(self::KEY_PREFIX)), true);
        if (!is_string($packed) || strlen($packed) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return false;
        }
        $nonce = substr($packed, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($packed, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return sodium_crypto_secretbox_open($ciphertext, $nonce, $this->apiKeyEncryptionKey());
    }

    private function apiKeyEncryptionKey(): string
    {
        return hash_hkdf('sha256', wp_salt('auth'), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'rsosesu-ai-api-key-v1');
    }

    private function headers(string $key, string $provider): array
    {
        if ($provider === 'anthropic') {
            return array('x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'Content-Type' => 'application/json');
        }
        if ($provider === 'gemini') {
            return array('x-goog-api-key' => $key, 'Content-Type' => 'application/json');
        }
        return array('Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json');
    }

    private function plainText(string $html, int $limit): string
    {
        $text = html_entity_decode(wp_strip_all_tags($html, true), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        $cut = mb_substr($text, 0, $limit);
        $sentence = preg_replace('/\s+\S*$/u', '', $cut);
        return trim(is_string($sentence) && $sentence !== '' ? $sentence : $cut);
    }

    private function sanitizeModel(string $model): string
    {
        $model = trim($model);
        return preg_match('~^[a-zA-Z0-9._:/-]{1,80}$~', $model) ? $model : '';
    }

    private function singularKey(string $value): string
    {
        return preg_replace('/(en|es|s)$/u', '', mb_strtolower(trim($value))) ?: mb_strtolower(trim($value));
    }

    private function significantTokens(string $value): array
    {
        $tokens = preg_split('/[^\p{L}\p{N}_-]+/u', mb_strtolower($value)) ?: array();
        $tokens = array_filter($tokens, static fn(string $token): bool => mb_strlen($token) >= 3 && !in_array($token, array('und', 'oder', 'the', 'and', 'for', 'mit', 'von'), true));
        return array_values(array_unique($tokens));
    }

    private function guard(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to manage AI suggestion settings.', 'raschgroup-seo-suite'), 403);
        }
        check_admin_referer('rsosesu_ai_settings');
    }

    private function redirect(string $type, string $message): void
    {
        set_transient(self::NOTICE_PREFIX . get_current_user_id(), array('type' => $type, 'message' => sanitize_text_field($message)), MINUTE_IN_SECONDS);
        wp_safe_redirect(admin_url('admin.php?page=rsosesu_settings#rsosesu-ai-suggestions'));
        exit;
    }
}
