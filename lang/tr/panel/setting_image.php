<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Görüntü arka plan rengini doldurur',
    'image_pad_color_desc'                => 'Doldurma modu kullanıldığında arka plan rengi (altıgen rengi, örneğin beyaz için #ffffff)',
    'image_resize_mode'                   => 'Görüntü yakınlaştırma modu',
    'image_resize_mode_contain'           => 'Contain',
    'image_resize_mode_contain_desc'      => 'En-boy oranını koruyun, hedef boyutları tam olarak dahil edecek şekilde ölçeklenin ve boşluklar olabilir',
    'image_resize_mode_cover'             => 'Kapak Modu',
    'image_resize_mode_cover_desc'        => 'En-boy oranını korumak, hedef boyutu tamamen dolduracak şekilde ölçeklendirmek, fotoğrafın bazı kısımlarını kırpabilir',
    'image_resize_mode_height_cover'      => 'Yükseklik Örtüsü',
    'image_resize_mode_height_cover_desc' => 'Hedef yüksekliğe doğru uzat, en-boy oranını koruyun, genişliği kırpın veya dolguya uyarak yapın',
    'image_resize_mode_pad'               => 'Doldurma Modu (Pad)',
    'image_resize_mode_pad_desc'          => 'En-boy oranını koruyun, boyutunuza göre ölçeklendirin, kalan alanı yapılandırılmış arka plan rengiyle doldurun - ürün görselleri için mükemmel',
    'image_resize_mode_resize'            => 'Boyut değiştir',
    'image_resize_mode_resize_desc'       => 'En-boy oranının korunmaması ve ölçeklendirmenin hedef boyuta uygulanması bozulmaya yol açabilir',
    'image_resize_mode_width_cover'       => 'Genişlik Örtüsü',
    'image_resize_mode_width_cover_desc'  => 'Hedef genişliğe doğru uzatın, en-boy oranını koruyun, kırpma veya yastığı uyacak şekilde boylaştırın',
    'image_settings'                      => 'Görüntü ayarları',
    'image_settings_desc'                 => 'Görüntü yakınlaştırma modunu ve diğer resimle ilgili ayarları yapılandırın',
    'upload_max_file_size'                => 'Yükleme dosya boyutu sınırı',
    'upload_max_file_size_desc'           => 'Normal kullanıcıların yükleyebileceği maksimum dosya boyutu (birim: KB), varsayılan 2048 (2MB). Not: Gerçek yükleme PHP yapılandırmasıyla da sınırlıdır (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Yüklemede otomatik olarak hash ile yeniden adlandır',
    'upload_rename_to_md5_desc'           => 'Etkinleştirildiğinde medya kütüphanesi veya düzenleyici aracılığıyla yüklenen dosyalar dosya adı olarak otomatik olarak SHA-256 hash\\\'i kullanır (ör. 8e2c4f1d...jpg); Çince dosya adı bozulması ve aynı adla üzerine yazma gibi sorunları önler.',
];
