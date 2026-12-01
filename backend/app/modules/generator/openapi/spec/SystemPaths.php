<?php
declare(strict_types=1);

namespace app\modules\generator\openapi\spec;

use OpenApi\Attributes as OA;

/**
 * System 模块 OpenAPI 路径定义（swagger-php）
 */
class SystemPaths
{
    #[OA\Get(
        path: '/system/user/list',
        operationId: 'user_list',
        summary: '用户列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function user_list(): void
    {
    }

    #[OA\Get(
        path: '/system/user/deptTree',
        operationId: 'user_deptTree',
        summary: '用户部门树',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function user_deptTree(): void
    {
    }

    #[OA\Get(
        path: '/system/user/{userId}',
        operationId: 'user_info',
        summary: '用户详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'userId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function user_info(): void
    {
    }

    #[OA\Post(
        path: '/system/user',
        operationId: 'user_add',
        summary: '新增用户',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_add(): void
    {
    }

    #[OA\Put(
        path: '/system/user',
        operationId: 'user_edit',
        summary: '修改用户',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_edit(): void
    {
    }

    #[OA\Delete(
        path: '/system/user/{userIds}',
        operationId: 'user_remove',
        summary: '删除用户',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'userIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function user_remove(): void
    {
    }

    #[OA\Put(
        path: '/system/user/changeStatus',
        operationId: 'user_status',
        summary: '修改用户状态',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_status(): void
    {
    }

    #[OA\Put(
        path: '/system/user/resetPwd',
        operationId: 'user_resetPwd',
        summary: '重置用户密码',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_resetPwd(): void
    {
    }

    #[OA\Get(
        path: '/system/user/profile',
        operationId: 'user_profile',
        summary: '个人中心',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function user_profile(): void
    {
    }

    #[OA\Put(
        path: '/system/user/profile',
        operationId: 'user_profile_update',
        summary: '修改个人资料',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_profile_update(): void
    {
    }

    #[OA\Put(
        path: '/system/user/profile/updatePwd',
        operationId: 'user_profile_pwd',
        summary: '修改个人密码',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_profile_pwd(): void
    {
    }

    #[OA\Post(
        path: '/system/user/profile/avatar',
        operationId: 'user_avatar',
        summary: '上传头像',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function user_avatar(): void
    {
    }

    #[OA\Get(
        path: '/system/role/list',
        operationId: 'role_list',
        summary: '角色列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function role_list(): void
    {
    }

    #[OA\Get(
        path: '/system/role/{roleId}',
        operationId: 'role_info',
        summary: '角色详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'roleId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function role_info(): void
    {
    }

    #[OA\Post(
        path: '/system/role',
        operationId: 'role_add',
        summary: '新增角色',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function role_add(): void
    {
    }

    #[OA\Put(
        path: '/system/role',
        operationId: 'role_edit',
        summary: '修改角色',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function role_edit(): void
    {
    }

    #[OA\Delete(
        path: '/system/role/{roleIds}',
        operationId: 'role_remove',
        summary: '删除角色',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'roleIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function role_remove(): void
    {
    }

    #[OA\Put(
        path: '/system/role/dataScope',
        operationId: 'role_dataScope',
        summary: '角色数据权限',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function role_dataScope(): void
    {
    }

    #[OA\Put(
        path: '/system/role/changeStatus',
        operationId: 'role_status',
        summary: '修改角色状态',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function role_status(): void
    {
    }

    #[OA\Get(
        path: '/system/role/deptTree/{roleId}',
        operationId: 'role_deptTree',
        summary: '角色部门树',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'roleId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function role_deptTree(): void
    {
    }

    #[OA\Get(
        path: '/system/menu/list',
        operationId: 'menu_list',
        summary: '菜单列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function menu_list(): void
    {
    }

    #[OA\Get(
        path: '/system/menu/treeselect',
        operationId: 'menu_tree',
        summary: '菜单树',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function menu_tree(): void
    {
    }

    #[OA\Get(
        path: '/system/menu/roleMenuTreeselect/{roleId}',
        operationId: 'menu_roleTree',
        summary: '角色菜单树',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'roleId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function menu_roleTree(): void
    {
    }

    #[OA\Get(
        path: '/system/menu/{menuId}',
        operationId: 'menu_info',
        summary: '菜单详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'menuId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function menu_info(): void
    {
    }

    #[OA\Post(
        path: '/system/menu',
        operationId: 'menu_add',
        summary: '新增菜单',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function menu_add(): void
    {
    }

    #[OA\Put(
        path: '/system/menu',
        operationId: 'menu_edit',
        summary: '修改菜单',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function menu_edit(): void
    {
    }

    #[OA\Delete(
        path: '/system/menu/{menuId}',
        operationId: 'menu_remove',
        summary: '删除菜单',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'menuId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function menu_remove(): void
    {
    }

    #[OA\Get(
        path: '/system/dept/list',
        operationId: 'dept_list',
        summary: '部门列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function dept_list(): void
    {
    }

