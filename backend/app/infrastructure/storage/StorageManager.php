<?php
declare(strict_types=1);

namespace app\infrastructure\storage;

use think\facade\Filesystem;

/**
 * 文件存储：local / minio / oss / cos
 * 当前落地 local；云存储驱动预留扩展点。
 */
class StorageManager
{
    public function driver(): string
    {
        return (string) config('ruoyi.storage_driver', 'local');
    }

    public function putFile(string $dir, $file): string
    {
        $driver = $this->driver();
        return match ($driver) {
            'local' => $this->putLocal($dir, $file),
            'minio', 'oss', 'cos' => $this->putLocal($dir, $file), // TODO: 接入云 SDK
            default => $this->putLocal($dir, $file),
        };
    }

    public function url(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        return match ($this->driver()) {
            'local' => '/storage/' . $path,
            default => '/storage/' . $path,
        };
    }

    private function putLocal(string $dir, $file): string
    {
        return Filesystem::disk('public')->putFile($dir, $file);
    }
}
