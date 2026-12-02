<?php
declare(strict_types=1);

namespace app\modules\generator\support;

use app\common\utils\StringUtils;
use app\modules\generator\model\GenTable;
use app\modules\generator\model\GenTableColumn;

/**
 * 生成 ThinkPHP 8 + Vue3 代码产物（模块化架构）
 */
class GenCodeBuilder
{
    private GenTable $table;
    /** @var list<GenTableColumn> */
    private array $columns;
    private string $className;
    private string $moduleName;
    private string $businessName;
    private string $functionName;
    private string $author;
    private string $pkField;
    private string $pkColumn;

    public function __construct(GenTable $table, private readonly string $databaseType = 'mysql')
    {
        $this->table = $table;
        $cols = $table->columns ? $table->columns->all() : [];
        $this->columns = $cols;
        $this->className = GenUtils::assertPhpIdentifier(
            $table->class_name ?: GenUtils::convertClassName((string) $table->table_name),
            '类名'
        );
        $this->moduleName = GenUtils::assertPhpIdentifier(
            $table->module_name ?: 'business',
            '模块名'
        );
        $this->businessName = GenUtils::assertPhpIdentifier(
            $table->business_name ?: GenUtils::businessName((string) $table->table_name),
            '业务名'
        );
        $this->functionName = GenUtils::sanitizeComment(
            $table->function_name ?: ((string) ($table->table_comment ?: $table->table_name))
        );
        $this->author = GenUtils::sanitizeComment($table->function_author ?: 'ruoyi');

        $pk = GenUtils::pkColumn($this->columns);
        $this->pkColumn = is_object($pk) ? (string) ($pk->column_name ?? 'id') : 'id';
        $this->pkField = is_object($pk) ? (string) ($pk->java_field ?? StringUtils::toCamelCase($this->pkColumn)) : 'id';
    }

    /** @return array<string, string> */
    public function preview(): array
    {
        $result = [];
        foreach ($this->files() as $file) {
            $result[$file['template']] = $file['content'];
        }
        return $result;
    }

    /** @return list<array{template:string,path:string,content:string}> */
    public function files(): array
    {
        $mod = $this->moduleName;
        $cls = $this->className;
        $biz = $this->businessName;

        return [
            [
                'template' => 'php/model.php.vm',
                'path' => "backend/app/modules/{$mod}/model/{$cls}.php",
                'content' => $this->renderModel(),
            ],
            [
                'template' => 'php/controller.php.vm',
                'path' => "backend/app/modules/{$mod}/controller/{$cls}Controller.php",
                'content' => $this->renderController(),
            ],
            [
                'template' => 'php/route.php.vm',
                // 生成到模块内 routes/ 片段，由 route/app.php 自动扫描加载，避免覆盖主 route.php
                'path' => "backend/app/modules/{$mod}/routes/{$biz}.php",
                'content' => $this->renderRoutes(),
            ],
            [
                'template' => 'php/service.php.vm',
                'path' => "backend/app/modules/{$mod}/service/{$cls}Service.php",
                'content' => $this->renderService(),
            ],
            [
                'template' => 'php/validate.php.vm',
                'path' => "backend/app/modules/{$mod}/validate/{$cls}Validate.php",
                'content' => $this->renderValidate(),
            ],
            [
                'template' => 'vue/index.vue.vm',
                'path' => "admin-ruoyi/src/views/{$mod}/{$biz}/index.vue",
                'content' => $this->renderVue(),
            ],
            [
                'template' => 'js/api.js.vm',
                'path' => "admin-ruoyi/src/api/{$mod}/{$biz}.js",
                'content' => $this->renderApiJs(),
            ],
            [
                'template' => 'sql/menu.sql.vm',
                'path' => "sql/{$biz}_menu.sql",
                'content' => $this->renderSql(),
            ],
        ];
    }

