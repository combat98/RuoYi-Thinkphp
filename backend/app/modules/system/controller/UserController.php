<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\infrastructure\excel\ExcelExport;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\system\service\UserService;
use app\modules\system\validate\UserValidate;

class UserController extends BaseController
{
    public function __construct(
        App $app,
        protected UserService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $params = CamelCase::requestToSnake($this->request->param());
        [$rows, $total] = $this->service->list($params, $this->pageNum(), $this->pageSize(), $this->getAuthUser());
        return $this->table($rows, $total);
    }

    public function getInfo($userId = null)
    {
        try {
            $payload = $this->service->info($userId ? (int) $userId : null, $this->getAuthUser());
            return $this->raw(array_merge(['code' => 200, 'msg' => '操作成功'], $payload));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('用户管理', 1)]
    public function add()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $data['role_ids'] = $data['role_ids'] ?? $this->request->post('roleIds', []);
        $data['post_ids'] = $data['post_ids'] ?? $this->request->post('postIds', []);
        $this->validate($data, UserValidate::class . '.add');
        try {
            $this->service->create($data, $this->getUsername(), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('用户管理', 2)]
    public function edit()
    {
        $raw = $this->request->put();
        $data = CamelCase::requestToSnake($raw);
        // 仅当请求显式携带角色/岗位时才同步，避免只改资料时清空关联
        if (array_key_exists('roleIds', $raw) || array_key_exists('role_ids', $raw)) {
            $data['role_ids'] = $data['role_ids'] ?? [];
        } else {
            unset($data['role_ids']);
        }
        if (array_key_exists('postIds', $raw) || array_key_exists('post_ids', $raw)) {
            $data['post_ids'] = $data['post_ids'] ?? [];
        } else {
            unset($data['post_ids']);
        }
        $this->validate($data, UserValidate::class . '.edit');
        try {
            $this->service->update($data, $this->getUsername(), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('用户管理', 3)]
    public function remove($userIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $userIds)));
        return $this->toAjax($this->service->remove($ids, $this->getAuthUser()));
    }

    #[OperLog('用户管理', 2)]
    public function changeStatus()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, UserValidate::class . '.changeStatus');
        try {
            $this->service->changeStatus((int) ($data['user_id'] ?? 0), (string) ($data['status'] ?? '0'), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('用户管理', 2)]
    public function resetPwd()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, UserValidate::class . '.resetPwd');
        try {
            $this->service->resetPwd((int) ($data['user_id'] ?? 0), (string) ($data['password'] ?? ''), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function deptTree()
    {
        return $this->data($this->service->deptTree());
    }

    #[OperLog('用户管理', 5)]
    public function export()
    {
        $params = CamelCase::requestToSnake(array_merge($this->request->param(), $this->request->post()));
        $export = $this->service->export($params, $this->requireAuthUser());
        return ExcelExport::download('user', $export['headers'], $export['rows']);
    }

    #[OperLog('用户管理', 5)]
    public function importTemplate()
    {
        return ExcelExport::download('user_template', $this->service->importTemplate(), []);
    }

    #[OperLog('用户管理', 6)]
    public function importData()
    {
        try {
            $file = $this->request->file('file');
            if (!$file) {
                return $this->error('请上传文件');
            }
            $ext = strtolower((string) $file->extension());
            if (!in_array($ext, ['xls', 'xlsx'], true)) {
                return $this->error('仅允许导入 xls/xlsx 格式文件');
            }
            $updateSupport = in_array((string) $this->request->param('updateSupport', '0'), ['1', 'true'], true);
            $operator = $this->getAuthUser();
            if (!$operator) {
                return $this->error('未登录或登录已失效');
            }
            $msg = $this->service->importData((string) $file->getPathname(), $updateSupport, $operator);
            return $this->success($msg);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function profile()
    {
        return $this->raw([
            'code' => 200,
            'msg' => '操作成功',
            'data' => $this->service->profile($this->getAuthUser()),
        ]);
    }

    public function updateProfile()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, UserValidate::class . '.updateProfile');
        try {
            $this->service->updateProfile($this->getAuthUser(), $data);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function updatePwd()
    {
        $old = (string) $this->request->put('oldPassword', '');
        $new = (string) $this->request->put('newPassword', '');
        $this->validate([
            'old_password' => $old,
            'new_password' => $new,
        ], UserValidate::class . '.updatePwd');
        try {
            $this->service->updatePwd($this->getAuthUser(), $old, $new);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function avatar()
    {
        $file = $this->request->file('avatarfile');
        if (!$file) {
            return $this->error('上传文件不能为空');
        }

        $maxBytes = 2 * 1024 * 1024;
        if ((int) $file->getSize() > $maxBytes) {
            return $this->error('头像大小不能超过 2MB');
        }

        $ext = strtolower((string) $file->extension());
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowedExt, true)) {
            return $this->error('头像仅支持 jpg/png/gif/webp 格式');
        }

        $tmp = (string) $file->getPathname();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $allowedMime = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png'  => ['png'],
            'image/gif'  => ['gif'],
            'image/webp' => ['webp'],
        ];
        if (!isset($allowedMime[$mime]) || !in_array($ext, $allowedMime[$mime], true)) {
            return $this->error('头像文件内容与扩展名不匹配');
        }
        if (@getimagesize($tmp) === false) {
            return $this->error('非法的图片文件');
        }

        $savename = \think\facade\Filesystem::disk('public')->putFile('avatar', $file, function () {
            return date('Ymd') . '/' . bin2hex(random_bytes(8));
        });
        if ($savename === false || $savename === '') {
            return $this->error('头像上传失败');
        }
        $url = '/storage/' . str_replace('\\', '/', (string) $savename);
        $user = $this->getAuthUser();
        $user->avatar = $url;
        $user->save();
        return $this->raw(['code' => 200, 'msg' => '操作成功', 'imgUrl' => $url]);
    }

    /** 查询用户授权角色 */
    public function authRole($userId)
    {
        try {
            $payload = $this->service->authRole((int) $userId, $this->getAuthUser());
            return $this->raw(array_merge(['code' => 200, 'msg' => '操作成功'], $payload));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** 保存用户授权角色 */
    #[OperLog('用户管理', 4)]
    public function updateAuthRole()
    {
        try {
            $userId = (int) $this->request->param('userId', 0);
            $roleIdsRaw = (string) $this->request->param('roleIds', '');
            $roleIds = $roleIdsRaw === '' ? [] : explode(',', $roleIdsRaw);
            $this->service->updateAuthRole($userId, $roleIds, $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
