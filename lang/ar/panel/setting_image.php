<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'ملء الصورة بلون الخلفية',
    'image_pad_color_desc'                => 'ألوان الخلفية عند استخدام نموذج الملء (ألوان ستة عشر ملونة، # FFFF باللون الأبيض',
    'image_resize_mode'                   => 'تكبير الصورة',
    'image_resize_mode_contain'           => 'يحتوي النموذج (Contain)',
    'image_resize_mode_contain_desc'      => 'الحفاظ على نسبة العرض إلى الارتفاع بحيث تكون كاملة في الحجم المستهدف، مع ترك ترك مفتوحة',
    'image_resize_mode_cover'             => 'وضع الغطاء (Cover)',
    'image_resize_mode_cover_desc'        => 'والإبقاء على نسبة العرض إلى الارتفاع، وتقليص الحجم المستهدف بالكامل، قد يؤدي إلى قطع أجزاء من الصورة',
    'image_resize_mode_height_cover'      => 'تغطية عالية (Hight Cover)',
    'image_resize_mode_height_cover_desc' => 'تمتد إلى ارتفاع الهدف، تحافظ على نسبة العرض إلى الارتفاع، ويخفض العرض أو يملأ بما يتناسب مع الوضع',
    'image_resize_mode_pad'               => 'نمط ملء (باد)',
    'image_resize_mode_pad_desc'          => 'حافظ على نسبة العرض إلى الارتفاع، مكبّرة بحيث تتناسب مع الحجم، وملء المساحة المتبقية بلون خلفية مع-مناسب جدا لصورة المنتج',
    'image_resize_mode_resize'            => 'تكبير مباشرة (Resize)',
    'image_resize_mode_resize_desc'       => 'دون الحفاظ على نسبة العرض إلى الارتفاع، والإجبار على الإكثار إلى حجم الهدف، قد يحدث تشوه',
    'image_resize_mode_width_cover'       => 'تغطية العرض (Width Cover)',
    'image_resize_mode_width_cover_desc'  => 'تمدد إلى العرض المستهدف، تحافظ على نسبة العرض إلى الارتفاع، وتتقص أو تملأ بدرجة مناسبة',
    'image_settings'                      => 'إعدادات الصورة',
    'image_settings_desc'                 => 'ضبط نمط تكبير الصورة إعدادات أخرى للصور',
    'upload_max_file_size'                => 'حد حجم رفع الملفات',
    'upload_max_file_size_desc'           => 'أقصى حجم لرفع الملفات للمستخدم العادي (بالـ KB)، الافتراضي 2048 (2MB). ملاحظة: الرفع الفعلي يخضع أيضًا لإعدادات PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'إعادة التسمية تلقائيًا إلى تجزئة عند الرفع',
    'upload_rename_to_md5_desc'           => 'عند التفعيل ستستخدم الملفات المرفوعة عبر مكتبة الوسائط أو المحرر تجزئة SHA-256 كاسم ملف (مثل 8e2c4f1d...jpg)، لتجنب مشاكل أسماء الملفات الصينية المشوهة والكتابة فوق الملفات المكررة.',
];