    private function renderModel(): string
    {
        $casts = [];
        foreach ($this->columns as $col) {
            $cast = GenUtils::mapPhpCast((string) $col->java_type);
            if ($cast) {
                $casts[] = "        '{$col->column_name}' => '{$cast}',";
            }
        }
        $castsBlock = $casts === [] ? '' : "\n    protected \$type = [\n" . implode("\n", $casts) . "\n    ];\n";
        $comments = [];
        foreach ($this->columns as $c) {
            $comment = GenUtils::sanitizeComment((string) ($c->column_comment ?? ''));
            $comments[] = " * @property mixed \${$c->column_name} {$comment}";
        }
        $commentsBlock = implode("\n", $comments);

        return <<<PHP
<?php
declare(strict_types=1);

namespace app\\modules\\{$this->moduleName}\\model;

use app\\infrastructure\\database\\BaseModel;

/**
 * {$this->functionName}
 *
{$commentsBlock}
 *
 * @author {$this->author}
 */
class {$this->className} extends BaseModel
{
    protected \$name = '{$this->table->table_name}';
    protected \$pk = '{$this->pkColumn}';
{$castsBlock}}
PHP;
    }

    private function renderService(): string
    {
        $filterBlocks = [];
        foreach ($this->queryColumns() as $col) {
            $name = $col->column_name;
            $qt = strtoupper((string) ($col->query_type ?: 'EQ'));
            if ($qt === 'LIKE') {
                $filterBlocks[] = "        if (!empty(\$params['{$name}'])) {\n            \$query->whereLike('{$name}', '%' . \$params['{$name}'] . '%');\n        }";
            } elseif ($qt === 'BETWEEN') {
                $filterBlocks[] = "        if (!empty(\$params['begin_{$name}']) && !empty(\$params['end_{$name}'])) {\n            \$query->whereBetweenTime('{$name}', \$params['begin_{$name}'], \$params['end_{$name}']);\n        }";
            } else {
                $filterBlocks[] = "        if (isset(\$params['{$name}']) && \$params['{$name}'] !== '') {\n            \$query->where('{$name}', \$params['{$name}']);\n        }";
            }
        }
        $filterBlock = $filterBlocks === [] ? '' : "\n" . implode("\n", $filterBlocks) . "\n";

        $insertFields = [];
        $editFields = [];
        foreach ($this->columns as $c) {
            if ((string) $c->is_pk === '1') {
                continue;
            }
            if (in_array($c->column_name, ['create_by', 'create_time', 'update_by', 'update_time'], true)) {
                continue;
            }
            if ((string) $c->is_insert === '1') {
                $insertFields[] = "'{$c->column_name}'";
            }
            if ((string) $c->is_edit === '1') {
                $editFields[] = "'{$c->column_name}'";
            }
        }
        $insertList = implode(', ', $insertFields);
        $editList = implode(', ', $editFields);
        $mod = $this->moduleName;
        $cls = $this->className;
        $modelAlias = $cls . 'Model';
        $fnPhp = GenUtils::escapePhpSingleQuoted($this->functionName);

        return <<<PHP
<?php
declare(strict_types=1);

namespace app\\modules\\{$mod}\\service;

use app\\core\\exception\\BusinessException;
use app\\core\\BaseService;
use app\\modules\\{$mod}\\model\\{$cls} as {$modelAlias};

/** {$this->functionName}业务服务，统一维护查询和允许写入的字段。 */
class {$cls}Service extends BaseService
{
    /** 按筛选条件分页查询。 */
    public function list(array \$params, int \$pageNum, int \$pageSize): array
    {
        \$query = {$modelAlias}::order('{$this->pkColumn}', 'desc');
{$filterBlock}
        \$total = (clone \$query)->count();
        \$rows = \$query->page(\$pageNum, \$pageSize)->select()->toArray();
        return [\$rows, \$total];
    }

    /** 查询详情；不存在时返回 null，由接口决定响应。 */
    public function find(int \$id): ?array
    {
        return {$modelAlias}::find(\$id)?->toArray();
    }

    /** 创建记录；仅接受生成配置允许新增的字段。 */
    public function create(array \$data, string \$operator): void
    {
        \$model = new {$modelAlias}();
        \$this->fill(\$model, \$data, true);
        \$model->create_by = \$operator;
        \$model->save();
    }

    /** 更新记录，保留未提交字段并拒绝客户端伪造审计字段。 */
    public function update(array \$data, string \$operator): void
    {
        \$model = {$modelAlias}::find((int) (\$data['{$this->pkColumn}'] ?? 0));
        if (!\$model) {
            throw new BusinessException('{$fnPhp}不存在');
        }
        \$this->fill(\$model, \$data, false);
        \$model->update_by = \$operator;
        \$model->save();
    }

    /** 批量删除；空列表视为输入错误。 */
    public function remove(array \$ids): void
    {
        if (\$ids === []) {
            throw new BusinessException('请选择要删除的记录');
        }
        {$modelAlias}::whereIn('{$this->pkColumn}', \$ids)->delete();
    }

    /** 新增和修改采用各自字段白名单，防止误写内部字段。 */
    private function fill({$modelAlias} \$model, array \$data, bool \$creating): void
    {
        \$fields = \$creating ? [{$insertList}] : [{$editList}];
        foreach (\$fields as \$field) {
            if (array_key_exists(\$field, \$data)) {
                \$model->{\$field} = \$data[\$field];
            }
        }
    }
}
PHP;
    }

