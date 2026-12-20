<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => '그림 배경색을 채웁니다',
    'image_pad_color_desc'                => '채우기 모드를 사용할 때 배경 색 (예를 들어 #ffffff는 흰색)',
    'image_resize_mode'                   => '그림 크기 조정 모드',
    'image_resize_mode_contain'           => '포함 모드 (contain)',
    'image_resize_mode_contain_desc'      => '너비, 높이 비율을 유지하고 목표 크기에 맞게 크기를 조정합니다. 여백이 있을 수 있습니다',
    'image_resize_mode_cover'             => '덮어쓰기 모드',
    'image_resize_mode_cover_desc'        => '가로 세로 비율을 유지하고 크기를 조정하여 대상 크기를 완전히 채우십시오. 그림의 일부를 잘라낼 수도 있습니다',
    'image_resize_mode_height_cover'      => '덮개 높이 (height cover)',
    'image_resize_mode_height_cover_desc' => '목표 높이까지 늘이기, 너비, 너비 비율을 유지하고 필요에 맞게 재단하거나 채워넣기',
    'image_resize_mode_pad'               => '입력 모드 (pad)',
    'image_resize_mode_pad_desc'          => '가로 세로 비율을 유지하고, 사이즈에 맞게 크기를 조정하며, 여유 공간은 배경색으로 채워줍니다. 제품 이미지 컷에 최적입니다',
    'image_resize_mode_resize'            => '직접 크기 조정',
    'image_resize_mode_resize_desc'       => '가로 세로 비율을 유지하지 않고 목표 크기로 강제로 조정합니다. 변경될 수 있습니다',
    'image_resize_mode_width_cover'       => '너비 덮개 (width cover)',
    'image_resize_mode_width_cover_desc'  => '목표 너비로 늘이기, 가로 세로 비율 유지, 맞춤형으로 높이 재단하거나 채우기',
    'image_settings'                      => '그림 설정',
    'image_settings_desc'                 => '그림 확대 모드 및 다른 그림 관련 설정을 설정합니다',
    'upload_max_file_size'                => '업로드 파일 크기 제한',
    'upload_max_file_size_desc'           => '일반 사용자의 최대 업로드 파일 크기(단위: KB), 기본값 2048(2MB). 참고: 실제 업로드는 PHP 설정(upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)에도 제한됩니다',
    'upload_rename_to_md5'                => '업로드 시 자동으로 해시 이름으로 변경',
    'upload_rename_to_md5_desc'           => '켜면 미디어 라이브러리나 편집기를 통해 업로드된 파일이 자동으로 SHA-256 해시를 파일 이름으로 사용합니다(예: 8e2c4f1d...jpg). 한글 파일 이름 깨짐, 동명 파일 덮어쓰기 등의 문제를 방지합니다.',
];
