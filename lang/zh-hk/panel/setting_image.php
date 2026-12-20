<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => '圖片填充背景顏色',
    'image_pad_color_desc'                => '使用填充模式時的背景顏色（十六進制顏色，例如 #ffffff 表示白色）',
    'image_resize_mode'                   => '圖片縮放模式',
    'image_resize_mode_contain'           => '包含模式 (Contain)',
    'image_resize_mode_contain_desc'      => '保持寬高比，縮放以完全包含在目標尺寸內，可能會有留白',
    'image_resize_mode_cover'             => '覆蓋模式 (Cover)',
    'image_resize_mode_cover_desc'        => '保持寬高比，縮放以完全填充目標尺寸，可能會裁剪圖片的部分內容',
    'image_resize_mode_height_cover'      => '高度覆蓋 (Height Cover)',
    'image_resize_mode_height_cover_desc' => '拉伸到目標高度，保持寬高比，寬度裁剪或填充以適配',
    'image_resize_mode_pad'               => '填充模式 (Pad)',
    'image_resize_mode_pad_desc'          => '保持寬高比，縮放以適合尺寸，用配置的背景色填充剩餘空間 - 非常適合產品圖片',
    'image_resize_mode_resize'            => '直接縮放 (Resize)',
    'image_resize_mode_resize_desc'       => '不保持寬高比，強制縮放到目標尺寸，可能會變形',
    'image_resize_mode_width_cover'       => '寬度覆蓋 (Width Cover)',
    'image_resize_mode_width_cover_desc'  => '拉伸到目標寬度，保持寬高比，高度裁剪或填充以適配',
    'image_settings'                      => '圖片設置',
    'image_settings_desc'                 => '配置圖片縮放模式和其他圖片相關設置',
    'upload_max_file_size'                => '上傳文件大小限制',
    'upload_max_file_size_desc'           => '普通用戶上傳文件的最大大小（單位：KB），默認 2048（2MB）。注意：實際上傳還受限於 PHP 配置（upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size）',
    'upload_rename_to_md5'                => '上傳時自動重命名為哈希',
    'upload_rename_to_md5_desc'           => '開啟後，通過媒體庫或編輯器上傳的文件將自動使用 SHA-256 哈希作為文件名（如 8e2c4f1d...jpg），避免中文文件名亂碼、重名覆蓋等問題。',
];
