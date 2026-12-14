<?php

namespace Beike\Admin\Http\Controllers;

use Beike\Services\RemoteImageService;
use Beike\Services\SecureUploadService;
use Illuminate\Http\Request;

class FileController extends Controller
{
    public function store(Request $request)
    {
        // 验证请求参数
        $request->validate([
            'file' => 'required|file',
            'type' => 'required|string|alpha_dash|max:255',
        ]);

        $file = $request->file('file');
        $type = $request->get('type');

        if (! isset(SecureUploadService::ADMIN_TYPES[$type])) {
            throw new \Exception(trans('admin/file_manager.invalid_upload_type'));
        }

        // 清理类型参数，防止路径遍历
        $type = $this->sanitizeType($type);

        $path = app(SecureUploadService::class)->store($file, $type, 'upload', SecureUploadService::ADMIN_TYPES[$type]);

        $data = [
            'url'   => asset('upload/' . $path),
            'value' => 'upload/' . $path,
        ];

        $data = hook_filter('file.store.data', $data);

        // 记录上传日志
        \Log::info('File uploaded', [
            'original_name' => $file->getClientOriginalName(),
            'path'          => $path,
            'type'          => $type,
            'user_id'       => auth()->id(),
            'ip'            => $request->ip(),
        ]);

        return json_success(trans('shop/file.uploaded_success'), $data);
    }

    /**
     * 清理类型参数
     */
    private function sanitizeType(string $type): string
    {
        // 移除危险字符
        $type = preg_replace('/[^a-zA-Z0-9_-]/', '', $type);

        // 防止路径遍历
        $type = str_replace(['..', '/', '\\'], '', $type);

        return $type;
    }

    public function catchImages(Request $request)
    {
        $request->validate([
            'source'   => 'present|array|max:10',
            'source.*' => 'required|string|max:2048',
            'type'     => 'sometimes|in:image',
        ]);

        $images  = [];
        $service = new RemoteImageService;
        foreach (array_unique($request->input('source')) as $url) {
            $image = ['url' => $url, 'path' => $url, 'origin' => $url];

            try {
                $path          = $service->download($url);
                $image['url']  = asset($path);
                $image['path'] = $path;
            } catch (\Throwable $e) {
                // Keep the original editor image when fetching is unsafe or unavailable.
            }
            $images[] = $image;
        }

        return json_success(trans('common.success'), $images);
    }
}