    /** 控制器模板只绑定参数、执行校验并转换响应。 */
    private function renderController(): string
    {
        $mod = $this->moduleName;
        $cls = $this->className;
        $fnPhp = GenUtils::escapePhpSingleQuoted($this->functionName);

        return <<<PHP
<?php
declare(strict_types=1);

namespace app\\modules\\{$mod}\\controller;

use app\\common\\utils\\CamelCase;
use app\\core\\BaseController;
use app\\modules\\{$mod}\\service\\{$cls}Service;
use app\\modules\\{$mod}\\validate\\{$cls}Validate;
use think\\App;

/** {$this->functionName}接口。 */
class {$cls}Controller extends BaseController
{
    // 由 ThinkPHP 容器装配业务服务，生成后的模块可以继续注入其他依赖。
    public function __construct(
        App \$app,
        private {$cls}Service \$service,
    ) {
        parent::__construct(\$app);
    }

    public function list()
    {
        \$params = CamelCase::requestToSnake(\$this->request->param());
        [\$rows, \$total] = \$this->service->list(\$params, \$this->pageNum(), \$this->pageSize());
        return \$this->table(\$rows, \$total);
    }

    public function getInfo(\$id)
    {
        \$row = \$this->service->find((int) \$id);
        return \$row !== null ? \$this->data(\$row) : \$this->error('{$fnPhp}不存在');
    }

    public function add()
    {
        \$data = CamelCase::requestToSnake(\$this->request->post());
        \$this->validate(\$data, {$cls}Validate::class . '.add');
        \$this->service->create(\$data, \$this->getUsername());
        return \$this->success();
    }

    public function edit()
    {
        \$data = CamelCase::requestToSnake(\$this->request->put());
        \$this->validate(\$data, {$cls}Validate::class . '.edit');
        \$this->service->update(\$data, \$this->getUsername());
        return \$this->success();
    }

    public function remove(\$ids)
    {
        \$idList = array_values(array_filter(array_map('intval', explode(',', (string) \$ids))));
        \$this->service->remove(\$idList);
        return \$this->success();
    }
}
PHP;
    }

    /** 根据字段用途生成独立校验器，后端不依赖浏览器表单校验。 */
    private function renderValidate(): string
    {
        $rules = ["        '{$this->pkColumn}' => 'require|integer|gt:0',"];
        $insert = [];
        $edit = ["'{$this->pkColumn}'"];
        foreach ($this->columns as $column) {
            $name = (string) $column->column_name;
            if ((string) $column->is_pk === '1'
                || in_array($name, ['create_by', 'create_time', 'update_by', 'update_time'], true)) {
                continue;
            }
            $canInsert = (string) $column->is_insert === '1';
            $canEdit = (string) $column->is_edit === '1';
            if (!$canInsert && !$canEdit) {
                continue;
            }
            $checks = [];
            if ((string) $column->is_required === '1') {
                $checks[] = 'require';
            }
            $cast = GenUtils::mapPhpCast((string) $column->java_type);
            $typeRule = match ($cast) {
                'integer' => 'integer',
                'float' => 'float',
                'boolean' => 'boolean',
                'array' => 'array',
                default => '',
            };
            if ($typeRule !== '') {
                $checks[] = $typeRule;
            }
            if (preg_match('/^(?:var)?char\((\d+)\)/i', (string) $column->column_type, $matches)) {
                $checks[] = 'max:' . $matches[1];
            }
            if ($checks !== []) {
                $rules[] = "        '{$name}' => '" . implode('|', $checks) . "',";
            }
            if ($canInsert) {
                $insert[] = "'{$name}'";
            }
            if ($canEdit) {
                $edit[] = "'{$name}'";
            }
        }
        $ruleBlock = implode("\n", $rules);
        $insertList = implode(', ', $insert);
        $editList = implode(', ', $edit);

        return <<<PHP
<?php
declare(strict_types=1);

namespace app\\modules\\{$this->moduleName}\\validate;

use think\\Validate;

/** {$this->functionName}输入校验；新增和修改独立限定字段。 */
class {$this->className}Validate extends Validate
{
    protected \$rule = [
{$ruleBlock}
    ];

    public function sceneAdd()
    {
        return \$this->only([{$insertList}]);
    }

    public function sceneEdit()
    {
        return \$this->only([{$editList}]);
    }
}
PHP;
    }

