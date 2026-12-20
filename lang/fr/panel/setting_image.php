<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'L’image remplit la couleur de fond',
    'image_pad_color_desc'                => 'Couleur d’arrière-plan lorsque vous utilisez le mode de remplissage (couleur hexadécimale, par exemple # FFFFFF pour blanc)',
    'image_resize_mode'                   => 'Mode zoom pour images',
    'image_resize_mode_contain'           => 'Modèle d’inclusion (Contain)',
    'image_resize_mode_contain_desc'      => 'Maintenez le rapport d’aspect, mettez à l’échelle pour être complètement inclus dans la taille cible, il peut y avoir un blanc',
    'image_resize_mode_cover'             => 'Modèle de couverture (Cover)',
    'image_resize_mode_cover_desc'        => 'Maintenir le rapport d’aspect, zoomer pour remplir complètement la taille cible, peut recadrer une partie de l’image',
    'image_resize_mode_height_cover'      => 'Couverture en hauteur (Height Cover)',
    'image_resize_mode_height_cover_desc' => 'Étirer à la hauteur cible, maintenir le rapport d’aspect, couper la largeur ou remplir pour s’adapter',
    'image_resize_mode_pad'               => 'Mode de remplissage (Pad)',
    'image_resize_mode_pad_desc'          => 'Gardez le rapport d’aspect, mettez à l’échelle pour s’adapter à la taille, remplissez l’espace restant avec la couleur de fond configurée - idéal pour les photos de produits',
    'image_resize_mode_resize'            => 'Zoom direct (Resize)',
    'image_resize_mode_resize_desc'       => 'Ne maintient pas le rapport d’aspect, force le zoom à la taille cible, peut être déformé',
    'image_resize_mode_width_cover'       => 'Couverture de largeur (couverture de largeur)',
    'image_resize_mode_width_cover_desc'  => 'Étirer à la largeur cible, maintenir le rapport d’aspect, couper la hauteur ou remplir pour s’adapter',
    'image_settings'                      => 'Montage en images',
    'image_settings_desc'                 => 'Configurez le mode zoom de l’image et d’autres paramètres liés à l’image',
    'upload_max_file_size'                => 'Limite de taille des fichiers téléversés',
    'upload_max_file_size_desc'           => 'Taille maximale de fichier téléversé par un utilisateur (en Ko), par défaut 2048 (2 Mo). Remarque : le téléversement réel dépend aussi de la configuration PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Renommer automatiquement en hash lors du téléversement',
    'upload_rename_to_md5_desc'           => 'Une fois activé, les fichiers téléversés via la médiathèque ou l\\\'éditeur utilisent automatiquement un hash SHA-256 comme nom de fichier (ex. 8e2c4f1d...jpg), évitant les caractères corrompus dans les noms chinois et l\\\'écrasement par homonymie.',
];
