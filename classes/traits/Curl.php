<?php

namespace Raschgroup\SeoSuite\traits;

trait Curl
{



    public static function curl($url, $body = null, $header = null)
    {
        $args = array(
            'method' => $body === null ? 'GET' : 'POST',
            'timeout' => 30,
            'redirection' => 3,
            'limit_response_size' => 2097152,
            'user-agent' => isset($_SERVER['HTTP_USER_AGENT'])
                ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
                : 'RSO-WordPress/' . RSOSESU_PLUGIN_VERSION,
        );
        if ($body !== null) {
            $args['body'] = $body;
        }
        if (is_array($header)) {
            foreach ($header as $line) {
                $parts = explode(':', (string)$line, 2);
                if (count($parts) === 2) {
                    $args['headers'][trim($parts[0])] = trim($parts[1]);
                }
            }
        }

        return self::safeRequestData((string)$url, $args);
    }

    public static function doMultiRequests($urls, $batch_size = 100)
    {
        $results = array();
        $errors = array();
        $successes = array();
        $startTime = microtime(true);

        foreach (array_slice(array_values((array)$urls), 0, max(1, min((int)$batch_size, 25))) as $url) {
            $requestStart = microtime(true);
            $data = self::safeRequestData((string)$url, array(
                'timeout' => 15,
                'redirection' => 3,
                'limit_response_size' => 2097152,
                'user-agent' => 'RSO-WordPress/' . RSOSESU_PLUGIN_VERSION,
            ));
            $data['url'] = (string)$url;
            $data['time'] = number_format(microtime(true) - $requestStart, 2);
            $results['responses'][] = $data;
            if ($data['status']) {
                $successes[] = (string)$url;
            } else {
                $errors[] = (string)$url;
            }
        }

        $totalTime = microtime(true) - $startTime;
        $results['total_time'] = number_format($totalTime, 2);
        $results['successes'] = $successes;
        $results['errors'] = $errors;

        return $results;
    }

    private static function safeRequestData(string $url, array $args): array
    {
        if (!wp_http_validate_url($url)) {
            return array(
                'header' => array(), 'body' => '', 'status' => false, 'response' => '',
                'CURLINFO_TOTAL_TIME' => '0.00', 'CURLINFO_STARTTRANSFER_TIME' => '0.00',
                'CURLINFO_REDIRECT_COUNT' => 0, 'http_status' => 0, 'curl_error' => 'Unsafe URL rejected',
            );
        }

        $started = microtime(true);
        $response = wp_safe_remote_request($url, $args);
        if (is_wp_error($response)) {
            return array(
                'header' => array(), 'body' => '', 'status' => false, 'response' => '',
                'CURLINFO_TOTAL_TIME' => number_format(microtime(true) - $started, 2),
                'CURLINFO_STARTTRANSFER_TIME' => '0.00', 'CURLINFO_REDIRECT_COUNT' => 0,
                'http_status' => 0, 'curl_error' => $response->get_error_message(),
            );
        }

        $status = (int)wp_remote_retrieve_response_code($response);
        $body = (string)wp_remote_retrieve_body($response);
        $headers = wp_remote_retrieve_headers($response);
        $headers = is_object($headers) && method_exists($headers, 'getAll') ? $headers->getAll() : (array)$headers;
        return array(
            'header' => $headers,
            'body' => $body,
            'status' => $status >= 200 && $status < 300,
            'response' => $body,
            'CURLINFO_TOTAL_TIME' => number_format(microtime(true) - $started, 2),
            'CURLINFO_STARTTRANSFER_TIME' => '0.00',
            'CURLINFO_REDIRECT_COUNT' => 0,
            'http_status' => $status,
            'curl_error' => '',
        );
    }

}
