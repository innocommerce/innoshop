<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Фотография заполняет фоновый цвет',
    'image_pad_color_desc'                => 'Фоновый цвет при использовании фаршированной модели (например, 16 - значный цвет, например # FFF, обозначающий белый цвет)',
    'image_resize_mode'                   => 'Режим сжатия изображения',
    'image_resize_mode_contain'           => 'Режим включения (Contain)',
    'image_resize_mode_contain_desc'      => 'Сохраняйте соотношение ширины и высоты, и масштабирование полностью включено в размер цели, и может быть отбеливание',
    'image_resize_mode_cover'             => 'Режим покрытия (Cover)',
    'image_resize_mode_cover_desc'        => 'Сохраняйте ширину и высокое отношение, а зум будет полностью заполнен целевым размером и, возможно, сократит часть изображения',
    'image_resize_mode_height_cover'      => 'Хайт ковер',
    'image_resize_mode_height_cover_desc' => 'Вытяните на высоту цели, сохраняйте ширину выше, разрежьте или наполните для соответсвуемости',
    'image_resize_mode_pad'               => 'Мягкая схема (Pad)',
    'image_resize_mode_pad_desc'          => 'Держать ширину выше, уменьшать, чтобы соответствовать размерам, заполнять оставшееся пространство фоновым цветом конфигурации-идеально для изображения продукта',
    'image_resize_mode_resize'            => 'Прямое сокращение (Resize)',
    'image_resize_mode_resize_desc'       => 'Не поддерживая соотношение ширины и высоты, обязательное сокращение до размера цели может деформироваться',
    'image_resize_mode_width_cover'       => 'Ширина покрыта (Width Cover)',
    'image_resize_mode_width_cover_desc'  => 'Протяните до ширины цели, сохраняйте соотношение ширины к ширине, сильно сократите или наполните для соответсвуемости',
    'image_settings'                      => 'Настройка изображения.',
    'image_settings_desc'                 => 'Конфигурационный режим уменьшения изображения и другие настройки, связанные с ним',
    'upload_max_file_size'                => 'Ограничение размера загружаемого файла',
    'upload_max_file_size_desc'           => 'Максимальный размер файла для загрузки обычными пользователями (КБ), по умолчанию 2048 (2MB). Внимание: фактическая загрузка также ограничена настройками PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Автопереименование в хеш при загрузке',
    'upload_rename_to_md5_desc'           => 'При включении файлы, загруженные через медиатеку или редактор, получают имя на основе хеша SHA-256 (например 8e2c4f1d...jpg) — это исключает проблемы с искажением китайских имён файлов и перезапись одноимённых файлов.',
];
