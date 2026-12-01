<?php
declare(strict_types=1);

namespace app\modules\auth\service;

use app\modules\system\model\SysConfig;
use Gregwar\Captcha\CaptchaBuilder;
use think\facade\Cache;

class CaptchaService
{
    public function create(): array
    {
        $uuid = $this->uuid();
        [$phrase, $answer] = $this->buildMathChallenge();
        $builder = new CaptchaBuilder($phrase);
        $builder->setBackgroundColor(255, 255, 255);
        $builder->setMaxBehindLines(1);
        $builder->setMaxFrontLines(1);
        $builder->build(120, 40);

        // 官方前端使用 data:image/gif;base64，这里输出 GIF
        $img = $this->toGifBase64($builder);

        Cache::set($this->cacheKey($uuid), (string) $answer, 120);
        return [
            'uuid' => $uuid,
            'img'  => $img,
        ];
    }

    public function validate(?string $uuid, ?string $code): bool
    {
        if (!$this->enabled()) {
            return true;
        }
        if (!$uuid || $code === null || $code === '') {
            return false;
        }
        $cached = Cache::get($this->cacheKey($uuid));
        Cache::delete($this->cacheKey($uuid));
        if ($cached === null) {
            return false;
        }
        $input = trim((string) $code);
        if (!preg_match('/^-?\d+$/', $input)) {
            return false;
        }
        return (string) (int) $input === (string) $cached;
    }

    public function enabled(): bool
    {
        // .env 显式配置优先于参数管理，便于本地/部署直接开关
        $envRaw = env('CAPTCHA_ENABLED', null);
        if ($envRaw !== null && $envRaw !== '') {
            return filter_var($envRaw, FILTER_VALIDATE_BOOLEAN);
        }

        try {
            $config = SysConfig::where('config_key', 'sys.account.captchaEnabled')->value('config_value');
            if ($config !== null && $config !== '') {
                return filter_var($config, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable) {
        }

        return (bool) config('ruoyi.captcha_enabled', true);
    }

    private function toGifBase64(CaptchaBuilder $builder): string
    {
        // Gregwar 默认 jpeg；转成 GIF 兼容若依前端
        $jpeg = $builder->get();
        $gd = @imagecreatefromstring($jpeg);
        if ($gd === false) {
            return base64_encode($jpeg);
        }
        ob_start();
        imagegif($gd);
        imagedestroy($gd);
        $gif = ob_get_clean();

        return base64_encode($gif !== false ? $gif : $jpeg);
    }

    private function buildMathChallenge(): array
    {
        $ops = ['+', '-', '×'];
        $op = $ops[random_int(0, count($ops) - 1)];
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        if ($op === '-') {
            if ($a < $b) {
                [$a, $b] = [$b, $a];
            }
            $answer = $a - $b;
        } elseif ($op === '×') {
            $answer = $a * $b;
        } else {
            $answer = $a + $b;
        }
        return [$a . $op . $b, $answer];
    }

    private function cacheKey(string $uuid): string
    {
        return 'captcha_codes:' . $uuid;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
