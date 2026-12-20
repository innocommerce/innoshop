<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Hình ảnh tô màu nền',
    'image_pad_color_desc'                => 'Màu nền khi dùng chế độ lấp đầy (màu hexadecimal, ví dụ # FFFFFF biểu thị màu trắng)',
    'image_resize_mode'                   => 'Chế độ phóng ảnh',
    'image_resize_mode_contain'           => 'Chứa chế độ chứa (Contain)',
    'image_resize_mode_contain_desc'      => 'Giữ tỉ lệ chiều cao, phóng to để hoàn toàn được bao gồm trong kích thước của mục tiêu, có thể có màu trắng',
    'image_resize_mode_cover'             => 'Chế độ bao phủ (Cover)',
    'image_resize_mode_cover_desc'        => 'Giữ tỉ lệ chiều cao, phóng to đầy đủ kích cỡ mục tiêu, có thể cắt một phần của bức ảnh',
    'image_resize_mode_height_cover'      => 'Cao gấp (Height Cover)',
    'image_resize_mode_height_cover_desc' => 'Kéo dài đến độ cao mục tiêu, duy trì tỉ lệ chiều cao, cắt hoặc lấp vào chiều rộng để phù hợp',
    'image_resize_mode_pad'               => 'Chế độ lấp đầy (Pad)',
    'image_resize_mode_pad_desc'          => 'Giữ tỉ lệ chiều cao, phóng to phù hợp với kích thước, lấp đầy không gian còn lại với màu nền của cấu hình - rất phù hợp với hình ảnh sản phẩm',
    'image_resize_mode_resize'            => 'Kích cỡ trực tiếp (Resize)',
    'image_resize_mode_resize_desc'       => 'Không duy trì tỉ lệ chiều cao, phóng to theo kích thước của mục tiêu, có thể bị biến dạng',
    'image_resize_mode_width_cover'       => 'Bao phủ chiều rộng (bao phủ)',
    'image_resize_mode_width_cover_desc'  => 'Kéo dài chiều rộng mục tiêu, duy trì tỉ lệ chiều rộng và chiều cao, cắt hoặc lấp vào để phù hợp',
    'image_settings'                      => 'Hình ảnh thiết lập',
    'image_settings_desc'                 => 'Cấu hình chế độ phóng đại ảnh và các thiết lập khác liên quan đến ảnh',
    'upload_max_file_size'                => 'Giới hạn kích thước tệp tải lên',
    'upload_max_file_size_desc'           => 'Kích thước tối đa khi người dùng thường tải tệp lên (đơn vị: KB), mặc định 2048 (2MB). Lưu ý: tải lên thực tế còn bị giới hạn bởi cấu hình PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Tự động đổi tên thành mã băm khi tải lên',
    'upload_rename_to_md5_desc'           => 'Sau khi bật, tệp tải lên qua thư viện media hoặc trình soạn thảo sẽ tự động dùng mã băm SHA-256 làm tên tệp (như 8e2c4f1d...jpg), tránh lỗi ký tự tên tệp tiếng Trung và ghi đè trùng tên.',
];
