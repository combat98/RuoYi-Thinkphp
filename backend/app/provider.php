<?php
use app\core\exception\ExceptionHandle;
use app\core\http\Request;

// 容器 Provider 定义
return [
    'think\Request'          => Request::class,
    'think\exception\Handle' => ExceptionHandle::class,
];
