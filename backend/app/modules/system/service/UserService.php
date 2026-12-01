<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\modules\system\security\Password;
use app\modules\system\security\TokenService;
use app\infrastructure\excel\ExcelImport;
use app\common\utils\AuditFields;
use app\infrastructure\database\DateRange;
use app\core\http\response\HttpStatus;
use app\modules\system\security\DataScope;
use app\modules\system\support\MenuBuilder;
use app\common\utils\TreeTraversal;
use app\core\exception\BusinessException;
use app\core\exception\InputException;
use app\core\BaseService;
use app\modules\system\model\SysConfig;
use app\modules\system\model\SysDept;
use app\modules\system\model\SysPost;
use app\modules\system\model\SysRole;
use app\modules\system\model\SysUser;
use think\facade\Db;

class UserService extends BaseService
{
    public function __construct(
        private MenuBuilder $menuBuilder = new MenuBuilder(),
        private TokenService $tokenService = new TokenService(),
    ) {
    }

    public function list(array $params, int $pageNum, int $pageSize, ?SysUser $operator = null): array
    {
        $query = SysUser::with(['dept'])->where('del_flag', '0');
        if ($operator) {
            DataScope::applyUserQuery($query, $operator);
        }
        if (!empty($params['user_name'])) {
            $query->whereLike('user_name', '%' . $params['user_name'] . '%');
        }
        if (!empty($params['phonenumber'])) {
            $query->whereLike('phonenumber', '%' . $params['phonenumber'] . '%');
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (!empty($params['dept_id'])) {
            $deptId = (int) $params['dept_id'];
            $deptIds = $this->deptAndChildrenIds($deptId);
            $query->whereIn('dept_id', $deptIds);
        }
        DateRange::apply($query, $params, 'create_time');
        $total = (clone $query)->count();
        $rows = $query->order('user_id', 'asc')->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function info(?int $userId, SysUser $operator): array
    {
        $roleQuery = SysRole::where('del_flag', '0')->where('status', '0');
        if (!$operator->isAdmin()) {
            $roleQuery->where('role_id', '<>', 1)->where('role_key', '<>', 'admin');
            $roleQuery->whereIn('role_id', $this->assignableRoleIds($operator) ?: [0]);
        }
        $roles = $roleQuery->select()->toArray();
        $posts = SysPost::where('status', '0')->select()->toArray();
        $payload = ['roles' => $roles, 'posts' => $posts];
        if ($userId) {
            DataScope::assertUserAccessible($operator, $userId);
            $user = SysUser::with(['roles', 'posts', 'dept'])->where('del_flag', '0')->find($userId);
            if (!$user) {
                throw new BusinessException('用户不存在');
            }
            if (!$operator->isAdmin() && $user->isAdmin()) {
                throw new BusinessException('不允许操作超级管理员用户');
            }
            $payload['data'] = $user->toArray();
            // 必须输出 int，避免前端 el-option 数字 value 与字符串 ID 对不上只显示裸数字
            $payload['roleIds'] = array_values(array_map('intval', array_column($user->roles->toArray(), 'role_id')));
            $payload['postIds'] = array_values(array_map('intval', array_column($user->posts->toArray(), 'post_id')));
        }
        return $payload;
    }

    public function create(array $data, string $operatorName, SysUser $operator): void
    {
        if (SysUser::where('user_name', $data['user_name'])->where('del_flag', '0')->find()) {
            throw new BusinessException('新增用户失败，登录账号已存在');
        }
        $this->assertOrgRefs($data, true, $operator);
        $this->assertAssignableRoles($data['role_ids'] ?? [], $operator);
        Db::startTrans();
        try {
            $user = new SysUser();
            $user->save($this->fillUser($data, $operatorName, true));
            $this->syncRoles((int) $user->user_id, $data['role_ids'] ?? []);
            $this->syncPosts((int) $user->user_id, $data['post_ids'] ?? []);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            if ($this->isDuplicateUserName($e)) {
                throw new BusinessException('新增用户失败，登录账号已存在');
            }
            throw $e;
        }
    }

    public function update(array $data, string $operatorName, SysUser $current): void
    {
        $userId = (int) ($data['user_id'] ?? 0);
        DataScope::assertUserAccessible($current, $userId);
        $user = SysUser::where('del_flag', '0')->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在');
        }
        if (!$current->isAdmin() && $user->isAdmin()) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        $this->assertOrgRefs($data, false, $current);
        if (array_key_exists('role_ids', $data)) {
            $this->assertCanAssignUserRoles($userId, $current);
            $this->assertAssignableRoles($data['role_ids'] ?? [], $current);
        }
        $rolesChanged = array_key_exists('role_ids', $data);
        Db::startTrans();
        try {
            $user->save($this->fillUser($data, $operatorName, false));
            if ($rolesChanged) {
                $this->syncRoles($userId, $data['role_ids'] ?? []);
            }
            if (array_key_exists('post_ids', $data)) {
                $this->syncPosts($userId, $data['post_ids'] ?? []);
            }
            // 状态/角色变更后必须撤销会话；失败则回滚业务变更，禁止静默成功
            if ($rolesChanged || (string) $user->status !== '0') {
                $this->revokeUserSessions($userId);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 批量删除采用全有或全无语义：先校验所有目标，再统一软删除并撤销会话。
     * 缓存无法参与数据库事务；失败回滚数据库后，已撤销的会话保持退出以保证安全。
     */
    public function remove(array $userIds, SysUser $operator): int
    {
        $ids = array_values(array_unique(array_map('intval', $userIds)));
        if ($ids === [] || min($ids) <= 0) {
            throw new BusinessException('请选择有效的用户编号');
        }
        // 多个批次按同一顺序加锁，减少目标集合交叉时发生死锁的机会。
        sort($ids, SORT_NUMERIC);

        return Db::transaction(function () use ($ids, $operator): int {
            $targets = [];
            foreach ($ids as $id) {
                if ($id === 1) {
                    throw new BusinessException('不允许操作超级管理员用户');
                }
                if ($id === (int) $operator->user_id) {
                    throw new BusinessException('不允许删除当前登录用户');
                }
                DataScope::assertUserAccessible($operator, $id);
                $user = SysUser::where('del_flag', '0')->lock(true)->find($id);
                if (!$user) {
                    throw new BusinessException('用户不存在或已删除');
                }
                $this->assertCanManageUser($user, $operator);
                $targets[] = $user;
            }
            foreach ($targets as $user) {
                $user->del_flag = '2';
                $user->update_by = (string) $operator->user_name;
                $user->save();
            }
            // 所有数据库写入成功后再撤销会话，减少后续写库失败导致的额外退出。
            foreach ($targets as $user) {
                $this->revokeUserSessions((int) $user->user_id);
            }
            return count($targets);
        });
    }

    public function changeStatus(int $userId, string $status, SysUser $operator): void
    {
        if ($userId === 1) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        DataScope::assertUserAccessible($operator, $userId);
        $user = SysUser::where('del_flag', '0')->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在');
        }
        $this->assertCanManageUser($user, $operator);
        Db::startTrans();
        try {
            $user->status = $status;
            $user->update_by = $operator->user_name;
            $user->save();
            if ($status !== '0') {
                $this->revokeUserSessions($userId);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function resetPwd(int $userId, string $password, SysUser $operator): void
    {
        if ($userId === 1) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        DataScope::assertUserAccessible($operator, $userId);
        $user = SysUser::where('del_flag', '0')->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在');
        }
        if (!$operator->isAdmin() && $user->isAdmin()) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        Password::assertStrong($password);
        Db::startTrans();
        try {
            $user->password = $password;
            $user->pwd_update_date = date('Y-m-d H:i:s');
            $user->update_by = $operator->user_name;
            $user->save();
            $this->revokeUserSessions($userId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function profile(SysUser $user): array
    {
        $user = SysUser::with(['roles', 'posts', 'dept'])->find($user->user_id);
        return $user->toArray();
    }

    public function updateProfile(SysUser $user, array $data): void
    {
        $user->nick_name = $data['nick_name'] ?? $user->nick_name;
        $user->email = $data['email'] ?? $user->email;
        $user->phonenumber = $data['phonenumber'] ?? $user->phonenumber;
        $user->sex = $data['sex'] ?? $user->sex;
        $user->update_by = $user->user_name;
        $user->save();
    }

    public function updatePwd(SysUser $user, string $oldPassword, string $newPassword): void
    {
        if (!Password::check($oldPassword, (string) $user->getData('password'))) {
            throw new BusinessException('修改密码失败，旧密码错误');
        }
        Password::assertStrong($newPassword);
        Db::startTrans();
        try {
            $user->password = $newPassword;
            $user->pwd_update_date = date('Y-m-d H:i:s');
            $user->update_by = $user->user_name;
            $user->save();
            $this->revokeUserSessions((int) $user->user_id);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function deptTree(): array
    {
        $depts = SysDept::where('del_flag', '0')->where('status', '0')->order('parent_id')->order('order_num')->select();
        return $this->menuBuilder->buildDeptTreeSelect($depts);
    }

    /** 分配角色页：用户信息 + 全部可选角色（flag=已选） */
    public function authRole(int $userId, SysUser $operator): array
    {
        DataScope::assertUserAccessible($operator, $userId);
        $user = SysUser::with(['roles'])->where('del_flag', '0')->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在');
        }
        if (!$operator->isAdmin() && $user->isAdmin()) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        $selected = [];
        foreach ($user->roles ?? [] as $role) {
            $selected[(int) $role->role_id] = true;
        }
        $roleQuery = SysRole::where('del_flag', '0');
        if (!$operator->isAdmin()) {
            $roleQuery->where('role_id', '<>', 1)->where('role_key', '<>', 'admin');
            $roleQuery->whereIn('role_id', $this->assignableRoleIds($operator) ?: [0]);
        }
        $roles = [];
        foreach ($roleQuery->order('role_sort', 'asc')->select() as $role) {
            $row = $role->toArray();
            $row['flag'] = isset($selected[(int) $role->role_id]);
            $roles[] = $row;
        }
        return [
            'user' => $user->toArray(),
            'roles' => $roles,
        ];
    }

    public function updateAuthRole(int $userId, array $roleIds, SysUser $operator): void
    {
        $this->assertCanAssignUserRoles($userId, $operator);
        if ($userId === 1) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        DataScope::assertUserAccessible($operator, $userId);
        $user = SysUser::where('del_flag', '0')->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在');
        }
        if (!$operator->isAdmin() && $user->isAdmin()) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
        $this->assertAssignableRoles($roleIds, $operator);
        Db::startTrans();
        try {
            $this->syncRoles($userId, $roleIds);
            $this->revokeUserSessions($userId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /** 准备导出数据；下载响应由控制器生成。 */
    public function export(array $params, SysUser $operator): array
    {
        [$rows] = $this->list($params, 1, 10000, $operator);
        $data = [];
        foreach ($rows as $r) {
            $sex = (string) ($r['sex'] ?? '0');
            $sexLabel = $sex === '1' ? '女' : ($sex === '2' ? '未知' : '男');
            $data[] = [
                $r['user_name'] ?? '',
                $r['nick_name'] ?? '',
                $r['dept_id'] ?? ($r['dept']['dept_id'] ?? ''),
                $r['phonenumber'] ?? '',
                $r['email'] ?? '',
                $sexLabel,
                (($r['status'] ?? '') === '0') ? '正常' : '停用',
            ];
        }
        return ['headers' => $this->importTemplate(), 'rows' => $data];
    }

    /** 返回导入模板表头，复用于导出和模板下载。 */
    public function importTemplate(): array
    {
        return ['用户名称', '用户昵称', '部门编号', '手机号码', '邮箱', '用户性别', '状态'];
    }

    public function importData(string $filePath, bool $updateSupport, SysUser $operator): string
    {
        $operatorName = (string) ($operator->user_name ?? '');
        if ($operatorName === '') {
            throw new BusinessException('操作人无效');
        }
        $rows = ExcelImport::readAssoc($filePath);
        if ($rows === []) {
            throw new BusinessException('导入数据为空');
        }
        $firstKeys = array_keys($rows[0]);
        if (!in_array('用户名称', $firstKeys, true) || !in_array('用户昵称', $firstKeys, true)) {
            throw new BusinessException('模板表头不正确，请下载最新导入模板');
        }

        $defaultPwd = (string) (SysConfig::where('config_key', 'sys.user.initPassword')->value('config_value')
            ?: config('ruoyi.user_password_default', 'admin123'));
        try {
            Password::assertStrong($defaultPwd);
        } catch (\InvalidArgumentException) {
            throw new BusinessException('系统初始密码不符合当前密码策略，请在参数设置中修改 sys.user.initPassword 或密码复杂度');
        }
        $success = 0;
        $failures = [];
        foreach ($rows as $i => $row) {
            $lineNo = $i + 2;
            $userName = trim((string) ($row['用户名称'] ?? ''));
            $nickName = trim((string) ($row['用户昵称'] ?? ''));
            if ($userName === '' || $nickName === '') {
                $failures[] = "第{$lineNo}行：用户名称/昵称不能为空";
                continue;
            }
            try {
                $existing = SysUser::where('user_name', $userName)->where('del_flag', '0')->find();
                $payload = ['nick_name' => $nickName];

                if (array_key_exists('部门编号', $row)) {
                    $deptId = trim((string) $row['部门编号']);
                    if ($deptId !== '') {
                        $payload['dept_id'] = (int) $deptId;
                    } elseif (!$existing) {
                        $payload['dept_id'] = null;
                    }
                }
                if (array_key_exists('手机号码', $row)) {
                    $payload['phonenumber'] = (string) $row['手机号码'];
                }
                if (array_key_exists('邮箱', $row)) {
                    $payload['email'] = (string) $row['邮箱'];
                }
                if (array_key_exists('用户性别', $row) && trim((string) $row['用户性别']) !== '') {
                    $sexRaw = (string) $row['用户性别'];
                    $payload['sex'] = ($sexRaw === '男' || $sexRaw === '0') ? '0' : (($sexRaw === '女' || $sexRaw === '1') ? '1' : '2');
                }
                if (array_key_exists('状态', $row) && trim((string) $row['状态']) !== '') {
                    $statusRaw = (string) $row['状态'];
                    $payload['status'] = ($statusRaw === '停用' || $statusRaw === '1') ? '1' : '0';
                }

                if (!empty($payload['dept_id'])) {
                    if (!SysDept::where('dept_id', (int) $payload['dept_id'])->where('del_flag', '0')->find()) {
                        throw new BusinessException('部门编号不存在');
                    }
                    DataScope::assertDeptAssignable($operator, (int) $payload['dept_id']);
                }

                if ($existing) {
                    if (!$updateSupport) {
                        $failures[] = "第{$lineNo}行：账号 {$userName} 已存在";
                        continue;
                    }
                    if (!$operator->isAdmin() && $existing->isAdmin()) {
                        throw new BusinessException('不允许操作超级管理员用户');
                    }
                    DataScope::assertUserAccessible($operator, (int) $existing->user_id);
                    Db::startTrans();
                    try {
                        $existing->save(array_merge($payload, ['update_by' => $operatorName]));
                        // 覆盖导入停用账号时必须撤销会话，失败计入本行失败而非整体静默成功
                        if ((string) $existing->status !== '0') {
                            $this->revokeUserSessions((int) $existing->user_id);
                        }
                        Db::commit();
                    } catch (\Throwable $e) {
                        Db::rollback();
                        throw $e;
                    }
                } else {
                    $user = new SysUser();
                    $user->save(array_merge($payload, [
                        'user_name'       => $userName,
                        'password'        => $defaultPwd,
                        'sex'             => $payload['sex'] ?? '0',
                        'status'          => $payload['status'] ?? '0',
                        'create_by'       => $operatorName,
                        'del_flag'        => '0',
                        'pwd_update_date' => date('Y-m-d H:i:s'),
                    ]));
                }
                $success++;
            } catch (\Throwable $e) {
                if ($this->isDuplicateUserName($e)) {
                    $failures[] = "第{$lineNo}行：账号 {$userName} 已存在";
                } else {
                    app()->make(\think\exception\Handle::class)->report($e);
                    $message = $e instanceof BusinessException || $e instanceof InputException
                        ? $e->getMessage()
                        : '处理失败，请稍后重试';
                    $failures[] = "第{$lineNo}行：" . $message;
                }
            }
        }

        if ($failures) {
            return '导入完成：成功 ' . $success . ' 条，失败 ' . count($failures) . ' 条。'
                . implode('；', array_slice($failures, 0, 10));
        }
        return '导入成功，共 ' . $success . ' 条';
    }

    private function fillUser(array $data, string $operator, bool $creating): array
    {
        $fields = [
            'dept_id' => $data['dept_id'] ?? null,
            'nick_name' => $data['nick_name'] ?? '',
            'email' => $data['email'] ?? '',
            'phonenumber' => $data['phonenumber'] ?? '',
            'sex' => $data['sex'] ?? '0',
            'status' => $data['status'] ?? '0',
            'remark' => $data['remark'] ?? '',
        ];
        if (!$creating) {
            // 未提交的资料保持原值；显式提交空值仍可清空对应字段。
            $fields = array_intersect_key($data, $fields);
        }
        if ($creating) {
            $fields['user_name'] = $data['user_name'];
            $initPwd = (string) (SysConfig::where('config_key', 'sys.user.initPassword')->value('config_value')
                ?: config('ruoyi.user_password_default', 'admin123'));
            $password = trim((string) ($data['password'] ?? ''));
            if ($password === '' || $password === '操作成功') {
                $password = $initPwd;
            }
            try {
                Password::assertStrong($password);
            } catch (\InvalidArgumentException $e) {
                if ($password === $initPwd) {
                    throw new BusinessException('系统初始密码不符合当前密码策略，请在参数设置中修改 sys.user.initPassword 或密码复杂度');
                }
                throw $e;
            }
            $fields['password'] = $password;
            $fields = array_merge($fields, AuditFields::mergeCreate([], $operator), [
                'del_flag' => '0',
                'pwd_update_date' => date('Y-m-d H:i:s'),
            ]);
        } else {
            $fields = AuditFields::mergeUpdate($fields, $operator);
        }
        return $fields;
    }

    private function syncRoles(int $userId, array $roleIds): void
    {
        Db::name('sys_user_role')->where('user_id', $userId)->delete();
        $rows = [];
        foreach ($roleIds as $roleId) {
            $roleId = (int) $roleId;
            if ($roleId > 0) {
                $rows[] = ['user_id' => $userId, 'role_id' => $roleId];
            }
        }
        if ($rows) {
            Db::name('sys_user_role')->insertAll($rows);
        }
    }

    /** @param list<mixed> $roleIds */
    private function assertAssignableRoles(array $roleIds, SysUser $operator): void
    {
        $ids = [];
        foreach ($roleIds as $roleId) {
            $roleId = (int) $roleId;
            if ($roleId > 0) {
                $ids[] = $roleId;
            }
        }
        if ($ids === []) {
            return;
        }
        $ids = array_values(array_unique($ids));
        $found = SysRole::whereIn('role_id', $ids)->where('del_flag', '0')->column('role_id');
        if (count($found) !== count($ids)) {
            throw new BusinessException('角色不存在或已删除');
        }
        if ($operator->isAdmin()) {
            return;
        }
        if (in_array(1, $ids, true)) {
            throw new BusinessException('不允许分配超级管理员角色');
        }
        if (SysRole::whereIn('role_id', $ids)->where('role_key', 'admin')->count() > 0) {
            throw new BusinessException('不允许分配超级管理员角色');
        }
        if (array_diff($ids, $this->assignableRoleIds($operator)) !== []) {
            throw new BusinessException('只能分配自己持有的正常角色');
        }
    }

    /** @return list<int> */
    private function assignableRoleIds(SysUser $operator): array
    {
        $ids = [];
        foreach ($operator->roles ?? [] as $role) {
            if ((string) $role->status === '0' && (string) $role->del_flag === '0'
                && (int) $role->role_id !== 1 && (string) $role->role_key !== 'admin') {
                $ids[] = (int) $role->role_id;
            }
        }
        return array_values(array_unique($ids));
    }

    private function assertCanAssignUserRoles(int $userId, SysUser $operator): void
    {
        if (!$operator->isAdmin() && $userId === (int) $operator->user_id) {
            throw new BusinessException('不允许修改自己的角色');
        }
    }

    private function assertCanManageUser(SysUser $target, SysUser $operator): void
    {
        if (!$operator->isAdmin() && $target->isAdmin()) {
            throw new BusinessException('不允许操作超级管理员用户');
        }
    }

    /**
     * 校验部门 / 角色 / 岗位引用是否真实存在
     *
     * @param array<string,mixed> $data
     */
    private function assertOrgRefs(array $data, bool $creating, SysUser $operator): void
    {
        if (array_key_exists('dept_id', $data) || $creating) {
            $deptId = $data['dept_id'] ?? null;
            if ($deptId !== null && $deptId !== '' && (int) $deptId > 0) {
                if (!SysDept::where('dept_id', (int) $deptId)->where('del_flag', '0')->find()) {
                    throw new BusinessException('部门不存在');
                }
                DataScope::assertDeptAssignable($operator, (int) $deptId);
            }
        }
        if (array_key_exists('role_ids', $data)) {
            $ids = [];
            foreach ($data['role_ids'] ?? [] as $roleId) {
                $roleId = (int) $roleId;
                if ($roleId > 0) {
                    $ids[] = $roleId;
                }
            }
            $ids = array_values(array_unique($ids));
            if ($ids !== []) {
                $found = SysRole::whereIn('role_id', $ids)->where('del_flag', '0')->count();
                if ($found !== count($ids)) {
                    throw new BusinessException('角色不存在或已删除');
                }
            }
        }
        if (array_key_exists('post_ids', $data)) {
            $ids = [];
            foreach ($data['post_ids'] ?? [] as $postId) {
                $postId = (int) $postId;
                if ($postId > 0) {
                    $ids[] = $postId;
                }
            }
            $ids = array_values(array_unique($ids));
            if ($ids !== []) {
                $found = SysPost::whereIn('post_id', $ids)->count();
                if ($found !== count($ids)) {
                    throw new BusinessException('岗位不存在');
                }
            }
        }
    }

    private function isDuplicateUserName(\Throwable $e): bool
    {
        $msg = $e->getMessage();
        return str_contains($msg, 'uk_user_name_active')
            || str_contains($msg, 'Duplicate entry')
            || (int) $e->getCode() === 23000;
    }

    /**
     * 撤销用户会话；缓存失败必须向上抛出，禁止业务接口静默成功
     */
    private function revokeUserSessions(int $userId): void
    {
        try {
            $this->tokenService->invalidateUserSessions($userId);
        } catch (\Throwable $e) {
            throw new BusinessException('撤销用户会话失败，请稍后重试', HttpStatus::ERROR, $e);
        }
    }

    private function syncPosts(int $userId, array $postIds): void
    {
        Db::name('sys_user_post')->where('user_id', $userId)->delete();
        $rows = [];
        foreach ($postIds as $postId) {
            $postId = (int) $postId;
            if ($postId > 0) {
                $rows[] = ['user_id' => $userId, 'post_id' => $postId];
            }
        }
        if ($rows) {
            Db::name('sys_user_post')->insertAll($rows);
        }
    }

    /** 复用部门树遍历，查询当前部门及后代的用户。 */
    private function deptAndChildrenIds(int $deptId): array
    {
        $rows = SysDept::where('del_flag', '0')->field('dept_id,parent_id')->select()->toArray();
        return TreeTraversal::selfAndChildrenIds($deptId, $rows, 'dept_id');
    }
}
