<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'สีพื้นหลังของภาพ',
    'image_pad_color_desc'                => 'สีพื้นหลังเมื่อใช้โหมดเติมสี (เลขฐานสิบหก ตัวอย่างเช่น ## ffff ฟฟ์เป็นสีขาว)',
    'image_resize_mode'                   => 'โหมดย่อ/ขยายภาพ',
    'image_resize_mode_contain'           => 'มีรูปแบบ (รองรับ)',
    'image_resize_mode_contain_desc'      => 'รักษาสัดส่วนภาพ ที่กว้าง และการซูมให้เต็ม ที่ภายในขนาดเป้าหมาย ที่อาจมีสีขาว',
    'image_resize_mode_cover'             => 'โหมดการเขียนทับ (ปก)',
    'image_resize_mode_cover_desc'        => 'รักษาสัดส่วนสูง และซูมให้เต็มสมบูรณ์ขนาดเป้าหมาย ที่อาจจะตัดส่วนของภาพ',
    'image_resize_mode_height_cover'      => 'ครอบคลุมสูง (ไฮปก)',
    'image_resize_mode_height_cover_desc' => 'ขยายไป ที่ความสูงเป้าหมายรักษาอัตราส่วนสูงความกว้างตัด หรือเติมเต็มเพื่อให้พอดี',
    'image_resize_mode_pad'               => 'โหมดการเติมสี (แผ่น)',
    'image_resize_mode_pad_desc'          => 'รักษาสัดส่วนสูง และซูมเพื่อให้พอดีกับขนาดเติมพื้นหลังด้วยการปรับ แต่งสี - เหมาะอย่างยิ่งสำหรับภาพผลิตภัณฑ์',
    'image_resize_mode_resize'            => 'ปรับขนาดโดยตรง ( resize )',
    'image_resize_mode_resize_desc'       => 'ไม่รักษาสัดส่วนสูงบังคับให้ปรับขนาดให้พอดีกับขนาดเป้าหมาย และสามารถบิดเบือนได้',
    'image_resize_mode_width_cover'       => 'กว้าง (ฝาครอบ width )',
    'image_resize_mode_width_cover_desc'  => 'ขยายไป ที่ความกว้างเป้าหมายรักษาอัตราส่วนสูงตัดสูง หรือเติมเต็มเพื่อความพอดี',
    'image_settings'                      => 'ตั้งค่ารูปภาพ',
    'image_settings_desc'                 => 'ปรับ แต่งรูปแบบการซูมภาพ และการตั้งค่า ที่เกี่ยวข้องของภาพอื่น ๆ',
    'upload_max_file_size'                => 'จำกัดขนาดไฟล์อัปโหลด',
    'upload_max_file_size_desc'           => 'ขนาดไฟล์สูงสุดที่ผู้ใช้ทั่วไปอัปโหลดได้ (หน่วย: KB) ค่าเริ่มต้น 2048 (2MB) หมายเหตุ: การอัปโหลดจริงยังถูกจำกัดโดยการตั้งค่า PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'เปลี่ยนชื่อเป็นแฮชอัตโนมัติเมื่ออัปโหลด',
    'upload_rename_to_md5_desc'           => 'เมื่อเปิด ไฟล์ที่อัปโหลดผ่านคลังสื่อหรือตัวแก้ไขจะใช้แฮช SHA-256 เป็นชื่อไฟล์อัตโนมัติ (เช่น 8e2c4f1d...jpg) เพื่อหลีกเลี่ยงชื่อไฟล์ภาษาจีนเพี้ยนหรือถูกเขียนทับเมื่อชื่อซ้ำ',
];
