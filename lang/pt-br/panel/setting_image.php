<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'image_pad_color'                     => 'Preenchimento de imagem cor de fundo',
    'image_pad_color_desc'                => 'Cor de fundo ao usar o modo de preenchimento (cor hexadecimal, por exemplo # FFFFFF para branco)',
    'image_resize_mode'                   => 'Modo de zoom de imagem',
    'image_resize_mode_contain'           => 'Padrão de inclusão (Contain)',
    'image_resize_mode_contain_desc'      => 'Manter a relação de aspecto, zoom para ser totalmente incluído dentro do tamanho do alvo, pode haver um espaço em branco',
    'image_resize_mode_cover'             => 'Modo de cobertura (Cover)',
    'image_resize_mode_cover_desc'        => 'Manter a relação de aspecto, zoom para preencher completamente o tamanho de destino, pode cortar partes da imagem',
    'image_resize_mode_height_cover'      => 'Cobertura de altura (Height Cover)',
    'image_resize_mode_height_cover_desc' => 'Estique para a altura do alvo, mantenha a relação de aspecto, corte de largura ou preenchimento para adaptação',
    'image_resize_mode_pad'               => 'Modo de preenchimento (Pad)',
    'image_resize_mode_pad_desc'          => 'Mantenha a relação de aspecto, faça zoom para caber no tamanho e preencha o espaço restante com a cor de fundo configurada- ótimo para fotos de produtos',
    'image_resize_mode_resize'            => 'Dimensionamento direto (Resize)',
    'image_resize_mode_resize_desc'       => 'Não mantém a relação de aspecto, força o zoom para o tamanho do alvo, pode ser deformado',
    'image_resize_mode_width_cover'       => 'Cobertura de largura (cobertura de largura)',
    'image_resize_mode_width_cover_desc'  => 'Estique para a largura do alvo, mantenha a relação de aspecto, corte de altura ou preencha para adaptação',
    'image_settings'                      => 'Configurações para imagens',
    'image_settings_desc'                 => 'Configurar o modo de zoom de imagem e outras configurações relacionadas à imagem',
    'upload_max_file_size'                => 'Limite de tamanho de arquivo para upload',
    'upload_max_file_size_desc'           => 'Tamanho máximo de arquivo que usuários comuns podem enviar (em KB), padrão 2048 (2 MB). Obs.: o upload real também é limitado pela configuração do PHP (upload_max_filesize: :upload_max_filesize, post_max_size: :post_max_size)',
    'upload_rename_to_md5'                => 'Renomear automaticamente para hash no upload',
    'upload_rename_to_md5_desc'           => 'Quando ativado, os arquivos enviados pela biblioteca de mídia ou pelo editor usarão automaticamente um hash SHA-256 como nome (ex.: 8e2c4f1d...jpg), evitando nomes com caracteres chineses ilegíveis e substituição por nomes duplicados.',
];
