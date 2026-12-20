<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Imagen llena color de fondo',
    'image_pad_color_desc'                => 'Color de fondo cuando se usa el patrón de relleno (color hexadecimal, por ejemplo # FFFFFF para blanco)',
    'image_resize_mode'                   => 'Modo de zoom para imágenes',
    'image_resize_mode_contain'           => 'Patrón de inclusión (Contain)',
    'image_resize_mode_contain_desc'      => 'Mantener la relación de aspecto, escalar para ser completamente incluido dentro del tamaño objetivo, puede haber un espacio en blanco',
    'image_resize_mode_cover'             => 'Patrón de cobertura (Cover)',
    'image_resize_mode_cover_desc'        => 'Mantenga la relación de aspecto, zoom para llenar completamente el tamaño objetivo, puede recortar partes de la imagen',
    'image_resize_mode_height_cover'      => 'Cobertura de altura (Height Cover)',
    'image_resize_mode_height_cover_desc' => 'Estirar a la altura del objetivo, mantener la relación de aspecto, cortar el ancho o rellenar para adaptarse',
    'image_resize_mode_pad'               => 'Modo de relleno (Pad)',
    'image_resize_mode_pad_desc'          => 'Mantenga la relación de aspecto, haga zoom para adaptarse al tamaño y llene el espacio restante con el color de fondo configurado - ideal para imágenes de productos',
    'image_resize_mode_resize'            => 'Escala directa (Resize)',
    'image_resize_mode_resize_desc'       => 'No mantiene la relación de aspecto, fuerza el zoom al tamaño objetivo, puede deformar',
    'image_resize_mode_width_cover'       => 'Cubierta de ancho (cubierta de ancho)',
    'image_resize_mode_width_cover_desc'  => 'Estirar al ancho objetivo, mantener la relación de aspecto, cortar la altura o llenarla para adaptarse',
    'image_settings'                      => 'Configuración de imágenes',
    'image_settings_desc'                 => 'Configurar el modo de zoom de imagen y otros ajustes relacionados con la imagen',
    'upload_max_file_size'                => 'Límite de tamaño de archivo subido',
    'upload_max_file_size_desc'           => 'Tamaño máximo de archivo para usuarios normales (en KB); por defecto 2048 (2 MB). Nota: la subida real también está limitada por la configuración de PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Renombrar automáticamente a hash al subir',
    'upload_rename_to_md5_desc'           => 'Si está activado, los archivos subidos desde la biblioteca multimedia o el editor usarán automáticamente un hash SHA-256 como nombre de archivo (p. ej., 8e2c4f1d...jpg), evitando problemas como caracteres chinos corruptos en nombres y sobrescrituras por nombres duplicados.',
];
