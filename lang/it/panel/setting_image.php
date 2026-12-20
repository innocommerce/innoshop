<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'L’immagine è riempita di colore di fondo',
    'image_pad_color_desc'                => 'Colore di fondo se si usa lo schema di riempimento',
    'image_resize_mode'                   => 'Immagine in scala',
    'image_resize_mode_contain'           => 'Per quanto riguarda il traffico di linea (Contain)',
    'image_resize_mode_contain_desc'      => 'Se si mantiene il rapporto largo/alto, le dimensioni sono fissate in modo da essere completamente comprese nelle dimensioni del bersaglio, il tutto può rimanere bianco',
    'image_resize_mode_cover'             => 'Modalità di copertura (copertura)',
    'image_resize_mode_cover_desc'        => 'Mantenere il rapporto larghezza-altezza, zoom per riempire completamente le dimensioni dei target, e forse tagliare alcune parti dell’immagine',
    'image_resize_mode_height_cover'      => 'Alto livello di copertura (peso)',
    'image_resize_mode_height_cover_desc' => 'Travare all’altezza del bersaglio, mantenere il rapporto larghezza/altezza, tagliare o riempire la larghezza per adattarla',
    'image_resize_mode_pad'               => 'Modalità di riempimento (Pad)',
    'image_resize_mode_pad_desc'          => 'Conservare il rapporto larghezza/altezza, zoom per le dimensioni, riempire lo spazio residuo con colori di fondo disposti: molto adatto per l’immagine del prodotto',
    'image_resize_mode_resize'            => 'Zoom diretto (res)',
    'image_resize_mode_resize_desc'       => 'Il fatto di non mantenere un rapporto largo/alto e di forzare la scala fino alle dimensioni del bersaglio può deformare',
    'image_resize_mode_width_cover'       => 'Copertura di larghezza',
    'image_resize_mode_width_cover_desc'  => 'Trazione fino alla larghezza bersaglio, mantenimento di un rapporto larghezza/larghezza elevato, taglio tagliato o riempito ad altezza adeguata',
    'image_settings'                      => 'Impostazione grafica',
    'image_settings_desc'                 => 'Profili disegno di zoom e altre impostazioni relative alle immagini',
    'upload_max_file_size'                => 'Limite dimensione file caricati',
    'upload_max_file_size_desc'           => 'Dimensione massima dei file caricati dagli utenti normali (in KB), predefinita 2048 (2MB). Nota: il caricamento effettivo è limitato anche dalla configurazione PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Rinomina automaticamente in hash al caricamento',
    'upload_rename_to_md5_desc'           => 'Se attivato, i file caricati tramite libreria multimediale o editor useranno automaticamente un hash SHA-256 come nome file (es. 8e2c4f1d...jpg), evitando problemi come nomi file non ASCII o sovrascritture per nomi duplicati.',
];
