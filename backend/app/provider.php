<?php
use app\core\ExceptionHandle;
use app\core\Request;

// 容器 Provider 定义
return [
    'think\Request'          => Request::class,
    'think\exception\Handle' => ExceptionHandle::class,
];
