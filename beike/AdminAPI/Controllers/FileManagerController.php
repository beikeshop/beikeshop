<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\UploadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FileManagerController
{
    protected $fileManagerService;

    public function __construct()
    {
        $class = hook_filter('controller.file_manager.construct', \Beike\Admin\Services\FileManagerService::class);

        $this->fileManagerService = new $class;
    }

    public function index()
    {
        $uploadMaxFilesize = ini_get('upload_max_filesize');

        return hook_filter('admin_api.file_manager.index.data', [
            'directories'     => $this->fileManagerService->getDirectories(),
            'max_size_bytes'  => $this->convertToBytes($uploadMaxFilesize),
            'upload_max_size' => $uploadMaxFilesize,
        ]);
    }

    public function files(Request $request)
    {
        return hook_filter('admin_api.file_manager.files.data', $this->fileManagerService->getFiles(
            $request->get('base_folder'),
            $request->get('keyword'),
            $request->get('sort', 'created'),
            $request->get('order', 'desc'),
            (int) $request->get('page'),
            (int) $request->get('per_page')
        ));
    }

    public function directories()
    {
        return hook_filter('admin_api.file_manager.directories.data', $this->fileManagerService->getDirectories());
    }

    public function createDirectory(Request $request): JsonResponse
    {
        try {
            $this->fileManagerService->createDirectory($request->get('name'));

            return json_success(trans('common.created_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function upload(UploadRequest $request): array
    {
        $file     = $request->file('file');
        $savePath = $request->get('path');
        $origin   = $file->getClientOriginalName();
        $fileData = $this->fileManagerService->uploadFile($file, $savePath, $origin);

        return [
            'name'  => basename($fileData['path']),
            'url'   => $fileData['url'],
            'path'  => $fileData['path'],
            'files' => $this->fileManagerService->getFiles($savePath, null, 'created', 'desc', 1, 20),
        ];
    }

    public function rename(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'origin_name' => 'required|string|max:255',
                'new_name'    => 'required|string|max:255',
            ]);

            $originPath = $request->get('origin_name');
            $newName    = $request->get('new_name');

            if (str_contains($originPath, '..') || str_contains($newName, '..')) {
                throw new \Exception(trans('admin/file_manager.invalid_path'));
            }

            if (! $this->isValidFileName($newName)) {
                throw new \Exception(trans('admin/file_manager.invalid_filename'));
            }

            $this->fileManagerService->updateName($originPath, $newName);

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroyFiles(Request $request): JsonResponse
    {
        try {
            $requestData = $request->all();
            $basePath    = $requestData['path'] ?? '';
            $files       = $requestData['files'] ?? [];

            if (! is_string($basePath) || str_contains($basePath, '..')) {
                throw new \Exception(trans('admin/file_manager.invalid_path'));
            }

            if (! is_array($files)) {
                throw new \Exception(trans('admin/file_manager.invalid_files_parameter'));
            }

            foreach ($files as $file) {
                if (! is_string($file) || ! $this->isValidFileName($file)) {
                    throw new \Exception(trans('admin/file_manager.invalid_filename'));
                }
            }

            $this->fileManagerService->deleteFiles($basePath, $files);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroyDirectories(Request $request): JsonResponse
    {
        try {
            $this->fileManagerService->deleteDirectoryOrFile($request->get('name'));

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function moveDirectories(Request $request): JsonResponse
    {
        try {
            $this->fileManagerService->moveDirectory($request->get('source_path'), $request->get('dest_path'));

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function moveFiles(Request $request): JsonResponse
    {
        try {
            $this->fileManagerService->moveFiles($request->get('images'), $request->get('dest_path'));

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    private function isValidFileName(string $fileName): bool
    {
        if (strlen($fileName) > 255 || empty(trim($fileName))) {
            return false;
        }

        if (preg_match('#[<>:"|?*\\x00-\\x1f]#', $fileName)) {
            return false;
        }

        if (str_contains($fileName, '..') || str_contains($fileName, '/') || str_contains($fileName, '\\')) {
            return false;
        }

        $reservedNames  = ['CON', 'PRN', 'AUX', 'NUL', 'COM1', 'COM2', 'COM3', 'COM4', 'COM5', 'COM6', 'COM7', 'COM8', 'COM9', 'LPT1', 'LPT2', 'LPT3', 'LPT4', 'LPT5', 'LPT6', 'LPT7', 'LPT8', 'LPT9'];
        $nameWithoutExt = pathinfo($fileName, PATHINFO_FILENAME);
        if (in_array(strtoupper($nameWithoutExt), $reservedNames)) {
            return false;
        }

        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        if (! empty($extension)) {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'txt', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
            if (! in_array(strtolower($extension), $allowedExtensions)) {
                return false;
            }
        }

        return true;
    }

    private function convertToBytes($sizeStr)
    {
        $sizeStr = trim($sizeStr);
        $last    = strtolower($sizeStr[strlen($sizeStr) - 1]);
        $val     = substr($sizeStr, 0, -1);

        switch ($last) {
            case 'g':
                $val *= 1024 * 1024 * 1024;
                break;
            case 'm':
                $val *= 1024 * 1024;
                break;
            case 'k':
                $val *= 1024;
                break;
        }

        return $val;
    }
}
