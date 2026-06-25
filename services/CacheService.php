<?php
namespace YNTech\Services;

class CacheService {
    private $cacheDir;

    public function __construct($dir = null) {
        $this->cacheDir = $dir ?: ROOT_PATH . '/core/cache';
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    public function get($key, $ttl = 3600) {
        $file = $this->cacheDir . '/' . md5($key) . '.json';
        if (!file_exists($file)) return null;

        $data = json_decode(file_get_contents($file), true);
        if (!$data || (time() - $data['time'] > $ttl)) {
            @unlink($file);
            return null;
        }

        return $data['value'];
    }

    public function set($key, $value) {
        $file = $this->cacheDir . '/' . md5($key) . '.json';
        return file_put_contents($file, json_encode([
            'value' => $value,
            'time' => time()
        ]));
    }

    public function forget($key) {
        $file = $this->cacheDir . '/' . md5($key) . '.json';
        if (file_exists($file)) {
            return @unlink($file);
        }
        return true;
    }
}
