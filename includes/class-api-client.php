<?php
/**
 * API Client Class
 * 处理与 GeoAdwise API 的所有安全通信（强制远程 HTTPS 与 TLS 证书校验）
 */

if (!defined('ABSPATH')) {
    exit;
}

class GEO_Analyzer_API_Client {

    const DEFAULT_API_BASE_URL = 'https://api.geoadwise.com/api/v1';

    private $api_base_url;
    private $api_key;
    private $access_token;
    private $timeout = 30;

    public function __construct($api_url = null) {
        $raw_url = $api_url ?: get_option('geo_analyzer_api_url', self::DEFAULT_API_BASE_URL);
        $this->api_base_url = rtrim(trim((string) $raw_url), '/');
        $this->api_key = trim((string) get_option('geo_analyzer_api_key', ''));
        $this->access_token = trim((string) get_option('geo_analyzer_access_token', ''));
    }

    /**
     * 校验 API 地址安全性：远程地址必须使用 HTTPS，仅本机开发允许 HTTP
     */
    private function validate_url($url) {
        $parsed = wp_parse_url($url);
        if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
            return new WP_Error('geo_invalid_url', 'API 地址格式无效，请填写合法的 HTTPS 地址。');
        }

        if (!empty($parsed['user']) || !empty($parsed['pass'])) {
            return new WP_Error('geo_invalid_url', 'API 地址不得包含内嵌认证凭据。');
        }

        $scheme = strtolower($parsed['scheme']);
        $host = strtolower($parsed['host']);
        $is_local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);

        if ($scheme !== 'https' && !($scheme === 'http' && $is_local)) {
            return new WP_Error('geo_insecure_url', '远程 GeoAdwise API 地址必须使用 HTTPS 协议。');
        }

        return true;
    }

    private function request($endpoint, $method = 'GET', $data = [], $use_root_origin = false) {
        if ($use_root_origin) {
            $parsed = wp_parse_url($this->api_base_url);
            if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
                return [
                    'success' => false,
                    'error' => 'API 地址格式无效'
                ];
            }
            $port = !empty($parsed['port']) ? ':' . $parsed['port'] : '';
            $url = $parsed['scheme'] . '://' . $parsed['host'] . $port . $endpoint;
        } else {
            $url = $this->api_base_url . $endpoint;
        }

        $url_check = $this->validate_url($url);
        if (is_wp_error($url_check)) {
            return [
                'success' => false,
                'error' => $url_check->get_error_message()
            ];
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if (!empty($this->access_token)) {
            $headers['Authorization'] = 'Bearer ' . $this->access_token;
        }

        if (!empty($this->api_key)) {
            $headers['X-API-Key'] = $this->api_key;
        }

        $args = [
            'method' => $method,
            'headers' => $headers,
            'timeout' => $this->timeout,
            'redirection' => 0,
            'sslverify' => true,
        ];

        if (!empty($data) && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $args['body'] = wp_json_encode($data);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            error_log('GeoAdwise API Error: ' . $response->get_error_message());
            return [
                'success' => false,
                'error' => '无法连接 GeoAdwise API 服务，请检查网络、HTTPS 证书或 API 地址配置。'
            ];
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('GeoAdwise JSON Error: ' . json_last_error_msg());
            return [
                'success' => false,
                'status' => $status_code,
                'error' => '服务端返回格式异常（HTTP ' . intval($status_code) . '）'
            ];
        }

        if ($status_code >= 400) {
            $message = $decoded['error']['message'] ?? $decoded['message'] ?? ('请求失败（HTTP ' . intval($status_code) . '）');
            return [
                'success' => false,
                'status' => $status_code,
                'error' => $message
            ];
        }

        return $decoded;
    }

    /**
     * 检查 GeoAdwise API 健康状态（https://api.geoadwise.com/health，不带 /api/v1）
     */
    public function health_check() {
        return $this->request('/health', 'GET', [], true);
    }

    public function login($email, $password) {
        return $this->request('/auth/login', 'POST', [
            'email' => $email,
            'password' => $password
        ]);
    }

    public function register($email, $password, $name) {
        return $this->request('/auth/register', 'POST', [
            'email' => $email,
            'password' => $password,
            'name' => $name
        ]);
    }

    public function refresh_token($refresh_token) {
        return $this->request('/auth/refresh', 'POST', [
            'refreshToken' => $refresh_token
        ]);
    }

    public function set_access_token($token) {
        $this->access_token = $token;
        update_option('geo_analyzer_access_token', $token);
    }

    public function analyze_content($content, $options = []) {
        $data = array_merge([
            'content' => $content,
            'language' => get_option('geo_analyzer_language', 'zh-CN')
        ], $options);

        // 配置了 API Key 且未配置用户 JWT 时，自动走 API Key 认证的 geo-skill 优化端点
        if (!empty($this->api_key) && empty($this->access_token)) {
            return $this->request('/geo-skill/optimize', 'POST', $data);
        }

        return $this->request('/analysis', 'POST', $data);
    }

    public function batch_analyze($items) {
        return $this->request('/analysis/batch', 'POST', [
            'items' => $items
        ]);
    }

    public function get_analysis_history($params = []) {
        $query = http_build_query($params);
        return $this->request('/analysis' . ($query ? '?' . $query : ''), 'GET');
    }

    public function get_analysis_stats() {
        return $this->request('/analysis/stats', 'GET');
    }

    public function get_analysis_by_id($id) {
        return $this->request('/analysis/' . rawurlencode((string) $id), 'GET');
    }

    public function compare_contents($content1, $content2) {
        return $this->request('/comparison', 'POST', [
            'content1' => $content1,
            'content2' => $content2
        ]);
    }

    public function analyze_video($video_url, $options = []) {
        $data = array_merge([
            'url' => $video_url
        ], $options);

        return $this->request('/video', 'POST', $data);
    }

    public function export_data($type, $params = []) {
        return $this->request('/export', 'POST', array_merge([
            'type' => $type
        ], $params));
    }

    public function get_monitors() {
        return $this->request('/monitors', 'GET');
    }

    public function create_monitor($data) {
        return $this->request('/monitors', 'POST', $data);
    }

    public function update_monitor($id, $data) {
        return $this->request('/monitors/' . rawurlencode((string) $id), 'PATCH', $data);
    }

    public function delete_monitor($id) {
        return $this->request('/monitors/' . rawurlencode((string) $id), 'DELETE');
    }

    public function verify_license($license_key) {
        return $this->request('/licenses/verify', 'POST', [
            'license_key' => $license_key,
            'domain' => wp_parse_url(home_url(), PHP_URL_HOST) ?: 'localhost'
        ]);
    }

    public function get_subscription_plans() {
        return $this->request('/subscriptions/plans', 'GET');
    }

    public function create_subscription($plan_id) {
        return $this->request('/subscriptions/create', 'POST', [
            'plan_id' => $plan_id,
            'domain' => wp_parse_url(home_url(), PHP_URL_HOST) ?: 'localhost'
        ]);
    }
}
