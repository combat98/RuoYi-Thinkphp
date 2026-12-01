<?php
declare(strict_types=1);

namespace app\modules\mp\controller;

use app\common\utils\CamelCase;
use app\core\exception\BusinessException;
use app\core\BaseController;
use app\modules\mp\service\MpAuthService;
use app\modules\mp\service\MpTokenService;
use app\modules\mp\service\MpUserService;
use app\modules\mp\service\WechatMpService;
use app\modules\mp\validate\MpUserValidate;
use think\App;

class AuthController extends BaseController
{
    public function __construct(
        App $app,
        protected MpAuthService $authService,
        protected MpTokenService $tokenService,
        protected MpUserService $userService,
        protected WechatMpService $wechatMpService,
    ) {
        parent::__construct($app);
    }

    public function login()
    {
        $data = $this->request->post();
        $this->validate($data, MpUserValidate::class . '.login');
        if (!is_string($data['code']) || trim($data['code']) === '') {
            return $this->error('缺少微信登录凭证 code');
        }
        $profile = [];
        foreach (['nickName' => 'nick_name', 'avatarUrl' => 'avatar'] as $source => $target) {
            if (!empty($data[$source])) {
                $profile[$target] = $data[$source];
            }
        }
        try {
            $result = $this->authService->loginByCode($data['code'], $profile);
            return $this->raw(array_merge(['code' => 200, 'msg' => '操作成功'], $result));
        } catch (\InvalidArgumentException|\RuntimeException|BusinessException $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function info()
    {
        return $this->raw(['code' => 200, 'msg' => '操作成功', 'user' => $this->request->mpAuthUser->toArray()]);
    }

    public function logout()
    {
        $this->tokenService->delLoginUser($this->tokenService->getTokenFromRequest());
        return $this->success();
    }

    public function updateProfile()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        if (array_key_exists('avatar_url', $data)) {
            $data['avatar'] = $data['avatar_url'];
        }
        // 手机号只能通过微信 getPhoneNumber 凭证绑定，禁止资料接口直接写入。
        unset($data['phonenumber']);
        try {
            $fields = $this->userService->profileFields($data, false);
            if ($fields === []) {
                return $this->error('请至少修改一项资料');
            }
            $user = $this->request->mpAuthUser;
            $user->save($fields);
            return $this->raw(['code' => 200, 'msg' => '更新成功', 'user' => $user->toArray()]);
        } catch (BusinessException $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function uploadAvatar()
    {
        $file = $this->request->file('file');
        if (!$file) {
            return $this->error('请选择头像文件');
        }
        if ((int) $file->getSize() > 2 * 1024 * 1024) {
            return $this->error('头像大小不能超过 2MB');
        }
        $tmp = (string) $file->getPathname();
        $imageInfo = @getimagesize($tmp);
        if ($imageInfo === false) {
            return $this->error('非法的图片文件');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $mimeExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $typeExt = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];
        // 微信 chooseAvatar 临时文件常无扩展名 / MIME 不准，按实际图片类型兜底。
        $ext = strtolower((string) $file->extension());
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if (!in_array($ext, ['jpg', 'png', 'webp'], true)) {
            $ext = $mimeExt[$mime] ?? ($typeExt[$imageInfo[2] ?? 0] ?? '');
        }
        if ($ext === '' || !in_array($ext, ['jpg', 'png', 'webp'], true)) {
            return $this->error('头像仅支持 jpg/png/webp');
        }
        // Flysystem v3 无 facade put()；走 think-filesystem 的 putFileAs。
        $savename = \think\facade\Filesystem::disk('public')->putFileAs(
            'upload/mp/' . date('Ymd'),
            $file,
            bin2hex(random_bytes(8)) . '.' . $ext
        );
        if ($savename === false || $savename === '') {
            return $this->error('头像上传失败');
        }
        $url = '/storage/' . str_replace('\\', '/', (string) $savename);
        $user = $this->request->mpAuthUser;
        $user->save(['avatar' => $url]);
        return $this->raw(['code' => 200, 'msg' => '上传成功', 'url' => $url, 'user' => $user->toArray()]);
    }

    public function bindPhone()
    {
        $data = $this->request->post();
        $this->validate($data, MpUserValidate::class . '.bindPhone');
        try {
            $phone = $this->wechatMpService->getPhoneNumber((string) $data['code']);
            $user = $this->request->mpAuthUser;
            $user->save(['phonenumber' => $phone]);
            return $this->raw(['code' => 200, 'msg' => '绑定成功', 'user' => $user->toArray()]);
        } catch (BusinessException $e) {
            return $this->exceptionResponse($e);
        }
    }
}
