<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\core\BaseController;

/**
 * 通用上传（富文本 / FileUpload 组件）
 */
class CommonController extends BaseController
{
    #[OperLog('通用上传', 1)]
    public function upload()
    {
        $file = $this->request->file('file');
        if (!$file) {
            return $this->error('上传文件不能为空');
        }
        $maxBytes = 5 * 1024 * 1024;
        if ((int) $file->getSize() > $maxBytes) {
            return $this->error('文件大小不能超过 5MB');
        }
        $ext = strtolower((string) $file->extension());
        // 禁止 svg：可携带脚本，同源打开会造成存储型 XSS / Token 窃取
        $allowedExt = [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'pdf',
        ];
        if (!in_array($ext, $allowedExt, true)) {
            return $this->error('文件类型不正确');
        }

        $tmp = (string) $file->getPathname();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $imageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
        $imageMime = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png'  => ['png'],
            'image/gif'  => ['gif'],
            'image/webp' => ['webp'],
            'image/bmp'  => ['bmp'],
            'image/x-ms-bmp' => ['bmp'],
        ];
        $docMime = [
            'doc'  => ['application/msword', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'xls'  => ['application/vnd.ms-excel', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
            'ppt'  => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
            'txt'  => ['text/plain', 'text/plain; charset=utf-8', 'application/octet-stream'],
            'pdf'  => ['application/pdf', 'application/octet-stream'],
        ];

        if (in_array($ext, $imageExt, true)) {
            if (!isset($imageMime[$mime]) || !in_array($ext, $imageMime[$mime], true)) {
                return $this->error('文件内容与扩展名不匹配');
            }
            if (@getimagesize($tmp) === false) {
                return $this->error('非法的图片文件');
            }
        } else {
            $ok = $docMime[$ext] ?? [];
            // MIME 检测在部分环境下不稳定，放宽为：合法扩展名 + 非空内容
            if ($ok !== [] && !in_array($mime, $ok, true) && !str_starts_with($mime, 'text/')) {
                // 仍允许常见的 zip/ole 容器误报
                if (!in_array($mime, ['application/zip', 'application/x-zip-compressed', 'application/CDFV2', 'application/octet-stream'], true)) {
                    return $this->error('文件内容与扩展名不匹配');
                }
            }
        }

        $savename = \think\facade\Filesystem::disk('public')->putFile('upload', $file, function () {
            return date('Ymd') . '/' . bin2hex(random_bytes(8));
        });
        if ($savename === false || $savename === '') {
            return $this->error('上传失败');
        }
        $url = '/storage/' . str_replace('\\', '/', (string) $savename);
        return $this->raw([
            'code' => 200,
            'msg' => '操作成功',
            'url' => $url,
            'fileName' => $url,
            'newFileName' => basename((string) $savename),
            'originalFilename' => (string) $file->getOriginalName(),
        ]);
    }
}