    private function renderRoutes(): string
    {
        $base = "{$this->moduleName}/{$this->businessName}";
        $cls = $this->className;
        $mod = $this->moduleName;
        $perm = "{$this->moduleName}:{$this->businessName}";

        return <<<PHP
<?php
declare(strict_types=1);

use app\\modules\\system\\middleware\\AuthMiddleware;
use app\\infrastructure\\logging\\OperLogMiddleware;
use app\\modules\\system\\middleware\\PermissionMiddleware as Perm;
use app\\modules\\{$mod}\\controller\\{$cls}Controller;
use think\\facade\\Route;

// 模块路由片段：route/app.php 会自动加载 app/modules/*/routes/*.php
Route::group(function () {
    Route::get('{$base}/list', {$cls}Controller::class . '@list')->middleware(Perm::class, '{$perm}:list');
    Route::get('{$base}/:id', {$cls}Controller::class . '@getInfo')->middleware(Perm::class, '{$perm}:query');
    Route::post('{$base}', {$cls}Controller::class . '@add')->middleware(Perm::class, '{$perm}:add');
    Route::put('{$base}', {$cls}Controller::class . '@edit')->middleware(Perm::class, '{$perm}:edit');
    Route::delete('{$base}/:ids', {$cls}Controller::class . '@remove')->middleware(Perm::class, '{$perm}:remove');
})->middleware([AuthMiddleware::class, OperLogMiddleware::class]);
PHP;
    }

    private function renderApiJs(): string
    {
        $base = "/{$this->moduleName}/{$this->businessName}";
        $cls = $this->className;
        $pk = $this->pkField;

        return <<<JS
import request from '@/utils/request'

export function list{$cls}(query) {
  return request({
    url: '{$base}/list',
    method: 'get',
    params: query
  })
}

export function get{$cls}({$pk}) {
  return request({
    url: '{$base}/' + {$pk},
    method: 'get'
  })
}

export function add{$cls}(data) {
  return request({
    url: '{$base}',
    method: 'post',
    data: data
  })
}

export function update{$cls}(data) {
  return request({
    url: '{$base}',
    method: 'put',
    data: data
  })
}

export function del{$cls}({$pk}) {
  return request({
    url: '{$base}/' + {$pk},
    method: 'delete'
  })
}
JS;
    }

