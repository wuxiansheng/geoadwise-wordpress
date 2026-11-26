<?php
/**
 * GeoAdwise WordPress Plugin Test & Security Verification Script
 * 验证插件文件结构、PHP 语法、TLS 安全合规与品牌定价一致性
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

class GeoAnalyzerTester {

    private $plugin_path;
    private $results = [];

    public function __construct($plugin_path) {
        $this->plugin_path = $plugin_path;
    }

    public function runTests() {
        echo "<!DOCTYPE html>\n<html>\n<head>\n<meta charset='UTF-8'>\n<title>GeoAdwise WordPress Plugin Test</title>\n</head>\n<body>\n";
        echo "<h1>GeoAdwise WordPress Plugin Verification</h1>\n";

        $this->testPluginFiles();
        $this->testFileStructure();
        $this->testSecurityAndBrandCompliance();
        $this->testPhpSyntax();
        $this->testCoreClasses();
        $this->testAssetFiles();
        $this->displaySummary();

        echo "</body>\n</html>";
    }

    private function testPluginFiles() {
        $main_file = $this->plugin_path . '/geo-analyzer.php';
        $this->assertFileExists($main_file, '主插件文件');

        if (file_exists($main_file)) {
            $this->assertFileContains($main_file, 'Plugin Name: GeoAdwise - AI GEO Content Optimizer', '统一插件名称声明');
            $this->assertFileContains($main_file, 'Version: 1.1.0', '插件版本 1.1.0');
            $this->assertFileContains($main_file, 'https://www.geoadwise.com', 'GeoAdwise 官网声明');
            $this->assertFileContains($main_file, 'class GEO_Analyzer', '主类定义');
        }
    }

    private function testFileStructure() {
        $includes_path = $this->plugin_path . '/includes';
        $assets_path = $this->plugin_path . '/assets';
        $widgets_path = $includes_path . '/widgets';

        $this->assertDirectoryExists($includes_path, 'includes 目录');
        $this->assertDirectoryExists($assets_path, 'assets 目录');
        $this->assertDirectoryExists($assets_path . '/css', 'assets/css 目录');
        $this->assertDirectoryExists($assets_path . '/js', 'assets/js 目录');
        $this->assertDirectoryExists($widgets_path, 'includes/widgets 目录');
    }

    private function testSecurityAndBrandCompliance() {
        $api_client = $this->plugin_path . '/includes/class-api-client.php';
        $this->assertFileContains($api_client, "'sslverify' => true", '强制开启 TLS 证书校验');
        $this->assertFileNotContains($api_client, "'sslverify' => false", '禁止关闭 TLS 证书校验');
        $this->assertFileContains($api_client, 'https://api.geoadwise.com/api/v1', '默认生产 API 地址');
        $this->assertFileContains($api_client, "X-API-Key", '支持 X-API-Key 鉴权头');

        $php_files = $this->getPhpFiles($this->plugin_path);
        foreach ($php_files as $file) {
            if (basename($file) === 'test-plugin.php') {
                continue;
            }
            $relative = str_replace($this->plugin_path . DIRECTORY_SEPARATOR, '', $file);
            $this->assertFileNotContains($file, 'wp_ajax_nopriv_', "无匿名管理 AJAX 暴露: $relative");
            $this->assertFileNotContains($file, 'geoanalyzer.com', "无残留旧域名 geoanalyzer.com: $relative");
        }

        $upgrade_file = $this->plugin_path . '/includes/class-upgrade.php';
        $this->assertFileContains($upgrade_file, "'price' => 199", '对齐主站入门版 ¥199/月');
        $this->assertFileContains($upgrade_file, "'price' => 499", '对齐主站专业版 ¥499/月');
        $this->assertFileContains($upgrade_file, '按合同报价', '对齐主站企业版合同报价');
    }

    private function testPhpSyntax() {
        $php_files = $this->getPhpFiles($this->plugin_path);

        foreach ($php_files as $file) {
            $relative_path = str_replace($this->plugin_path . DIRECTORY_SEPARATOR, '', $file);
            $output = shell_exec("php -l " . escapeshellarg($file) . " 2>&1");

            if ($output && strpos($output, 'No syntax errors') !== false) {
                $this->pass("PHP语法检查: $relative_path", "语法正确");
            } else {
                $this->fail("PHP语法检查: $relative_path", $output ?: '未检测到 php CLI');
            }
        }
    }

    private function testCoreClasses() {
        $core_classes = [
            'class-api-client.php' => 'GEO_Analyzer_API_Client',
            'class-analyzer.php' => 'GEO_Analyzer_Content',
            'class-admin.php' => 'GEO_Analyzer_Admin',
            'class-settings.php' => 'GEO_Analyzer_Settings',
            'class-upgrade.php' => 'GEO_Analyzer_Upgrade',
            'class-quota.php' => 'GEO_Analyzer_Quota',
            'class-woocommerce.php' => 'GEO_Analyzer_WooCommerce',
            'class-elementor.php' => 'GEO_Analyzer_Elementor'
        ];

        $includes_path = $this->plugin_path . '/includes';

        foreach ($core_classes as $file => $class) {
            $file_path = $includes_path . '/' . $file;

            if ($this->assertFileExists($file_path, "类文件: $file")) {
                $this->assertFileContains($file_path, "class $class", "类定义: $class");
            }
        }
    }

    private function testAssetFiles() {
        foreach (['admin.css', 'frontend.css'] as $file) {
            $this->assertFileExists($this->plugin_path . '/assets/css/' . $file, "CSS文件: $file");
        }
        foreach (['admin.js', 'gutenberg.js', 'woocommerce.js', 'elementor.js'] as $file) {
            $this->assertFileExists($this->plugin_path . '/assets/js/' . $file, "JS文件: $file");
        }
    }

    private function getPhpFiles($dir) {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        return $files;
    }

    private function assertFileExists($path, $name) {
        if (file_exists($path)) {
            $this->pass($name, '文件存在');
            return true;
        }
        $this->fail($name, '文件不存在: ' . htmlspecialchars($path));
        return false;
    }

    private function assertFileContains($path, $search, $name) {
        $content = file_get_contents($path);
        if (strpos($content, $search) !== false) {
            $this->pass($name, '包含预期内容');
            return true;
        }
        $this->fail($name, '未找到: ' . htmlspecialchars($search));
        return false;
    }

    private function assertFileNotContains($path, $search, $name) {
        $content = file_get_contents($path);
        if (strpos($content, $search) === false) {
            $this->pass($name, '合规通过');
            return true;
        }
        $this->fail($name, '检测到禁止内容: ' . htmlspecialchars($search));
        return false;
    }

    private function assertDirectoryExists($path, $name) {
        if (is_dir($path)) {
            $this->pass($name, '目录存在');
            return true;
        }
        $this->fail($name, '目录不存在: ' . htmlspecialchars($path));
        return false;
    }

    private function pass($name, $detail) {
        $this->results[] = ['pass', $name, $detail];
        echo "<p>✅ $name - $detail</p>\n";
    }

    private function fail($name, $detail) {
        $this->results[] = ['fail', $name, $detail];
        echo "<p>❌ $name - $detail</p>\n";
    }

    private function displaySummary() {
        $total = count($this->results);
        $passed = count(array_filter($this->results, function($r) { return $r[0] === 'pass'; }));
        $failed = $total - $passed;
        echo "<h2>Summary: $passed / $total passed, $failed failed</h2>\n";
    }
}

$tester = new GeoAnalyzerTester(dirname(__FILE__));
$tester->runTests();
