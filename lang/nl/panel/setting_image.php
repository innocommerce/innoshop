<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Fill the background color of the picture',
    'image_pad_color_desc'                => 'The background color when using the fill mode (hexadecimal color, for example, #ffffff represents white)',
    'image_resize_mode'                   => 'Image zooming mode',
    'image_resize_mode_contain'           => 'Containment pattern (Contain',
    'image_resize_mode_contain_desc'      => 'Maintain the aspect ratio and scale to fully fit within the target size. There may be some blank space',
    'image_resize_mode_cover'             => 'Cover Mode',
    'image_resize_mode_cover_desc'        => 'Maintain the aspect ratio and scale to fully fill the target size, which may crop parts of the image',
    'image_resize_mode_height_cover'      => 'Height Cover',
    'image_resize_mode_height_cover_desc' => 'Stretch to the target height, maintain the aspect ratio, and cut or fill the width to fit',
    'image_resize_mode_pad'               => 'Fill Mode (Pad',
    'image_resize_mode_pad_desc'          => 'Maintain the aspect ratio, scale to fit the size, and fill the remaining space with the configured background color - perfect for product images',
    'image_resize_mode_resize'            => 'Direct scaling (Resize',
    'image_resize_mode_resize_desc'       => 'Without maintaining the aspect ratio and forcibly scaling to the target size, it may cause distortion',
    'image_resize_mode_width_cover'       => 'Width Cover',
    'image_resize_mode_width_cover_desc'  => 'Stretch to the target width, maintain the aspect ratio, and cut or fill the height to fit',
    'image_settings'                      => 'Picture Settings',
    'image_settings_desc'                 => 'Configure the image zoom mode and other image-related Settings',
    'upload_max_file_size'                => 'Maximale uploadgrootte',
    'upload_max_file_size_desc'           => 'Maximale bestandsgrootte voor gewone gebruikers (in KB), standaard 2048 (2MB). Let op: de werkelijke upload is ook beperkt door de PHP-configuratie (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Bij upload automatisch hernoemen naar hash',
    'upload_rename_to_md5_desc'           => 'Indien ingeschakeld, krijgen bestanden geüpload via de mediabibliotheek of editor automatisch een SHA-256-hash als bestandsnaam (bijv. 8e2c4f1d...jpg). Dit voorkomt problemen met Chinese bestandsnamen en overschrijven bij gelijke namen.',
];