    private function renderVue(): string
    {
        $perm = "{$this->moduleName}:{$this->businessName}";
        $dictTypes = [];
        foreach ($this->columns as $c) {
            if ($c->dict_type) {
                $dictTypes[$c->dict_type] = true;
            }
        }
        $dictKeys = array_keys($dictTypes);
        $dictUse = $dictKeys === []
            ? ''
            : "const { " . implode(', ', $dictKeys) . " } = proxy.useDict('" . implode("', '", $dictKeys) . "')\n";

        $queryItems = '';
        $qi = 0;
        foreach ($this->queryColumns() as $col) {
            if ($qi++ >= 3) {
                break;
            }
            $label = GenUtils::escapeVueAttr((string) ($col->column_comment ?: $col->java_field));
            $field = $col->java_field;
            if (in_array($col->html_type, ['select', 'radio'], true) && $col->dict_type) {
                $queryItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-select v-model="queryParams.{$field}" placeholder="{$label}" clearable style="width: 200px">
               <el-option v-for="dict in {$col->dict_type}" :key="dict.value" :label="dict.label" :value="dict.value" />
            </el-select>
         </el-form-item>
VUE;
            } else {
                $queryItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-input v-model="queryParams.{$field}" placeholder="请输入{$label}" clearable style="width: 200px" @keyup.enter="handleQuery" />
         </el-form-item>
VUE;
            }
        }

        $tableCols = '';
        foreach ($this->listColumns() as $col) {
            $label = GenUtils::escapeVueAttr((string) ($col->column_comment ?: $col->java_field));
            $field = $col->java_field;
            if ($col->dict_type) {
                $tableCols .= <<<VUE

         <el-table-column label="{$label}" align="center" prop="{$field}">
            <template #default="scope">
               <dict-tag :options="{$col->dict_type}" :value="scope.row.{$field}" />
            </template>
         </el-table-column>
VUE;
            } elseif ($col->html_type === 'datetime' || GenUtils::isDateType((string) $col->java_type)) {
                $tableCols .= <<<VUE

         <el-table-column label="{$label}" align="center" prop="{$field}" width="180">
            <template #default="scope">
               <span>{{ parseTime(scope.row.{$field}) }}</span>
            </template>
         </el-table-column>
VUE;
            } else {
                $tableCols .= <<<VUE

         <el-table-column label="{$label}" align="center" prop="{$field}" :show-overflow-tooltip="true" />
VUE;
            }
        }

        $formItems = '';
        foreach ($this->formColumns() as $col) {
            $label = GenUtils::escapeVueAttr((string) ($col->column_comment ?: $col->java_field));
            $field = $col->java_field;
            $html = $col->html_type ?: 'input';
            if ($html === 'textarea') {
                $formItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-input v-model="form.{$field}" type="textarea" placeholder="请输入{$label}" />
         </el-form-item>
VUE;
            } elseif ($html === 'radio' && $col->dict_type) {
                $formItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-radio-group v-model="form.{$field}">
               <el-radio v-for="dict in {$col->dict_type}" :key="dict.value" :value="dict.value">{{ dict.label }}</el-radio>
            </el-radio-group>
         </el-form-item>
VUE;
            } elseif ($html === 'select' && $col->dict_type) {
                $formItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-select v-model="form.{$field}" placeholder="请选择{$label}">
               <el-option v-for="dict in {$col->dict_type}" :key="dict.value" :label="dict.label" :value="dict.value" />
            </el-select>
         </el-form-item>
VUE;
            } elseif ($html === 'datetime') {
                $formItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-date-picker clearable v-model="form.{$field}" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="请选择{$label}" />
         </el-form-item>
VUE;
            } else {
                $formItems .= <<<VUE

         <el-form-item label="{$label}" prop="{$field}">
            <el-input v-model="form.{$field}" placeholder="请输入{$label}" />
         </el-form-item>
VUE;
            }
        }

        $queryParamsFields = implode("\n", array_map(fn($c) => "    {$c->java_field}: undefined,", $this->queryColumns()));
        $resetFields = implode("\n", array_map(fn($c) => "    {$c->java_field}: undefined,", $this->formColumns()));
        $rules = implode("\n", array_map(
            function ($c) {
                $msg = GenUtils::escapeJsDoubleQuoted((string) ($c->column_comment ?: $c->java_field) . '不能为空');
                return "    {$c->java_field}: [{ required: true, message: \"{$msg}\", trigger: \"blur\" }],";
            },
            array_values(array_filter($this->formColumns(), fn($c) => (string) $c->is_required === '1'))
        ));
        $scriptName = StringUtils::toPascalCase($this->businessName);
        $biz = $this->businessName;
        $cls = $this->className;
        $pk = $this->pkField;
        $fnJs = GenUtils::escapeJsDoubleQuoted($this->functionName);
        $fnJsSingle = GenUtils::escapeJsSingleQuoted($this->functionName);

        return <<<VUE
<template>
   <div class="app-container">
      <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch">{$queryItems}
         <el-form-item>
            <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" @click="resetQuery">重置</el-button>
         </el-form-item>
      </el-form>

      <el-row :gutter="10" class="mb8">
         <el-col :span="1.5">
            <el-button type="primary" plain icon="Plus" @click="handleAdd" v-hasPermi="['{$perm}:add']">新增</el-button>
         </el-col>
         <el-col :span="1.5">
            <el-button type="success" plain icon="Edit" :disabled="single" @click="handleUpdate" v-hasPermi="['{$perm}:edit']">修改</el-button>
         </el-col>
         <el-col :span="1.5">
            <el-button type="danger" plain icon="Delete" :disabled="multiple" @click="handleDelete" v-hasPermi="['{$perm}:remove']">删除</el-button>
         </el-col>
         <right-toolbar v-model:showSearch="showSearch" @queryTable="getList" />
      </el-row>

      <el-table v-loading="loading" :data="{$biz}List" @selection-change="handleSelectionChange">
         <el-table-column type="selection" width="55" align="center" />{$tableCols}
         <el-table-column label="操作" align="center" class-name="small-padding fixed-width" width="160">
            <template #default="scope">
               <el-button link type="primary" icon="Edit" @click="handleUpdate(scope.row)" v-hasPermi="['{$perm}:edit']">修改</el-button>
               <el-button link type="primary" icon="Delete" @click="handleDelete(scope.row)" v-hasPermi="['{$perm}:remove']">删除</el-button>
            </template>
         </el-table-column>
      </el-table>

      <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

      <el-dialog :title="title" v-model="open" width="500px" append-to-body>
         <el-form ref="{$biz}Ref" :model="form" :rules="rules" label-width="100px">{$formItems}
         </el-form>
         <template #footer>
            <div class="dialog-footer">
               <el-button type="primary" @click="submitForm">确 定</el-button>
               <el-button @click="cancel">取 消</el-button>
            </div>
         </template>
      </el-dialog>
   </div>
</template>

<script setup name="{$scriptName}">
import { list{$cls}, get{$cls}, del{$cls}, add{$cls}, update{$cls} } from "@/api/{$this->moduleName}/{$biz}"

const { proxy } = getCurrentInstance()
{$dictUse}
const {$biz}List = ref([])
const open = ref(false)
const loading = ref(true)
const showSearch = ref(true)
const ids = ref([])
const single = ref(true)
const multiple = ref(true)
const total = ref(0)
const title = ref("")

const data = reactive({
  form: {},
  queryParams: {
    pageNum: 1,
    pageSize: 10,
{$queryParamsFields}
  },
  rules: {
{$rules}
  }
})

const { queryParams, form, rules } = toRefs(data)

function getList() {
  loading.value = true
  list{$cls}(queryParams.value).then(response => {
    {$biz}List.value = response.rows
    total.value = response.total
    loading.value = false
  })
}

function cancel() {
  open.value = false
  reset()
}

function reset() {
  form.value = {
    {$pk}: undefined,
{$resetFields}
  }
  proxy.resetForm("{$biz}Ref")
}

function handleQuery() {
  queryParams.value.pageNum = 1
  getList()
}

function resetQuery() {
  proxy.resetForm("queryRef")
  handleQuery()
}

function handleSelectionChange(selection) {
  ids.value = selection.map(item => item.{$pk})
  single.value = selection.length != 1
  multiple.value = !selection.length
}

function handleAdd() {
  reset()
  open.value = true
  title.value = "添加{$fnJs}"
}

function handleUpdate(row) {
  reset()
  const id = row.{$pk} || ids.value
  get{$cls}(id).then(response => {
    form.value = response.data
    open.value = true
    title.value = "修改{$fnJs}"
  })
}

function submitForm() {
  proxy.\$refs["{$biz}Ref"].validate(valid => {
    if (valid) {
      if (form.value.{$pk} != undefined) {
        update{$cls}(form.value).then(() => {
          proxy.\$modal.msgSuccess("修改成功")
          open.value = false
          getList()
        })
      } else {
        add{$cls}(form.value).then(() => {
          proxy.\$modal.msgSuccess("新增成功")
          open.value = false
          getList()
        })
      }
    }
  })
}

function handleDelete(row) {
  const {$pk}s = row.{$pk} || ids.value
  proxy.\$modal.confirm('是否确认删除{$fnJsSingle}编号为"' + {$pk}s + '"的数据项？').then(function () {
    return del{$cls}({$pk}s)
  }).then(() => {
    getList()
    proxy.\$modal.msgSuccess("删除成功")
  }).catch(() => {})
}

getList()
</script>
VUE;
    }

