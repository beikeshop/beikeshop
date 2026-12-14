<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Admin\Services\FileManagerService;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ProductImageUploadTool extends BaseTool
{
    private const MAX_IMAGE_BYTES = 20 * 1024 * 1024;

    public function description(): string
    {
        return '上传一张商品图片。将图片文件内容编码为 Base64，上传后将返回的 path 填入 product_create 或 product_update 的 images。';
    }

    public function schema($schema): array
    {
        return [
            'name'           => $schema->string()->description('图片文件名，例如 photo.jpg')->required(),
            'content_base64' => $schema->string()->description('图片的 Base64 内容，不带 data URI 前缀。支持 JPG、PNG、GIF、WebP，原文件最大 20 MB。')->required(),
        ];
    }

    protected function checkPermission(array $input = []): void
    {
        $this->assertMcpToolAllowed();
    }

    protected function doHandle(array $input): mixed
    {
        $data = validator($input, [
            'name'           => ['required', 'string', 'max:255'],
            'content_base64' => ['required', 'string', 'max:' . (4 * (int) ceil(self::MAX_IMAGE_BYTES / 3))],
        ])->validate();

        $content = base64_decode($data['content_base64'], true);
        if ($content === false || strlen($content) > self::MAX_IMAGE_BYTES) {
            return $this->toolResponse(false, null, '图片 Base64 无效或超过 20 MB', ToolResponseCode::PARAM_ERROR);
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'mcp-product-image-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('无法创建图片临时文件');
        }

        try {
            if (file_put_contents($temporaryPath, $content) !== strlen($content)) {
                throw new \RuntimeException('无法写入图片临时文件');
            }

            $file = new UploadedFile($temporaryPath, $data['name'], test: true);
            validator(['file' => $file], [
                'file' => 'required|file|mimes:jpg,jpeg,png,gif,webp|extensions:jpg,jpeg,png,gif,webp',
            ])->validate();

            $class       = hook_filter('controller.file_manager.construct', FileManagerService::class);
            $fileManager = new $class;
            $image       = $fileManager->uploadFile($file, 'products/mcp', Str::uuid() . '.' . $file->guessExtension());
            if ($image['path'] === 'image/catalog/') {
                throw new \RuntimeException('无法保存图片');
            }

            return $this->toolResponse(true, $image, type: TypeInferenceRules::TYPE_TEXT);
        } finally {
            unlink($temporaryPath);
        }
    }
}
