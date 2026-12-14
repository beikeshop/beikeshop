<?php

/**
 * ImageService.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-07-12 17:30:20
 * @modified   2022-07-12 17:30:20
 */

namespace Beike\Services;

use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;

class ImageService
{
    private $image;

    private $imagePath;

    private $placeholderImage = 'image/placeholder.png';

    /**
     * @param             $image
     * @throws \Exception
     */
    public function __construct($image)
    {
        $this->placeholderImage = system_setting('base.placeholder');
        $this->image            = $image ?: $this->placeholderImage;
        $this->imagePath        = public_path($this->image);
    }

    /**
     * 设置插件目录名称
     * @param $dirName
     * @return $this
     */
    public function setPluginDirName($dirName): static
    {
        $originImage = $this->image;
        if ($this->image == $this->placeholderImage) {
            return $this;
        }

        $this->imagePath = plugin_path("{$dirName}/Static") . $originImage;
        if (file_exists($this->imagePath)) {
            $this->image = Str::snake('plugin/' . $dirName . $originImage);
        } else {
            $this->image     = $this->placeholderImage;
            $this->imagePath = public_path($this->image);
        }

        return $this;
    }

    /**
     * 生成并获取缩略图
     * @param int $width
     * @param int $height
     * @return string
     */
    public function resize(int $width = 100, int $height = 100): string
    {
        try {
            if (! file_exists($this->imagePath)) {
                $this->image     = $this->placeholderImage;
                $this->imagePath = public_path($this->image);
            }
            if (! file_exists($this->imagePath)) {
                return '';
            }

            $extension = pathinfo($this->imagePath, PATHINFO_EXTENSION);
            $newImage  = 'cache/' . mb_substr($this->image, 0, mb_strrpos($this->image, '.')) . '-' . $width . 'x' . $height . '.' . $extension;

            $newImagePath = public_path($newImage);
            if (! is_file($newImagePath) || (filemtime($this->imagePath) > filemtime($newImagePath))) {
                ini_set('memory_limit', '-1');
                create_directories(dirname($newImage));

                $manager = new ImageManager(new Driver());
                $img     = $manager->read($this->imagePath);
                $img->scaleDown($width, $height);

                $canvas = $manager->create($width, $height);
                $canvas->place($img, 'center');
                $canvas->save($newImagePath);
            }

            $data = [
                'image'    => $this->image,
                'newImage' => $newImage,
            ];
            $data     = hook_filter('service.image.resize', $data);
            $newImage = $data['newImage'];

            return asset($newImage);
        } catch (DecoderException $e) {
            return $this->originUrl();
        }
    }

    /**
     * 生成并缓存等比缩放图片，返回浏览器可选择的宽度候选。
     */
    public function responsiveSrcset(): string
    {
        $extension = strtolower(pathinfo($this->imagePath, PATHINFO_EXTENSION));
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp']) || ! is_file($this->imagePath)) {
            return '';
        }

        $size = @getimagesize($this->imagePath);
        if (! $size) {
            return '';
        }

        // Animated WebP must keep its original frames.
        // VP8X flags record animation without reading the entire image.
        $header = $extension == 'webp' ? file_get_contents($this->imagePath, false, null, 0, 21) : '';
        if (strlen($header) == 21 && substr($header, 12, 4) == 'VP8X' && (ord($header[20]) & 2)) {
            return '';
        }

        $widths   = array_filter([480, 768, 1024, 1440, 1920], fn ($width) => $width < $size[0]);
        $sources  = [];
        $image    = null;
        $modified = filemtime($this->imagePath);
        // srcset uses whitespace and commas as separators, including inside filenames.
        $encodeUrl = fn (string $url) => str_replace([' ', "\t", "\n", "\r", "\f", ','], ['%20', '%09', '%0A', '%0D', '%0C', '%2C'], $url);

        try {
            foreach ($widths as $width) {
                $path   = 'cache/' . ltrim(pathinfo($this->image, PATHINFO_DIRNAME), '/') . '/' . pathinfo($this->image, PATHINFO_FILENAME) . '-width-' . $width . '.' . $extension;
                $target = public_path($path);
                if (! is_file($target) || filemtime($target) < $modified) {
                    $image ??= (new ImageManager(new Driver))->read($this->imagePath);
                    create_directories(dirname($path));
                    $temporary = tempnam(dirname($target), 'responsive-');

                    try {
                        (clone $image)->scaleDown(width: $width)->encodeByExtension($extension)->save($temporary);
                        chmod($temporary, 0644);
                        rename($temporary, $target);
                    } finally {
                        if (is_file($temporary)) {
                            unlink($temporary);
                        }
                    }
                }
                $sources[] = $encodeUrl(asset($path)) . '?v=' . $modified . ' ' . $width . 'w';
            }
        } catch (\Throwable $e) {
            report($e);

            return '';
        }

        $sources[] = $encodeUrl($this->originUrl()) . ' ' . $size[0] . 'w';

        return implode(', ', $sources);
    }

    /**
     * 获取原图地址
     */
    public function originUrl(): string
    {
        return asset($this->image);
    }
}
