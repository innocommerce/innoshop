<?php
/**
 * Copyright (c) Since 2024 InnoShop - All Rights Reserved
 *
 * @link       https://www.innoshop.com
 * @author     InnoShop <team@innoshop.com>
 * @license    https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

return [
    'back'                => 'Back',
    'save'                => 'Save',
    'design'              => 'Design',
    'page_builder'        => 'Page Builder',
    'select_page'         => 'Select Page',
    'home_page'           => 'Home Page',
    'module_library'      => 'Modules',
    'module_name'         => 'Module Name',
    'import_demo'         => 'Import Demo',
    'preview'             => 'Preview',
    'back_to_admin'       => 'Back to Admin',
    'pc_preview'          => 'PC Preview',
    'mobile_preview'      => 'Mobile Preview',
    'module_edit'         => 'Module Edit',
    'search_modules'      => 'Search Modules...',
    'no_matching_modules' => 'No matching modules found',
    'pc'                  => 'PC',
    'mobile'              => 'Mobile',
    'data'                => 'Data',
    'view_website'        => 'View Website',
    'product_module'      => 'Product',
    'media_module'        => 'Media',
    'content_module'      => 'Content',
    'layout_module'       => 'Layout',
    'theme_sections'      => 'Theme sections',
    'theme_section_restore' => 'Deleted · click to restore',
    'plugin_modules'      => 'Plugin modules',
    'section_edit'        => 'Section settings',

    // Plugin settings (fields.php)
    'home_mode'            => 'Home page rendering mode',
    'home_mode_help'       => 'Auto: Page Builder renders the home page when the site already has saved home data, otherwise the theme renders it (recommended). Always let Page Builder take over: the editor renders the home page even without home data. Always let the theme render: the theme always outputs the home page; saved home module data is kept but no longer shown. Themes adapted for theme orchestration (with setup/sections.php) always render their own home page — this setting does not apply to them.',
    'home_mode_auto'       => 'Auto (recommended)',
    'home_mode_builder'    => 'Always let Page Builder take over',
    'home_mode_theme'      => 'Always let the theme render',

    // Common UI
    'hint'    => 'Hint',
    'confirm' => 'Confirm',
    'cancel'  => 'Cancel',

    // Status messages
    'saved'       => 'Saved',
    'unsaved'     => 'Unsaved',
    'saving'      => 'Saving...',
    'save_failed' => 'Save failed',

    // Empty state messages
    'no_products'               => 'No products, please configure products',
    'no_category_products'      => 'No products, please configure category',
    'no_brand_products'         => 'No products, please configure brand',
    'no_latest_products'        => 'No latest products',
    'no_images'                 => 'No images, please configure images',
    'no_content'                => 'No content, please upload rich text content in admin',
    'no_image'                  => 'No image, please configure image',
    'no_articles'               => 'No articles, please configure articles',
    'no_brands'                 => 'Please select brands to display',
    'brands_module'             => 'Brands Module',
    'no_image_text_items'       => 'No image-text items',
    'add_image_text_items'      => 'Please add image-text items in admin',
    'browser_not_support_video' => 'Your browser does not support video playback.',
    'youtube_url_invalid'       => 'Invalid YouTube video URL format',
    'vimeo_url_invalid'         => 'Invalid Vimeo video URL format',
    'video_cover'               => 'Video cover',
    'add_video_content'         => 'Please add video content',

    // Error messages
    'module_template_not_found' => 'Module template file not found, please contact administrator',
    'internal_server_error'     => 'Internal server error, please try again later',
    'module_data_format_error'  => 'Module data format error',
    'request_failed'            => 'Request failed',
    'network_connection_failed' => 'Network connection failed, please check your network',
    'unknown_error'             => 'Unknown error',
    'failed_to_update_module'   => 'Failed to update module',
    'failed_to_add_module'      => 'Failed to add module',
    'import_failed'             => 'Import failed',

    // Confirm messages
    'confirm_delete_module' => 'Are you sure you want to delete this module?',
    'confirm_import_demo'   => 'Are you sure you want to import demo data? This will overwrite the current page design.',

    // Info messages
    'demo_data_home_only'    => 'Demo data is only supported for home page',
    'already_editing_module' => 'Already editing this module, skipping',
    'no_modules_data'        => 'No modules data',

    // Success messages
    'saved_successfully'         => 'Saved successfully',
    'demo_imported_successfully' => 'Demo data imported successfully',

    'demo_imported_successfully' => 'Demo data imported successfully',

    // Entity picker page (vocabulary v4, served in the designer's hidden iframe)
    'entity_picker_loading' => 'Loading the picker component…',
    'entity_picker_missing' => 'Failed to load the picker component; refresh the panel page and retry.',
];