    private function renderSql(): string
    {
        $options = GenUtils::decodeOptions($this->table->options);
        $parentId = (int) ($options['parentMenuId'] ?? 0);
        $perm = "{$this->moduleName}:{$this->businessName}";
        $path = $this->businessName;
        $component = "{$this->moduleName}/{$this->businessName}/index";
        $menuName = GenUtils::escapeSqlLiteral($this->functionName);
        $menuRemark = GenUtils::escapeSqlLiteral($this->functionName . '菜单');

        // 优先沿用父菜单的业务模块。顶级菜单或公共父菜单下的页面归入系统模块，便于后台维护。
        $moduleIdSql = <<<SQL
COALESCE(
    (SELECT NULLIF(module_id, 0) FROM sys_menu WHERE menu_id = {$parentId}),
    (SELECT module_id FROM sys_module WHERE module_code = 'system')
)
SQL;

        if ($this->databaseType === 'pgsql') {
            // 直接使用新增菜单返回的 ID，确保按钮挂到同一语句创建的菜单下。
            return <<<SQL
-- {$this->functionName}菜单
WITH parent_menu AS (
    INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, is_frame, is_cache,
                          menu_type, visible, status, perms, icon, create_by, create_time, remark, module_id)
    VALUES ('{$menuName}', {$parentId}, 1, '{$path}', '{$component}', 1, 0,
            'C', '0', '0', '{$perm}:list', '#', 'admin', CURRENT_TIMESTAMP, '{$menuRemark}', {$moduleIdSql})
    RETURNING menu_id, module_id
)
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, is_frame, is_cache,
                      menu_type, visible, status, perms, icon, create_by, create_time, remark, module_id)
SELECT button.name, parent_menu.menu_id, button.order_num, '#', '', 1, 0, 'F', '0', '0',
       button.permission, '#', 'admin', CURRENT_TIMESTAMP, '', parent_menu.module_id
FROM parent_menu
CROSS JOIN (VALUES
    ('{$menuName}查询', 1, '{$perm}:query'),
    ('{$menuName}新增', 2, '{$perm}:add'),
    ('{$menuName}修改', 3, '{$perm}:edit'),
    ('{$menuName}删除', 4, '{$perm}:remove')
) AS button(name, order_num, permission);
SQL;
        }

        return <<<SQL
