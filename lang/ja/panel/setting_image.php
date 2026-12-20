<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => '背景の色を塗りつぶします',
    'image_pad_color_desc'                => 'パディングモードを使用した場合の背景色(16進色、例えば#ffffffは白を表します)',
    'image_resize_mode'                   => 'ズームモードです',
    'image_resize_mode_contain'           => 'パターン(Contain)を含みます',
    'image_resize_mode_contain_desc'      => 'アスペクト比を保ち、目的のサイズにぴったり収まるようにスケーリングします。余白があるかもしれません。',
    'image_resize_mode_cover'             => 'カバー(Cover)モードです',
    'image_resize_mode_cover_desc'        => 'アスペクト比を維持し、目標のサイズを完全に満たすようにスケーリングします。',
    'image_resize_mode_height_cover'      => 'ハイトカバー(Height Cover)です。',
    'image_resize_mode_height_cover_desc' => '目標の高さまで伸ばし、アスペクト比を維持し、幅に合うように裁断または充填します。',
    'image_resize_mode_pad'               => 'パディングモード(Pad)です。',
    'image_resize_mode_pad_desc'          => 'アスペクト比を維持し、最適なサイズにスケーリングし、残りのスペースを背景色で埋めます。',
    'image_resize_mode_resize'            => 'ダイレクトスケーリング(Resize)です',
    'image_resize_mode_resize_desc'       => 'アスペクト比を維持せず、目標サイズに強制スケーリングすると、変形することがあります。',
    'image_resize_mode_width_cover'       => 'ワイドカバー(Width Cover)です',
    'image_resize_mode_width_cover_desc'  => '目標の幅に伸ばしアスペクト比を保ちます高さに合わせて裁断または充填します',
    'image_settings'                      => '画像設定です',
    'image_settings_desc'                 => 'ピクチャースケーリングモードとその他のピクチャー関連設定を設定します。',
    'upload_max_file_size'                => 'アップロードファイルサイズの上限',
    'upload_max_file_size_desc'           => '一般ユーザーがアップロードできるファイルの最大サイズ（単位：KB）。デフォルトは 2048（2MB）。注意：実際のアップロードはPHPの設定（upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size）によっても制限されます',
    'upload_rename_to_md5'                => 'アップロード時に自動でハッシュ名に変更',
    'upload_rename_to_md5_desc'           => '有効にすると、メディアライブラリまたはエディターからアップロードされたファイルは自動的にSHA-256ハッシュをファイル名として使用します（例：8e2c4f1d...jpg）。中国語ファイル名の文字化けや同名ファイルの上書きなどを防ぎます。',
];