    #[OA\Get(
        path: '/system/dept/{deptId}',
        operationId: 'dept_info',
        summary: '部门详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'deptId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function dept_info(): void
    {
    }

    #[OA\Post(
        path: '/system/dept',
        operationId: 'dept_add',
        summary: '新增部门',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function dept_add(): void
    {
    }

    #[OA\Put(
        path: '/system/dept',
        operationId: 'dept_edit',
        summary: '修改部门',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function dept_edit(): void
    {
    }

    #[OA\Delete(
        path: '/system/dept/{deptId}',
        operationId: 'dept_remove',
        summary: '删除部门',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'deptId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function dept_remove(): void
    {
    }

    #[OA\Get(
        path: '/system/post/list',
        operationId: 'post_list',
        summary: '岗位列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function post_list(): void
    {
    }

    #[OA\Get(
        path: '/system/post/{postId}',
        operationId: 'post_info',
        summary: '岗位详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'postId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function post_info(): void
    {
    }

    #[OA\Post(
        path: '/system/post',
        operationId: 'post_add',
        summary: '新增岗位',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function post_add(): void
    {
    }

    #[OA\Put(
        path: '/system/post',
        operationId: 'post_edit',
        summary: '修改岗位',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function post_edit(): void
    {
    }

    #[OA\Delete(
        path: '/system/post/{postIds}',
        operationId: 'post_remove',
        summary: '删除岗位',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'postIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function post_remove(): void
    {
    }

    #[OA\Get(
        path: '/system/dict/type/list',
        operationId: 'dict_type_list',
        summary: '字典类型列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function dict_type_list(): void
    {
    }

    #[OA\Get(
        path: '/system/dict/data/list',
        operationId: 'dict_data_list',
        summary: '字典数据列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function dict_data_list(): void
    {
    }

    #[OA\Get(
        path: '/system/dict/data/type/{dictType}',
        operationId: 'dict_data_byType',
        summary: '按类型查字典',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'dictType', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function dict_data_byType(): void
    {
    }

    #[OA\Get(
        path: '/system/config/list',
        operationId: 'config_list',
        summary: '参数列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function config_list(): void
    {
    }

    #[OA\Get(
        path: '/system/config/configKey/{configKey}',
        operationId: 'config_byKey',
        summary: '按键名查参数',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'configKey', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function config_byKey(): void
    {
    }

    #[OA\Get(
        path: '/system/notice/list',
        operationId: 'notice_list',
        summary: '公告列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function notice_list(): void
    {
    }

    #[OA\Get(
        path: '/system/notice/listTop',
        operationId: 'notice_listTop',
        summary: '顶部公告',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function notice_listTop(): void
    {
    }

    #[OA\Get(
        path: '/system/notice/{noticeId}',
        operationId: 'notice_info',
        summary: '公告详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'noticeId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function notice_info(): void
    {
    }

    #[OA\Post(
        path: '/system/notice',
        operationId: 'notice_add',
        summary: '新增公告',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function notice_add(): void
    {
    }

    #[OA\Put(
        path: '/system/notice',
        operationId: 'notice_edit',
        summary: '修改公告',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function notice_edit(): void
    {
    }

    #[OA\Delete(
        path: '/system/notice/{noticeIds}',
        operationId: 'notice_remove',
        summary: '删除公告',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'noticeIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function notice_remove(): void
    {
    }

    #[OA\Post(
        path: '/system/notice/markRead',
        operationId: 'notice_markRead',
        summary: '标记公告已读',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function notice_markRead(): void
    {
    }

    #[OA\Post(
        path: '/system/notice/markReadAll',
        operationId: 'notice_markReadAll',
        summary: '全部标记已读',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function notice_markReadAll(): void
    {
    }

    #[OA\Get(
        path: '/system/notice/readUsers/list',
        operationId: 'notice_readUsers',
        summary: '公告已读用户',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function notice_readUsers(): void
    {
    }

    #[OA\Get(
        path: '/system/module/list',
        operationId: 'module_list',
        summary: '模块列表',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function module_list(): void
    {
    }

    #[OA\Get(
        path: '/system/module/{moduleId}',
        operationId: 'module_info',
        summary: '模块详情',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'moduleId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function module_info(): void
    {
    }

    #[OA\Post(
        path: '/system/module',
        operationId: 'module_add',
        summary: '新增模块',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(type: 'object')
        )
    )]
    public function module_add(): void
    {
    }

    #[OA\Put(
        path: '/system/module',
        operationId: 'module_edit',
        summary: '修改模块',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(type: 'object')
        )
    )]
    public function module_edit(): void
    {
    }

    #[OA\Put(
        path: '/system/module/changeStatus',
        operationId: 'module_status',
        summary: '修改模块状态',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(type: 'object')
        )
    )]
    public function module_status(): void
    {
    }

    #[OA\Delete(
        path: '/system/module/{moduleIds}',
        operationId: 'module_remove',
        summary: '删除模块',
        tags: ['系统管理'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'moduleIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function module_remove(): void
    {
    }
}