-- {$this->functionName}菜单
SET @moduleId = {$moduleIdSql};
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, is_frame, is_cache,
                      menu_type, visible, status, perms, icon, create_by, create_time, remark, module_id)
VALUES ('{$menuName}', {$parentId}, 1, '{$path}', '{$component}', 1, 0,
        'C', '0', '0', '{$perm}:list', '#', 'admin', sysdate(), '{$menuRemark}', @moduleId);

SET @parentId = LAST_INSERT_ID();
INSERT INTO sys_menu (menu_name, parent_id, order_num, path, component, is_frame, is_cache,
                      menu_type, visible, status, perms, icon, create_by, create_time, remark, module_id)
VALUES
('{$menuName}查询', @parentId, 1, '#', '', 1, 0, 'F', '0', '0', '{$perm}:query', '#', 'admin', sysdate(), '', @moduleId),
('{$menuName}新增', @parentId, 2, '#', '', 1, 0, 'F', '0', '0', '{$perm}:add', '#', 'admin', sysdate(), '', @moduleId),
('{$menuName}修改', @parentId, 3, '#', '', 1, 0, 'F', '0', '0', '{$perm}:edit', '#', 'admin', sysdate(), '', @moduleId),
('{$menuName}删除', @parentId, 4, '#', '', 1, 0, 'F', '0', '0', '{$perm}:remove', '#', 'admin', sysdate(), '', @moduleId);
SQL;
    }

    /** @return list<GenTableColumn> */
    private function queryColumns(): array
    {
        return array_values(array_filter($this->columns, fn($c) => (string) $c->is_query === '1'));
    }

    /** @return list<GenTableColumn> */
    private function listColumns(): array
    {
        return array_values(array_filter($this->columns, fn($c) => (string) $c->is_list === '1'));
    }

    /** @return list<GenTableColumn> */
    private function formColumns(): array
    {
        return array_values(array_filter(
            $this->columns,
            fn($c) => (string) $c->is_pk !== '1' && ((string) $c->is_insert === '1' || (string) $c->is_edit === '1')
        ));
    }
}
