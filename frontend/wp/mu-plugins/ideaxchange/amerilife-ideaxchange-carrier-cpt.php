<?php
/**
 * AmeriLife ideaXchange Carrier CPT — loaded by amerilife-ideaxchange.php.
 * Description: Carrier Spotlight profiles with brand colors, highlights, and downloadable resources.
 */

if (!defined('ABSPATH')) {
  exit;
}

function amerilife_ideaxchange_carrier_post_id($post) {
  if (is_object($post)) {
    if (isset($post->ID)) {
      return (int) $post->ID;
    }
    if (isset($post->databaseId)) {
      return (int) $post->databaseId;
    }
  }
  return 0;
}

function amerilife_ideaxchange_carrier_attachment_asset($attachment_id, $label) {
  return amerilife_ideaxchange_attachment_asset($attachment_id, $label);
}

/** @var array<string, string> */
function amerilife_ideaxchange_carrier_legacy_resource_map() {
  return [
    'product_portfolio_attachment_id' => 'Product Portfolio',
    'state_rate_sheets_attachment_id' => 'State Rate Sheets',
    'agent_resources_attachment_id' => 'Agent Resources',
  ];
}

function amerilife_ideaxchange_carrier_parse_highlights($json) {
  return amerilife_ideaxchange_parse_highlights_json($json);
}

/**
 * Parse Carrier Featured Resources.
 *
 * Supports:
 * - Existing file attachments
 * - External URLs
 * - Selectable icons
 */
function amerilife_ideaxchange_carrier_parse_resources($json) {

    if (is_array($json)) {
        $decoded = $json;
    } elseif (is_string($json) && $json !== '') {
        $decoded = json_decode($json, true);
    } else {
        return [];
    }

    if (!is_array($decoded)) {
        return [];
    }

    $allowed_icons = array_keys(
        amerilife_ideaxchange_highlight_icon_options()
    );

    $resources = [];

    foreach ($decoded as $row) {

        if (!is_array($row)) {
            continue;
        }

        $label = isset($row['label'])
            ? sanitize_text_field($row['label'])
            : '';

        $icon = isset($row['icon'])
            ? sanitize_key($row['icon'])
            : 'megaphone';

        $type = isset($row['type'])
            ? sanitize_key($row['type'])
            : 'file';

        $attachment_id = isset($row['attachment_id'])
            ? absint($row['attachment_id'])
            : 0;

        $url = isset($row['url'])
            ? esc_url_raw($row['url'])
            : '';

        $email = isset($row['email'])
            ? sanitize_email($row['email'])
            : '';

        if ($label === '') {
            continue;
        }

        if (!in_array($icon, $allowed_icons, true)) {
            $icon = 'megaphone';
        }

        if (!in_array($type, ['file', 'link', 'email'], true)) {
            $type = 'file';
        }

        if ($type === 'file' && !$attachment_id) {
            continue;
        }

        if ($type === 'link' && $url === '') {
            continue;
        }

        if ($type === 'email' && !is_email($email)) {
            continue;
        }

        $resources[] = [
            'label' => $label,
            'icon' => $icon,
            'type' => $type,
            'attachment_id' => $attachment_id,
            'url' => $url,
            'email' => $email,
        ];
    }

    return $resources;
}

/**
 * Collect Carrier Featured Resources from the editor.
 *
 * The caller must verify the Carrier save nonce.
 */
function amerilife_ideaxchange_carrier_resources_from_post_request() {

    $fields = [
        'label' => 'carrier_resource_label',
        'icon' => 'carrier_resource_icon',
        'type' => 'carrier_resource_type',
        'attachment_id' => 'carrier_resource_attachment_id',
        'url' => 'carrier_resource_url',
        'email' => 'carrier_resource_email',
    ];

    $input = [];

    foreach ($fields as $field => $post_key) {

        $input[$field] = (
            isset($_POST[$post_key]) &&
            is_array($_POST[$post_key])
        )
            ? wp_unslash($_POST[$post_key])
            : [];
    }

    $rows = [];

    foreach ($input['label'] as $index => $label) {

        $rows[] = [
            'label' => is_scalar($label)
                ? (string) $label
                : '',

            'icon' => isset($input['icon'][$index]) &&
                is_scalar($input['icon'][$index])
                ? (string) $input['icon'][$index]
                : 'megaphone',

            'type' => isset($input['type'][$index]) &&
                is_scalar($input['type'][$index])
                ? (string) $input['type'][$index]
                : 'file',

            'attachment_id' => isset($input['attachment_id'][$index]) &&
                is_scalar($input['attachment_id'][$index])
                ? absint($input['attachment_id'][$index])
                : 0,

            'url' => isset($input['url'][$index]) &&
                is_scalar($input['url'][$index])
                ? (string) $input['url'][$index]
                : '',
            
            'email' => isset($input['email'][$index]) &&
                is_scalar($input['email'][$index])
                ? (string) $input['email'][$index]
                : '',
                
        ];
    }

    return amerilife_ideaxchange_carrier_parse_resources($rows);
}

/**
 * Resolve Carrier Featured Resources for GraphQL.
 *
 * Supports legacy file resources and new file/link resources.
 */
function amerilife_ideaxchange_carrier_resources_graphql($post_id) {

    $resources = amerilife_ideaxchange_carrier_parse_resources(
        get_post_meta($post_id, 'resources_json', true)
    );

    // Fallback for legacy attachment metadata.
    if (empty($resources)) {
        foreach (amerilife_ideaxchange_carrier_legacy_resource_map() as $key => $label) {

            $attachment_id = (int) get_post_meta(
                $post_id,
                $key,
                true
            );

            if ($attachment_id > 0) {
                $resources[] = [
                    'label' => $label,
                    'icon' => 'megaphone',
                    'type' => 'file',
                    'attachment_id' => $attachment_id,
                    'url' => '',
                ];
            }
        }
    }

    $output = [];

    foreach ($resources as $resource) {

        $file_url = null;
        $mime_type = null;
        $url = null;

        if ($resource['type'] === 'file') {

            $attachment_id = (int) $resource['attachment_id'];

            $attachment_url = wp_get_attachment_url($attachment_id);

            if (!$attachment_url) {
                continue;
            }

            $file_url = esc_url_raw($attachment_url);
            $url = $file_url;

            $mime = get_post_mime_type($attachment_id);

            $mime_type = $mime ? (string) $mime : null;

        } elseif ($resource['type'] === 'email') {

            $email = sanitize_email($resource['email'] ?? '');
        
            if (!is_email($email)) {
                continue;
            }
        
            $url = 'mailto:' . $email;
        
        } else {
        
            $url = esc_url_raw($resource['url']);
        
        }


        $output[] = [
            'label' => $resource['label'],
            'icon' => $resource['icon'],
            'type' => $resource['type'],
            'fileUrl' => $file_url,
            'url' => $url,
            'mimeType' => $mime_type,
        ];
    }

    return $output;
}

/**
 * Render Carrier Featured Resources editor.
 *
 * Supports selectable icons, file uploads, and external links.
 */
function amerilife_ideaxchange_carrier_render_featured_resources($post_id) {

    $resources = amerilife_ideaxchange_carrier_parse_resources(
        get_post_meta($post_id, 'resources_json', true)
    );

    // Preserve legacy resource attachments.
    if (empty($resources)) {
        foreach (amerilife_ideaxchange_carrier_legacy_resource_map() as $key => $label) {
            $attachment_id = (int) get_post_meta($post_id, $key, true);

            if ($attachment_id > 0) {
                $resources[] = [
                    'label' => $label,
                    'icon' => 'megaphone',
                    'type' => 'file',
                    'attachment_id' => $attachment_id,
                    'url' => '',
                ];
            }
        }
    }

    $icons = amerilife_ideaxchange_highlight_icon_options();

    echo '<div id="carrier-featured-resources">';

    echo '<p class="description">';
    echo 'Add featured resources with an icon and either a downloadable file or external link.';
    echo '</p>';

    echo '<div class="carrier-resource-rows">';

    foreach ($resources as $index => $resource) {

        $label = $resource['label'];
        $icon = $resource['icon'];
        $type = $resource['type'];
        $attachment_id = (int) $resource['attachment_id'];
        $url = $resource['url'];

        $file_url = $attachment_id
            ? wp_get_attachment_url($attachment_id)
            : '';

        $filename = $file_url
            ? basename(wp_parse_url($file_url, PHP_URL_PATH))
            : '';

        $resource_title = !empty($label)
            ? $label
            : 'Untitled Resource';

        echo '<details class="carrier-resource-row" style="border:1px solid #ddd;border-radius:6px;margin-bottom:12px;background:#fff;">';

        echo '<summary style="padding:12px 15px;font-weight:600;cursor:pointer;background:#f6f7f7;">';
        echo esc_html($resource_title);
        echo '</summary>';

        echo '<div style="padding:16px;">';

        echo '<p><label><strong>Resource Title</strong></label></p>';

        echo '<input type="text" class="widefat" name="carrier_resource_label[]" value="' . esc_attr($label) . '" />';

        echo '<p><label><strong>Resource Icon</strong></label></p>';

        echo '<select name="carrier_resource_icon[]" class="widefat">';

        foreach ($icons as $value => $text) {
            echo '<option value="' . esc_attr($value) . '"' .
                selected($icon, $value, false) . '>' .
                esc_html($text) .
                '</option>';
        }

        echo '</select>';

        echo '<p><label><strong>Resource Type</strong></label></p>';

        echo '<select name="carrier_resource_type[]" class="widefat carrier-resource-type">';

        echo '<option value="file"' . selected($type, 'file', false) . '>File Upload</option>';

        echo '<option value="link"' . selected($type, 'link', false) . '>External Link</option>';

        echo '<option value="email"' . selected($type, 'email', false) . '>Email Address</option>';

        echo '</select>';

        echo '<div class="carrier-resource-file" style="margin-top:12px;' .
            ($type === 'file' ? '' : 'display:none;') . '">';

        echo '<input type="hidden" class="carrier-resource-attachment-id" name="carrier_resource_attachment_id[]" value="' . esc_attr($attachment_id) . '" />';

        echo '<button type="button" class="button carrier-resource-upload">Choose File</button> ';

        echo '<button type="button" class="button carrier-resource-clear">Remove File</button>';

        echo '<p class="description carrier-resource-filename">' . esc_html($filename) . '</p>';

        echo '</div>';

        echo '<div class="carrier-resource-link" style="margin-top:12px;' .
            ($type === 'link' ? '' : 'display:none;') . '">';

        echo '<label><strong>External URL</strong></label>';

        echo '<input type="url" class="widefat" name="carrier_resource_url[]" value="' . esc_attr($url) . '" placeholder="https://" />';

        echo '</div>';

        echo '<div class="carrier-resource-email" style="margin-top:12px;' .
        ($type === 'email' ? '' : 'display:none;') . '">';

        echo '<label><strong>Email Address</strong></label>';

        echo '<input type="email" class="widefat" name="carrier_resource_email[]" value="' .
            esc_attr($resource['email'] ?? '') .
            '" placeholder="name@example.com" />';

        echo '</div>';

        echo '<p style="margin-top:15px;">';

        echo '<button type="button" class="button-link-delete carrier-resource-remove">Remove Resource</button>';

        echo '</p>';

        echo '</div>';

        echo '</details>';
    }

    echo '</div>';

    echo '<p>';

    echo '<button type="button" class="button button-secondary carrier-resource-add">Add Featured Resource</button>';

    echo '</p>';

    echo '</div>';
}

/**
 * Render repeatable Carrier Ratings fields.
 */
function amerilife_ideaxchange_carrier_render_ratings($post_id) {

    $ratings = json_decode(
        (string) get_post_meta($post_id, 'carrier_ratings_json', true),
        true
    );

    if (!is_array($ratings)) {
        $ratings = [];
    }

    echo '<div id="carrier-ratings">';

    echo '<div class="carrier-rating-rows">';

    foreach ($ratings as $rating) {

        if (!is_array($rating)) {
            continue;
        }

        $agency_name = !empty($rating['agency'])
    ? (string) $rating['agency']
    : 'Untitled Rating';

    echo '<details class="carrier-rating-row" style="border:1px solid #ddd;border-radius:6px;margin-bottom:12px;background:#fff;">';

    echo '<summary style="padding:12px 15px;font-weight:600;cursor:pointer;background:#f6f7f7;">';
    echo esc_html($agency_name);
    echo '</summary>';

    echo '<div style="padding:16px;">';

        $fields = [
            'agency' => 'Rating Agency',
            'rating' => 'Rating',
            'description' => 'Rating Description',
            'outlook' => 'Rating Outlook',
        ];

        foreach ($fields as $key => $label) {

            $value = isset($rating[$key])
                ? (string) $rating[$key]
                : '';

            echo '<p><label><strong>' . esc_html($label) . '</strong></label></p>';

            echo '<input type="text" class="widefat" name="carrier_rating_' .
                esc_attr($key) . '[]" value="' . esc_attr($value) . '" />';
        }

        $logo_id = isset($rating['logo_attachment_id'])
            ? absint($rating['logo_attachment_id'])
            : 0;

        echo '<p><strong>Agency Logo</strong></p>';

        echo '<input type="hidden" class="carrier-rating-logo-id" name="carrier_rating_logo_attachment_id[]" value="' .
            esc_attr($logo_id) . '" />';

        echo '<div class="carrier-rating-logo-preview">';

        if ($logo_id) {
            echo wp_get_attachment_image(
                $logo_id,
                'thumbnail',
                false,
                ['style' => 'max-width:150px;height:auto;']
            );
        }

        echo '</div>';

        echo '<p>';

        echo '<button type="button" class="button carrier-rating-logo-upload">Select Logo</button> ';

        echo '<button type="button" class="button carrier-rating-logo-remove">Remove Logo</button>';

        echo '</p>';

        echo '<button type="button" class="button-link-delete carrier-rating-remove">Remove Rating</button>';

        echo '</div>';
        
        echo '</details>';
    }

    echo '</div>';

    echo '<p><button type="button" class="button carrier-rating-add">Add Rating</button></p>';

    echo '</div>';
}

/**
 * Render Core Products with nested repeatable cards.
 */
function amerilife_ideaxchange_carrier_render_core_products($post_id) {

    $states = get_post_meta($post_id, 'carrier_states', true);

    $sections = json_decode(
        (string) get_post_meta($post_id, 'carrier_core_products_json', true),
        true
    );

    if (!is_array($sections)) {
        $sections = [];
    }

    echo '<div id="carrier-core-products">';

    // States input
    echo '<p><label for="carrier_states"><strong>States</strong></label></p>';

    echo '<input type="text" class="widefat" id="carrier_states" name="carrier_states" value="' .
        esc_attr((string) $states) .
        '" placeholder="National or Florida, Georgia, Texas" />';

    echo '<p class="description">Enter National or a comma-separated list of states.</p>';

    echo '<div class="carrier-product-sections" style="margin-top:20px;">';

    foreach ($sections as $section_index => $section) {

        if (!is_array($section)) {
            continue;
        }

        $section_title = isset($section['title'])
            ? (string) $section['title']
            : '';

        $cards = isset($section['cards']) && is_array($section['cards'])
            ? $section['cards']
            : [];

        echo '<details class="carrier-product-section" style="border:1px solid #dcdcde;border-radius:6px;margin-bottom:15px;background:#fff;">';

        echo '<summary style="padding:14px;font-weight:600;cursor:pointer;background:#f6f7f7;">' .
            esc_html($section_title ?: 'Untitled Section') .
            '</summary>';

        echo '<div class="carrier-product-section-content" style="padding:16px;">';

        echo '<p><label><strong>Section Title</strong></label></p>';

        echo '<input type="text" class="widefat carrier-product-section-title" name="carrier_product_sections[' .
            esc_attr($section_index) .
            '][title]" value="' .
            esc_attr($section_title) .
            '" />';

        echo '<div class="carrier-product-cards" style="margin-top:15px;">';

        foreach ($cards as $card_index => $card) {

            if (!is_array($card)) {
                continue;
            }

            $card_title = isset($card['title'])
                ? (string) $card['title']
                : '';

            $card_url = isset($card['url'])
                ? (string) $card['url']
                : '';

            echo '<details class="carrier-product-card" style="border:1px solid #ddd;border-radius:6px;margin-bottom:10px;background:#fff;">';

            echo '<summary style="padding:12px;font-weight:600;cursor:pointer;background:#fafafa;">' .
                esc_html($card_title ?: 'Untitled Card') .
                '</summary>';

            echo '<div style="padding:14px;">';

            echo '<p><label><strong>Card Title</strong></label></p>';

            echo '<input type="text" class="widefat carrier-product-card-title" name="carrier_product_sections[' .
                esc_attr($section_index) .
                '][cards][' .
                esc_attr($card_index) .
                '][title]" value="' .
                esc_attr($card_title) .
                '" />';

            echo '<p><label><strong>Card URL</strong></label></p>';

            echo '<input type="url" class="widefat" name="carrier_product_sections[' .
                esc_attr($section_index) .
                '][cards][' .
                esc_attr($card_index) .
                '][url]" value="' .
                esc_attr($card_url) .
                '" placeholder="https://" />';

            echo '<p><button type="button" class="button-link-delete carrier-product-card-remove">Remove Card</button></p>';

            echo '</div>';

            echo '</details>';
        }

        echo '</div>';

        echo '<p><button type="button" class="button carrier-product-card-add">Add Card</button></p>';

        echo '<p><button type="button" class="button-link-delete carrier-product-section-remove">Remove Section</button></p>';

        echo '</div>';

        echo '</details>';
    }

    echo '</div>';

    echo '<p><button type="button" class="button button-secondary carrier-product-section-add">Add Section</button></p>';

    echo '</div>';
}

/**
 * Render Contact Information with nested repeatable rows.
 */
function amerilife_ideaxchange_carrier_render_contacts($post_id) {

    $address = get_post_meta(
        $post_id,
        'carrier_home_office_address',
        true
    );

    $sections = json_decode(
        (string) get_post_meta($post_id, 'carrier_contacts_json', true),
        true
    );

    if (!is_array($sections)) {
        $sections = [];
    }

    echo '<div id="carrier-contacts">';

    // Home Office Address
    echo '<p><label for="carrier_home_office_address"><strong>Home Office Address</strong></label></p>';

    echo '<textarea class="widefat" rows="3" id="carrier_home_office_address" name="carrier_home_office_address">' .
        esc_textarea((string) $address) .
        '</textarea>';

    echo '<div class="carrier-contact-sections" style="margin-top:20px;">';

    foreach ($sections as $section_index => $section) {

        if (!is_array($section)) {
            continue;
        }

        $section_title = isset($section['title'])
            ? (string) $section['title']
            : '';

        $rows = isset($section['rows']) && is_array($section['rows'])
            ? $section['rows']
            : [];

        echo '<details class="carrier-contact-section" style="border:1px solid #dcdcde;border-radius:6px;margin-bottom:15px;background:#fff;">';

        echo '<summary style="padding:14px;font-weight:600;cursor:pointer;background:#f6f7f7;">' .
            esc_html($section_title ?: 'Untitled Contact Section') .
            '</summary>';

        echo '<div class="carrier-contact-section-content" style="padding:16px;">';

        echo '<p><label><strong>Section Title</strong></label></p>';

        echo '<input type="text" class="widefat carrier-contact-section-title" name="carrier_contact_sections[' .
            esc_attr($section_index) .
            '][title]" value="' .
            esc_attr($section_title) .
            '" />';

        echo '<div class="carrier-contact-rows" style="margin-top:15px;">';

        foreach ($rows as $row_index => $row) {

            if (!is_array($row)) {
                continue;
            }

            $area = isset($row['area']) ? (string) $row['area'] : '';
            $phone = isset($row['phone']) ? (string) $row['phone'] : '';
            $email = isset($row['email']) ? (string) $row['email'] : '';

            echo '<details class="carrier-contact-row" style="border:1px solid #ddd;border-radius:6px;margin-bottom:10px;background:#fff;">';

            echo '<summary style="padding:12px;font-weight:600;cursor:pointer;background:#fafafa;">' .
                esc_html($area ?: 'Untitled Contact Row') .
                '</summary>';

            echo '<div style="padding:14px;">';

            $prefix = 'carrier_contact_sections[' .
                esc_attr($section_index) .
                '][rows][' .
                esc_attr($row_index) .
                ']';

            echo '<p><label><strong>Area</strong></label></p>';

            echo '<input type="text" class="widefat carrier-contact-row-area" name="' .
                $prefix . '[area]" value="' . esc_attr($area) . '" />';

            echo '<p><label><strong>Area Description (Optional)</strong></label></p>';

            echo '<textarea class="widefat" rows="3" name="' .
                $prefix . '[description]">' .
                esc_textarea((string) ($row['description'] ?? '')) .
                '</textarea>';

            echo '<p><label><strong>Phone Number</strong></label></p>';

            echo '<input type="tel" class="widefat" name="' .
                $prefix . '[phone]" value="' . esc_attr($phone) . '" />';

            echo '<p><label><strong>Email Address</strong></label></p>';

            echo '<input type="email" class="widefat" name="' .
                $prefix . '[email]" value="' . esc_attr($email) . '" />';

            echo '<p><button type="button" class="button-link-delete carrier-contact-row-remove">Remove Row</button></p>';

            echo '</div>';

            echo '</details>';
        }

        echo '</div>';

        echo '<p><button type="button" class="button carrier-contact-row-add">Add Contact Row</button></p>';

        echo '<p><button type="button" class="button-link-delete carrier-contact-section-remove">Remove Section</button></p>';

        echo '</div>';

        echo '</details>';
    }

    echo '</div>';

    echo '<p><button type="button" class="button button-secondary carrier-contact-section-add">Add Contact Section</button></p>';

    echo '</div>';
}

/**
 * Collect and sanitize Contact Information sections
 * and their nested rows.
 *
 * Caller must verify the Carrier save nonce.
 */
function amerilife_ideaxchange_carrier_contacts_from_post_request() {

    if (
        !isset($_POST['carrier_contact_sections']) ||
        !is_array($_POST['carrier_contact_sections'])
    ) {
        return [];
    }

    $submitted = wp_unslash($_POST['carrier_contact_sections']);

    $sections = [];

    foreach ($submitted as $section) {

        if (!is_array($section)) {
            continue;
        }

        $title = isset($section['title']) &&
            is_scalar($section['title'])
            ? sanitize_text_field($section['title'])
            : '';

        $rows = [];

        if (
            isset($section['rows']) &&
            is_array($section['rows'])
        ) {

            foreach ($section['rows'] as $row) {

                if (!is_array($row)) {
                    continue;
                }

                $area = isset($row['area']) &&
                    is_scalar($row['area'])
                    ? sanitize_text_field($row['area'])
                    : '';

                $description = isset($row['description']) &&
                    is_scalar($row['description'])
                    ? sanitize_textarea_field($row['description'])
                    : '';

                $phone = isset($row['phone']) &&
                    is_scalar($row['phone'])
                    ? sanitize_text_field($row['phone'])
                    : '';

                $email = isset($row['email']) &&
                    is_scalar($row['email'])
                    ? sanitize_email($row['email'])
                    : '';

                // Skip completely empty rows.
                if (
                    $area === '' &&
                    $description === '' &&
                    $phone === '' &&
                    $email === ''
                ) {
                    continue;
                }

                $rows[] = [
                    'area' => $area,
                    'description' => $description,
                    'phone' => $phone,
                    'email' => $email,
                ];
            }
        }

        // Skip completely empty sections.
        if ($title === '' && empty($rows)) {
            continue;
        }

        $sections[] = [
            'title' => $title,
            'rows' => $rows,
        ];
    }

    return $sections;
}

/**
 * Collect and sanitize Core Products sections
 * and their nested cards.
 *
 * Caller must verify the Carrier save nonce.
 */
function amerilife_ideaxchange_carrier_core_products_from_post_request() {

    if (
        !isset($_POST['carrier_product_sections']) ||
        !is_array($_POST['carrier_product_sections'])
    ) {
        return [];
    }

    $submitted = wp_unslash($_POST['carrier_product_sections']);

    $sections = [];

    foreach ($submitted as $section) {

        if (!is_array($section)) {
            continue;
        }

        $title = isset($section['title']) &&
            is_scalar($section['title'])
            ? sanitize_text_field($section['title'])
            : '';

        $cards = [];

        if (
            isset($section['cards']) &&
            is_array($section['cards'])
        ) {

            foreach ($section['cards'] as $card) {

                if (!is_array($card)) {
                    continue;
                }

                $card_title = isset($card['title']) &&
                    is_scalar($card['title'])
                    ? sanitize_text_field($card['title'])
                    : '';

                $card_url = isset($card['url']) &&
                    is_scalar($card['url'])
                    ? esc_url_raw($card['url'])
                    : '';

                // Skip completely empty cards.
                if ($card_title === '' && $card_url === '') {
                    continue;
                }

                $cards[] = [
                    'title' => $card_title,
                    'url' => $card_url,
                ];
            }
        }

        // Skip completely empty sections.
        if ($title === '' && empty($cards)) {
            continue;
        }

        $sections[] = [
            'title' => $title,
            'cards' => $cards,
        ];
    }

    return $sections;
}

/**
 * Collect and sanitize repeatable Carrier Ratings.
 *
 * Caller must verify the Carrier save nonce.
 */
function amerilife_ideaxchange_carrier_ratings_from_post_request() {

    $fields = [
        'agency' => 'carrier_rating_agency',
        'rating' => 'carrier_rating_rating',
        'description' => 'carrier_rating_description',
        'outlook' => 'carrier_rating_outlook',
        'logo_attachment_id' => 'carrier_rating_logo_attachment_id',
    ];

    $input = [];

    foreach ($fields as $field => $post_key) {

        $input[$field] = (
            isset($_POST[$post_key]) &&
            is_array($_POST[$post_key])
        )
            ? wp_unslash($_POST[$post_key])
            : [];
    }

    $ratings = [];

    foreach ($input['agency'] as $index => $agency) {

        $agency = is_scalar($agency)
            ? sanitize_text_field($agency)
            : '';

        $rating = isset($input['rating'][$index]) &&
            is_scalar($input['rating'][$index])
            ? sanitize_text_field($input['rating'][$index])
            : '';

        $description = isset($input['description'][$index]) &&
            is_scalar($input['description'][$index])
            ? sanitize_text_field($input['description'][$index])
            : '';

        $outlook = isset($input['outlook'][$index]) &&
            is_scalar($input['outlook'][$index])
            ? sanitize_text_field($input['outlook'][$index])
            : '';

        $logo_id = isset($input['logo_attachment_id'][$index]) &&
            is_scalar($input['logo_attachment_id'][$index])
            ? absint($input['logo_attachment_id'][$index])
            : 0;

        if (
            $agency === '' &&
            $rating === '' &&
            $description === '' &&
            $outlook === '' &&
            $logo_id === 0
        ) {
            continue;
        }

        $ratings[] = [
            'agency' => $agency,
            'rating' => $rating,
            'description' => $description,
            'outlook' => $outlook,
            'logo_attachment_id' => $logo_id,
        ];
    }

    return $ratings;
}

add_action('init', function () {
  register_post_type('ideaxchange_carrier', [
    'labels' => [
      'name' => 'ideaXchange Carriers',
      'singular_name' => 'Carrier',
      'add_new' => 'Add Carrier',
      'add_new_item' => 'Add New Carrier',
      'edit_item' => 'Edit Carrier',
      'new_item' => 'New Carrier',
      'view_item' => 'View Carrier',
      'search_items' => 'Search Carriers',
      'not_found' => 'No carriers found',
      'not_found_in_trash' => 'No carriers found in Trash',
      'menu_name' => 'ideaXchange Carriers',
    ],
    'public' => true,
    'has_archive' => false,
    'show_in_rest' => true,
    'menu_icon' => 'dashicons-shield-alt',
    'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'page-attributes'],
    'rewrite' => ['slug' => 'ideaxchange-carrier', 'with_front' => false],
    'show_in_graphql' => true,
    'graphql_single_name' => 'ideaxchangeCarrier',
    'graphql_plural_name' => 'ideaxchangeCarriers',
    'capability_type' => 'post',
    'map_meta_cap' => true,
  ]);

  $meta_auth = function () {
    return current_user_can('edit_posts');
  };

  foreach (['is_spotlight', 'is_featured', 'is_hero'] as $key) {
    register_post_meta('ideaxchange_carrier', $key, [
      'type' => 'boolean',
      'single' => true,
      'show_in_rest' => true,
      'default' => false,
      'auth_callback' => $meta_auth,
    ]);
  }

  foreach (
   [
    'brand_color' => 'string',
    'website_url' => 'string',
    'carrier_email' => 'string',
    'plan_options_info_url' => 'string',
    'application_methods_url' => 'string',
    'highlights_json' => 'string',
   ] as $key => $type
  ) {
   register_post_meta('ideaxchange_carrier', $key, [
    'type' => $type,
    'single' => true,
    'show_in_rest' => true,
    'auth_callback' => $meta_auth,
   ]);
  }

  register_post_meta('ideaxchange_carrier', 'colored_logo_attachment_id', [
   'type' => 'integer',
   'single' => true,
   'show_in_rest' => true,
   'default' => 0,
   'auth_callback' => $meta_auth,
  ]);

  register_post_meta('ideaxchange_carrier', 'resources_json', [
    'type' => 'string',
    'single' => true,
    'show_in_rest' => true,
    'auth_callback' => $meta_auth,
  ]);

  /**
   * Carrier Ratings
   */
  register_post_meta('ideaxchange_carrier', 'carrier_ratings_json', [
      'type' => 'string',
      'single' => true,
      'show_in_rest' => true,
      'default' => '[]',
      'auth_callback' => $meta_auth,
  ]);

  /**
   * Core Products States
   */
  register_post_meta('ideaxchange_carrier', 'carrier_states', [
      'type' => 'string',
      'single' => true,
      'show_in_rest' => true,
      'default' => '',
      'auth_callback' => $meta_auth,
  ]);

  /**
   * Core Products: Repeatable sections with nested cards
   */
  register_post_meta('ideaxchange_carrier', 'carrier_core_products_json', [
      'type' => 'string',
      'single' => true,
      'show_in_rest' => true,
      'default' => '[]',
      'auth_callback' => $meta_auth,
  ]);

  /**
   * Contact Information: Home Office Address
   */
  register_post_meta('ideaxchange_carrier', 'carrier_home_office_address', [
      'type' => 'string',
      'single' => true,
      'show_in_rest' => true,
      'default' => '',
      'auth_callback' => $meta_auth,
  ]);

  /**
   * Contact Information: Repeatable sections with nested rows
   */
  register_post_meta('ideaxchange_carrier', 'carrier_contacts_json', [
      'type' => 'string',
      'single' => true,
      'show_in_rest' => true,
      'default' => '[]',
      'auth_callback' => $meta_auth,
  ]);

  foreach (amerilife_ideaxchange_carrier_legacy_resource_map() as $key => $label) {
    register_post_meta('ideaxchange_carrier', $key, [
      'type' => 'integer',
      'single' => true,
      'show_in_rest' => true,
      'default' => 0,
      'auth_callback' => $meta_auth,
    ]);
  }
}, 9);

add_action('add_meta_boxes', function () {
  add_meta_box(
    'ideaxchange_carrier_details',
    'Carrier spotlight details',
    function ($post) {
      if ($post->post_type !== 'ideaxchange_carrier') {
        return;
      }
      wp_nonce_field('ideaxchange_carrier_save', 'ideaxchange_carrier_nonce');

      $carrier_email = get_post_meta($post->ID, 'carrier_email', true);

      $colored_logo_id = (int) get_post_meta(
          $post->ID,
          'colored_logo_attachment_id',
          true
      );

      $brand = get_post_meta($post->ID, 'brand_color', true);
      $website = get_post_meta($post->ID, 'website_url', true);
      $plan_options_info_url = get_post_meta(
          $post->ID,
          'plan_options_info_url',
          true
      );
      $application_methods_url = get_post_meta(
          $post->ID,
          'application_methods_url',
          true
      );
      $hero = (bool) filter_var(get_post_meta($post->ID, 'is_hero', true), FILTER_VALIDATE_BOOLEAN);
      $feat = (bool) filter_var(get_post_meta($post->ID, 'is_featured', true), FILTER_VALIDATE_BOOLEAN);

      echo '<p><strong>Colored Carrier Logo</strong></p>';

      echo '<input type="hidden"
          id="colored_logo_attachment_id"
          name="colored_logo_attachment_id"
          value="' . esc_attr((string) $colored_logo_id) . '" />';

      echo '<div id="carrier-colored-logo-preview" style="margin-bottom:10px;">';

      if ($colored_logo_id) {
          echo wp_get_attachment_image(
              $colored_logo_id,
              'medium',
              false,
              [
                  'style' => 'max-width:200px;height:auto;'
              ]
          );
      }

      echo '</div>';

      echo '<p>
          <button type="button" class="button" id="carrier-colored-logo-upload">
              Select Logo
          </button>

          <button type="button" class="button" id="carrier-colored-logo-remove">
              Remove Logo
          </button>
      </p>';

      echo '<p style="margin-top:16px"><label for="carrier_email"><strong>Carrier Email</strong></label></p>';
      echo '<input type="email" class="large-text" id="carrier_email" name="carrier_email" value="' . esc_attr((string) $carrier_email) . '" />';

      echo '<p><label for="brand_color"><strong>Brand color (hex)</strong></label></p>';
      echo '<input type="text" class="regular-text" id="brand_color" name="brand_color" value="' . esc_attr((string) $brand) . '" placeholder="#244260" />';

      echo '<p style="margin-top:16px"><label for="website_url">Website URL</label></p>';
      echo '<input type="url" class="large-text" id="website_url" name="website_url" value="' . esc_attr((string) $website) . '" placeholder="https://" />';

      echo '<p style="margin-top:16px"><label for="plan_options_info_url"><strong>Plan Options Info Link</strong></label></p>';

      echo '<input type="url" class="large-text" id="plan_options_info_url" name="plan_options_info_url" value="' .
          esc_attr((string) $plan_options_info_url) .
          '" placeholder="https://" />';

      echo '<p class="description">Link to additional information about this carrier\'s plan options.</p>';
      echo '<p style="margin-top:16px"><label for="application_methods_url"><strong>Application Methods</strong></label></p>';

      echo '<input type="url" class="large-text" id="application_methods_url" name="application_methods_url" value="' .
          esc_attr((string) $application_methods_url) .
          '" placeholder="https://" />';
      
      echo '<p class="description">Link to information about this carrier\'s application submission methods.</p>';

      echo '<p style="margin-top:16px"><label><input type="checkbox" name="is_hero" value="1"' . checked($hero, true, false) . ' /> Hero tile (large, top row)</label></p>';
      echo '<p><label><input type="checkbox" name="is_featured" value="1"' . checked($feat, true, false) . ' /> Featured in additional grid</label></p>';

      echo '<details open style="margin-top:24px;border:1px solid #dcdcde;border-radius:6px;background:#fff;">';

      echo '<summary style="padding:15px;font-size:16px;font-weight:600;cursor:pointer;background:#f6f7f7;">';
      echo 'Featured Resources';
      echo '</summary>';

      echo '<div style="padding:16px;">';

      amerilife_ideaxchange_carrier_render_featured_resources(
          (int) $post->ID
      );

      echo '</div>';

      echo '</details>';

      echo '<details open style="margin-top:24px;border:1px solid #dcdcde;border-radius:6px;background:#fff;">';

      echo '<summary style="padding:15px;font-size:16px;font-weight:600;cursor:pointer;background:#f6f7f7;">';
      echo 'Carrier Ratings';
      echo '</summary>';

      echo '<div style="padding:16px;">';

      amerilife_ideaxchange_carrier_render_ratings(
          (int) $post->ID
      );

      echo '</div>';

      echo '</details>';

      echo '<details open style="margin-top:24px;border:1px solid #dcdcde;border-radius:6px;background:#fff;">';

      echo '<summary style="padding:15px;font-size:16px;font-weight:600;cursor:pointer;background:#f6f7f7;">';
      echo 'Core Products';
      echo '</summary>';

      echo '<div style="padding:16px;">';

      amerilife_ideaxchange_carrier_render_core_products(
          (int) $post->ID
      );

      echo '</div>';

      echo '</details>';

      echo '<details open style="margin-top:24px;border:1px solid #dcdcde;border-radius:6px;background:#fff;">';

      echo '<summary style="padding:15px;font-size:16px;font-weight:600;cursor:pointer;background:#f6f7f7;">';
      echo 'Contact Information';
      echo '</summary>';

      echo '<div style="padding:16px;">';

      amerilife_ideaxchange_carrier_render_contacts(
          (int) $post->ID
      );

      echo '</div>';

      echo '</details>';

    },
    'ideaxchange_carrier',
    'normal',
    'default'
  );
});

add_action('save_post_ideaxchange_carrier', function ($post_id) {
  if (!isset($_POST['ideaxchange_carrier_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ideaxchange_carrier_nonce'])), 'ideaxchange_carrier_save')) {
    return;
  }
  if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
    return;
  }
  if (!current_user_can('edit_post', $post_id)) {
    return;
  }

  // Save Colored Carrier Logo
  $colored_logo_id = isset($_POST['colored_logo_attachment_id'])
      ? absint(wp_unslash($_POST['colored_logo_attachment_id']))
      : 0;
  
  if ($colored_logo_id > 0) {
      update_post_meta(
          $post_id,
          'colored_logo_attachment_id',
          $colored_logo_id
      );
  } else {
      delete_post_meta(
          $post_id,
          'colored_logo_attachment_id'
      );
  }
  
  
  // Save Carrier Email
  $carrier_email = isset($_POST['carrier_email'])
   ? sanitize_email(wp_unslash($_POST['carrier_email']))
   : '';
  
  update_post_meta($post_id, 'carrier_email', $carrier_email);

  $brand = isset($_POST['brand_color']) ? sanitize_hex_color(wp_unslash($_POST['brand_color'])) : '';
  update_post_meta($post_id, 'brand_color', $brand ? $brand : '');

  $website = isset($_POST['website_url']) ? esc_url_raw(wp_unslash($_POST['website_url'])) : '';
  update_post_meta($post_id, 'website_url', $website);

  // Save Plan Options Info Link
  $plan_options_info_url = isset($_POST['plan_options_info_url'])
      ? esc_url_raw(wp_unslash($_POST['plan_options_info_url']))
      : '';
  
  update_post_meta(
      $post_id,
      'plan_options_info_url',
      $plan_options_info_url
  );

  // Save Application Methods Link
  
  $application_methods_url = isset($_POST['application_methods_url'])
      ? esc_url_raw(wp_unslash($_POST['application_methods_url']))
      : '';
  
  update_post_meta(
      $post_id,
      'application_methods_url',
      $application_methods_url
  );

  update_post_meta($post_id, 'is_hero', !empty($_POST['is_hero']) ? '1' : '0');
  update_post_meta($post_id, 'is_featured', !empty($_POST['is_featured']) ? '1' : '0');

  $parsed = amerilife_ideaxchange_highlights_from_post_request();
  update_post_meta($post_id, 'highlights_json', wp_json_encode($parsed));

  // Save Carrier Featured Resources.
  $resources = amerilife_ideaxchange_carrier_resources_from_post_request();

  update_post_meta(
      $post_id,
      'resources_json',
      wp_json_encode($resources)
  );

  // Save Carrier Ratings.
  $ratings = amerilife_ideaxchange_carrier_ratings_from_post_request();
  
  update_post_meta(
      $post_id,
      'carrier_ratings_json',
      wp_json_encode($ratings)
  );

  // Save Core Products States.
  $states = isset($_POST['carrier_states']) &&
      is_scalar($_POST['carrier_states'])
      ? sanitize_text_field(wp_unslash($_POST['carrier_states']))
      : '';

  update_post_meta(
      $post_id,
      'carrier_states',
      $states
  );

  // Save Core Products sections and nested cards.
  $core_products = amerilife_ideaxchange_carrier_core_products_from_post_request();

  update_post_meta(
      $post_id,
      'carrier_core_products_json',
      wp_json_encode($core_products)
  );

  // Save Home Office Address.
  $home_office_address = isset($_POST['carrier_home_office_address']) &&
      is_scalar($_POST['carrier_home_office_address'])
      ? sanitize_textarea_field(
          wp_unslash($_POST['carrier_home_office_address'])
      )
      : '';
  
  update_post_meta(
      $post_id,
      'carrier_home_office_address',
      $home_office_address
  );
  
  // Save Contact Information sections and nested rows.
  $contacts = amerilife_ideaxchange_carrier_contacts_from_post_request();
  
  update_post_meta(
      $post_id,
      'carrier_contacts_json',
      wp_json_encode($contacts)
  );


  foreach (array_keys(amerilife_ideaxchange_carrier_legacy_resource_map()) as $key) {
    delete_post_meta($post_id, $key);
  }
}, 10, 1);



add_action('graphql_register_types', function () {
  if (!function_exists('register_graphql_object_type') || !function_exists('register_graphql_field')) {
    return;
  }

  register_graphql_object_type('IdeaxchangeCarrierColoredLogo', [
    'description' => 'Colored logo for the carrier',
    'fields' => [
        'sourceUrl' => ['type' => 'String'],
        'altText' => ['type' => 'String'],
    ],
  ]);

  register_graphql_object_type('IdeaxchangeCarrierRatingLogo', [
    'description' => 'Carrier rating agency logo',
    'fields' => [
        'sourceUrl' => ['type' => 'String'],
        'altText' => ['type' => 'String'],
    ],
  ]);

  register_graphql_object_type('IdeaxchangeCarrierRating', [
      'description' => 'Carrier financial strength rating',
      'fields' => [
          'agency' => ['type' => 'String'],
          'rating' => ['type' => 'String'],
          'description' => ['type' => 'String'],
          'outlook' => ['type' => 'String'],
          'logo' => [
              'type' => 'IdeaxchangeCarrierRatingLogo',
          ],
      ],
  ]);

  register_graphql_object_type('IdeaxchangeCarrierHighlight', [
    'description' => 'Carrier highlight badge',
    'fields' => [
      'icon' => ['type' => 'String'],
      'label' => ['type' => 'String'],
    ],
  ]);

  register_graphql_object_type('IdeaxchangeCarrierResource', [
    'description' => 'Carrier featured resource',
    'fields' => [
        'label' => ['type' => 'String'],
        'icon' => ['type' => 'String'],
        'type' => ['type' => 'String'],
        'fileUrl' => ['type' => 'String'],
        'url' => ['type' => 'String'],
        'mimeType' => ['type' => 'String'],
    ],
  ]);

  /**
   * Core Product Card
   */
  register_graphql_object_type('IdeaxchangeCarrierProductCard', [
      'description' => 'Individual carrier product card',
      'fields' => [
          'title' => ['type' => 'String'],
          'url' => ['type' => 'String'],
      ],
  ]);

  /**
   * Core Product Section
   */
  register_graphql_object_type('IdeaxchangeCarrierProductSection', [
      'description' => 'Carrier product section with nested cards',
      'fields' => [
          'title' => ['type' => 'String'],
          'cards' => [
              'type' => ['list_of' => 'IdeaxchangeCarrierProductCard'],
          ],
      ],
  ]);

  /**
   * Core Products
   */
  register_graphql_object_type('IdeaxchangeCarrierCoreProducts', [
      'description' => 'Carrier core products and states',
      'fields' => [
          'states' => ['type' => 'String'],
          'sections' => [
              'type' => ['list_of' => 'IdeaxchangeCarrierProductSection'],
          ],
      ],
  ]);

    register_graphql_object_type('IdeaxchangeCarrierFields', [
      'description' => 'ideaXchange carrier spotlight meta',
      'fields' => [
        'isSpotlight' => ['type' => 'Boolean'],
        'isFeatured' => ['type' => 'Boolean'],
        'isHero' => ['type' => 'Boolean'],
        'brandColor' => ['type' => 'String'],
        'websiteUrl' => ['type' => 'String'],
        'planOptionsInfoUrl' => ['type' => 'String'],
        'applicationMethodsUrl' => ['type' => 'String'],
        'coloredLogo' => [
          'type' => 'IdeaxchangeCarrierColoredLogo',
        ],
        'highlights' => [
          'type' => ['list_of' => 'IdeaxchangeCarrierHighlight'],
        ],
        'carrierResources' => [
          'type' => ['list_of' => 'IdeaxchangeCarrierResource'],
        ],
        'carrierRatings' => [
          'type' => ['list_of' => 'IdeaxchangeCarrierRating'],
        ],
        'coreProducts' => [
          'type' => 'IdeaxchangeCarrierCoreProducts',
        ],
        'contactInformation' => [
          'type' => 'IdeaxchangeCarrierContactInformation',
        ],
        'visibility' => [
          'type' => 'IdeaxchangeVisibility',
          'description' => 'Brokerage / Career / Brokerage+Career audience',
        ],
      ],
    ]);

    register_graphql_field('IdeaxchangeCarrier', 'ideaxchangeCarrierFields', [
      'type' => 'IdeaxchangeCarrierFields',
      'resolve' => function ($post) {
        $id = amerilife_ideaxchange_carrier_post_id($post);
        if (!$id) {
          return [
            'isSpotlight' => false,
            'isFeatured' => false,
            'isHero' => false,
            'brandColor' => null,
            'websiteUrl' => null,
            'planOptionsInfoUrl' => null,
            'applicationMethodsUrl' => null,
            'highlights' => [],
            'carrierResources' => [],
            'carrierRatings' => [],
            'coreProducts' => [
              'states' => '',
              'sections' => [],
            ],
            'contactInformation' => [
              'homeOfficeAddress' => '',
              'sections' => [],
            ],
            'visibility' => 'BROKERAGE_CAREER',
          ];
        }

        $spot = (bool) filter_var(get_post_meta($id, 'is_spotlight', true), FILTER_VALIDATE_BOOLEAN);
        $feat = (bool) filter_var(get_post_meta($id, 'is_featured', true), FILTER_VALIDATE_BOOLEAN);
        $hero = (bool) filter_var(get_post_meta($id, 'is_hero', true), FILTER_VALIDATE_BOOLEAN);
        $brand = get_post_meta($id, 'brand_color', true);
        $website = get_post_meta($id, 'website_url', true);
        $plan_options_info_url = get_post_meta(
            $id,
            'plan_options_info_url',
            true
        );
        $application_methods_url = get_post_meta(
            $id,
            'application_methods_url',
            true
        );
        $colored_logo_id = (int) get_post_meta(
            $id,
            'colored_logo_attachment_id',
            true
        );

        $colored_logo = null;

        if ($colored_logo_id > 0) {
            $logo_url = wp_get_attachment_image_url($colored_logo_id, 'full');

            if ($logo_url) {
                $colored_logo = [
                    'sourceUrl' => esc_url_raw($logo_url),
                    'altText' => (string) get_post_meta(
                        $colored_logo_id,
                        '_wp_attachment_image_alt',
                        true
                    ),
                ];
            }
        }
        $highlights = amerilife_ideaxchange_carrier_parse_highlights(get_post_meta($id, 'highlights_json', true));

        $resources = amerilife_ideaxchange_carrier_resources_graphql($id);

        // Resolve Carrier Ratings.
  $ratings_json = get_post_meta(
      $id,
      'carrier_ratings_json',
      true
  );

  $ratings_data = json_decode(
      (string) $ratings_json,
      true
  );

  if (!is_array($ratings_data)) {
      $ratings_data = [];
  }

  $carrier_ratings = [];

  foreach ($ratings_data as $rating) {

      if (!is_array($rating)) {
          continue;
      }

      $logo = null;

      $logo_id = isset($rating['logo_attachment_id'])
          ? absint($rating['logo_attachment_id'])
          : 0;

      if ($logo_id > 0) {

          $logo_url = wp_get_attachment_image_url(
              $logo_id,
              'full'
          );

          if ($logo_url) {
              $logo = [
                  'sourceUrl' => esc_url_raw($logo_url),
                  'altText' => (string) get_post_meta(
                      $logo_id,
                      '_wp_attachment_image_alt',
                      true
                  ),
              ];
          }
      }

      $carrier_ratings[] = [
          'agency' => (string) ($rating['agency'] ?? ''),
          'rating' => (string) ($rating['rating'] ?? ''),
          'description' => (string) ($rating['description'] ?? ''),
          'outlook' => (string) ($rating['outlook'] ?? ''),
          'logo' => $logo,
      ];
  }

      // Core Products
      $states = get_post_meta($id, 'carrier_states', true);

      $sections = json_decode(
          (string) get_post_meta($id, 'carrier_core_products_json', true),
          true
      );

      if (!is_array($sections)) {
          $sections = [];
      }

      $core_products = [
          'states' => (string) $states,
          'sections' => $sections,
      ];

      // Contact Information
      $home_office_address = get_post_meta(
          $id,
          'carrier_home_office_address',
          true
      );

      $contact_sections = json_decode(
          (string) get_post_meta($id, 'carrier_contacts_json', true),
          true
      );

      if (!is_array($contact_sections)) {
          $contact_sections = [];
      }

      $contact_information = [
          'homeOfficeAddress' => (string) $home_office_address,
          'sections' => $contact_sections,
      ];

      return [
        'isSpotlight' => $spot,
        'isFeatured' => $feat,
        'isHero' => $hero,
        'brandColor' => $brand !== '' ? (string) $brand : null,
        'websiteUrl' => $website !== '' ? (string) $website : null,
        'planOptionsInfoUrl' => $plan_options_info_url !== ''
          ? (string) $plan_options_info_url
          : null,
        'applicationMethodsUrl' => $application_methods_url !== ''
          ? (string) $application_methods_url
          : null,
        'highlights' => $highlights,
        'carrierResources' => $resources,
        'carrierRatings' => $carrier_ratings,
        'coreProducts' => $core_products,
        'contactInformation' => $contact_information,
        'visibility' => amerilife_ideaxchange_visibility_graphql_enum($id),
        'coloredLogo' => $colored_logo,
      ];
    },
  ]);

  register_graphql_object_type('IdeaxchangeCarrierContactRow', [
    'description' => 'Individual carrier contact row',
    'fields' => [
        'area' => ['type' => 'String'],
        'description' => ['type' => 'String'],
        'phone' => ['type' => 'String'],
        'email' => ['type' => 'String'],
    ],
  ]);

  register_graphql_object_type('IdeaxchangeCarrierContactSection', [
    'description' => 'Carrier contact section',
    'fields' => [
        'title' => ['type' => 'String'],
        'rows' => [
            'type' => ['list_of' => 'IdeaxchangeCarrierContactRow'],
        ],
    ],
  ]);

  register_graphql_object_type('IdeaxchangeCarrierContactInformation', [
    'description' => 'Carrier contact information',
    'fields' => [
        'homeOfficeAddress' => ['type' => 'String'],
        'sections' => [
            'type' => ['list_of' => 'IdeaxchangeCarrierContactSection'],
        ],
    ],
  ]);

});

/**
 * Seed demo carrier spotlight content from JSON.
 *
 * @return array{ok: bool, carriers: int}
 */
function amerilife_ideaxchange_carrier_seed_demo($force = false) {
  $path = __DIR__ . '/seed/ideaxchange-carrier-seed.json';
  if (!is_readable($path)) {
    return ['ok' => false, 'carriers' => 0, 'error' => 'seed file missing'];
  }

  $raw = file_get_contents($path);
  $data = json_decode((string) $raw, true);
  if (!is_array($data)) {
    return ['ok' => false, 'carriers' => 0, 'error' => 'invalid json'];
  }

  if (!$force && get_option('amerilife_ideaxchange_carrier_seeded_v1')) {
    return ['ok' => true, 'carriers' => 0, 'skipped' => true];
  }

  $default_highlights = [
    ['icon' => 'megaphone', 'label' => 'Brand Recognition'],
    ['icon' => 'shield', 'label' => 'Market Stability'],
    ['icon' => 'dollar', 'label' => 'Competitive Rates'],
    ['icon' => 'cog', 'label' => 'Technology Forward'],
    ['icon' => 'users', 'label' => 'Broker-Focused'],
  ];

  $created = 0;

  foreach ($data['carriers'] ?? [] as $row) {
    if (empty($row['slug']) || empty($row['title'])) {
      continue;
    }
    $existing = get_page_by_path((string) $row['slug'], OBJECT, 'ideaxchange_carrier');
    if ($existing && !$force) {
      continue;
    }
    if ($existing && $force) {
      wp_delete_post((int) $existing->ID, true);
    }

    $cid = wp_insert_post([
      'post_type' => 'ideaxchange_carrier',
      'post_status' => 'publish',
      'post_title' => (string) $row['title'],
      'post_name' => (string) $row['slug'],
      'post_content' => isset($row['content']) ? (string) $row['content'] : '',
      'post_excerpt' => isset($row['excerpt']) ? (string) $row['excerpt'] : '',
    ], true);

    if (is_wp_error($cid) || !$cid) {
      continue;
    }
    $created++;

    if (!empty($row['brand_color'])) {
      update_post_meta($cid, 'brand_color', sanitize_hex_color((string) $row['brand_color']));
    }
    if (!empty($row['website_url'])) {
      update_post_meta($cid, 'website_url', esc_url_raw((string) $row['website_url']));
    }
    update_post_meta($cid, 'is_hero', !empty($row['hero']) ? '1' : '0');
    update_post_meta($cid, 'is_featured', !empty($row['featured']) ? '1' : '0');

    $highlights = !empty($row['highlights']) && is_array($row['highlights'])
      ? $row['highlights']
      : $default_highlights;
    update_post_meta($cid, 'highlights_json', wp_json_encode(amerilife_ideaxchange_carrier_parse_highlights(wp_json_encode($highlights))));
  }

  update_option('amerilife_ideaxchange_carrier_seeded_v1', 1);

  return ['ok' => true, 'carriers' => $created];
}

add_action('rest_api_init', function () {
  register_rest_route('amerilife/v1', '/seed-ideaxchange-carrier', [
    'methods' => 'POST',
    'permission_callback' => function () {
      return current_user_can('edit_posts');
    },
    'callback' => function ($req) {
      $force = (bool) $req->get_param('force');
      return rest_ensure_response(amerilife_ideaxchange_carrier_seed_demo($force));
    },
  ]);
});

/**
 * Carrier Colored Logo Media Uploader
 */
add_action('admin_enqueue_scripts', function ($hook) {

    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'ideaxchange_carrier') {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_script('jquery');

    wp_add_inline_script('jquery', "
        jQuery(function($) {

            var mediaFrame;

            $('#carrier-colored-logo-upload').on('click', function(e) {
                e.preventDefault();

                if (mediaFrame) {
                    mediaFrame.open();
                    return;
                }

                mediaFrame = wp.media({
                    title: 'Select Colored Carrier Logo',
                    button: {
                        text: 'Use This Logo'
                    },
                    library: {
                        type: 'image'
                    },
                    multiple: false
                });

                mediaFrame.on('select', function() {

                    var attachment = mediaFrame
                        .state()
                        .get('selection')
                        .first()
                        .toJSON();

                    $('#colored_logo_attachment_id').val(attachment.id);

                    var imageUrl = attachment.url;

                    if (
                        attachment.sizes &&
                        attachment.sizes.medium
                    ) {
                        imageUrl = attachment.sizes.medium.url;
                    }

                    $('#carrier-colored-logo-preview')
                        .empty()
                        .append(
                            $('<img>', {
                                src: imageUrl,
                                alt: '',
                                css: {
                                    maxWidth: '200px',
                                    height: 'auto'
                                }
                            })
                        );

                });

                mediaFrame.open();
            });

            $('#carrier-colored-logo-remove').on('click', function(e) {
                e.preventDefault();

                $('#colored_logo_attachment_id').val('');

                $('#carrier-colored-logo-preview').empty();
            });

        });
    ");

});

/**
 * Carrier Featured Resources Editor
 *
 * Handles:
 * - Adding resources
 * - Removing resources
 * - File/link switching
 * - WordPress media uploads
 */
add_action('admin_enqueue_scripts', function ($hook) {

    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'ideaxchange_carrier') {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');

    $icons = amerilife_ideaxchange_highlight_icon_options();

    wp_add_inline_script(
        'jquery',
        'window.carrierResourceIcons = ' . wp_json_encode($icons) . ';',
        'before'
    );

    wp_add_inline_script('jquery', <<<'JS'

 jQuery(function($) {

    var $container = $('#carrier-featured-resources');

    if (!$container.length) {
        return;
    }

    var icons = window.carrierResourceIcons || {};

    // Enable drag-and-drop sorting for Featured Resources.
    var $resourceRows = $container.find('.carrier-resource-rows');

    $resourceRows.sortable({
      items: '> .carrier-resource-row',
      handle: '> summary',
      placeholder: 'carrier-sort-placeholder',
      forcePlaceholderSize: true,
      tolerance: 'pointer',

      update: function(event, ui) {
        ui.item.data('justDragged', true);
      },

      start: function(event, ui) {
        ui.item.data('wasOpen', ui.item.prop('open'));
        ui.item.prop('open', false);
      },

      stop: function(event, ui) {
        ui.item.prop('open', ui.item.data('wasOpen'));
      }
    });

    // Prevent accidental dropdown toggling after dragging.
    $resourceRows.on('click', '> .carrier-resource-row > summary', function(e) {
      if ($(this).closest('.carrier-resource-row').data('justDragged')) {
        e.preventDefault();
        $(this).closest('.carrier-resource-row').removeData('justDragged');
      }
    });

    $('<style>')
    .text(`
      .carrier-resource-rows > .carrier-resource-row > summary {
        cursor: grab !important;
      }

      .carrier-resource-rows > .carrier-resource-row > summary:active {
        cursor: grabbing !important;
      }

      .carrier-sort-placeholder {
        border: 2px dashed #2271b1;
        background: #f0f6fc;
        border-radius: 6px;
        margin-bottom: 12px;
        visibility: visible !important;
      }
    `)
    .appendTo('head');

    /**
     * Create a new resource row.
     */
    function createResourceRow() {

        var $row = $('<details>', {
            class: 'carrier-resource-row',
            open: true
        }).css({
            border: '1px solid #ddd',
            borderRadius: '6px',
            marginBottom: '12px',
            background: '#fff'
        });

        var $summary = $('<summary>')
            .text('New Resource')
            .css({
                padding: '12px 15px',
                fontWeight: '600',
                cursor: 'pointer',
                background: '#f6f7f7'
            });

        var $content = $('<div>').css({
            padding: '16px'
        });

        $row.append($summary);

        // Resource title
        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Resource Title')
                )
            )
        );

        $content.append(
            $('<input>', {
                type: 'text',
                name: 'carrier_resource_label[]',
                class: 'widefat'
            })
        );

        // Resource icon
        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Resource Icon')
                )
            )
        );

        var $iconSelect = $('<select>', {
            name: 'carrier_resource_icon[]',
            class: 'widefat'
        });

        $.each(icons, function(value, label) {
            $iconSelect.append(
                $('<option>', {
                    value: value,
                    text: label
                })
            );
        });

        $content.append($iconSelect);

        // Resource type
        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Resource Type')
                )
            )
        );

        var $typeSelect = $('<select>', {
            name: 'carrier_resource_type[]',
            class: 'widefat carrier-resource-type'
        });

        $typeSelect.append(
            $('<option>', {
                value: 'file',
                text: 'File Upload'
            })
        );

        $typeSelect.append(
            $('<option>', {
                value: 'link',
                text: 'External Link'
            })
        );

        $typeSelect.append(
            $('<option>', {
                value: 'email',
                text: 'Email Address'
            })
        );

        $content.append($typeSelect);

        // File upload
        var $fileSection = $('<div>', {
            class: 'carrier-resource-file'
        }).css({
            marginTop: '12px'
        });

        $fileSection.append(
            $('<input>', {
                type: 'hidden',
                name: 'carrier_resource_attachment_id[]',
                class: 'carrier-resource-attachment-id',
                value: '0'
            })
        );

        $fileSection.append(
            $('<button>', {
                type: 'button',
                class: 'button carrier-resource-upload',
                text: 'Choose File'
            })
        );

        $fileSection.append(' ');

        $fileSection.append(
            $('<button>', {
                type: 'button',
                class: 'button carrier-resource-clear',
                text: 'Remove File'
            })
        );

        $fileSection.append(
            $('<p>', {
                class: 'description carrier-resource-filename'
            })
        );

        $content.append($fileSection);

        // External link
        var $linkSection = $('<div>', {
            class: 'carrier-resource-link'
        }).css({
            marginTop: '12px',
            display: 'none'
        });

        $linkSection.append(
            $('<label>').append(
                $('<strong>').text('External URL')
            )
        );

        $linkSection.append(
            $('<input>', {
                type: 'url',
                name: 'carrier_resource_url[]',
                class: 'widefat',
                placeholder: 'https://'
            })
        );

        $content.append($linkSection);

        // Email address
        var $emailSection = $('<div>', {
            class: 'carrier-resource-email'
        }).css({
            marginTop: '12px',
            display: 'none'
        });

        $emailSection.append(
            $('<label>').append(
                $('<strong>').text('Email Address')
            )
        );

        $emailSection.append(
            $('<input>', {
                type: 'email',
                name: 'carrier_resource_email[]',
                class: 'widefat',
                placeholder: 'name@example.com'
            })
        );

        $content.append($emailSection);

        // Remove resource
        $content.append(
            $('<p>').css({
                marginTop: '15px'
            }).append(
                $('<button>', {
                    type: 'button',
                    class: 'button-link-delete carrier-resource-remove',
                    text: 'Remove Resource'
                })
            )
        );

        $row.append($content);
        return $row;
    }

    /**
     * Update resource heading when title changes.
     */
    $container.on('input', 'input[name="carrier_resource_label[]"]', function() {
    
        var $row = $(this).closest('.carrier-resource-row');
    
        var title = $(this).val().trim();
    
        $row.children('summary')
            .text(title || 'New Resource');
    
    });

    /**
     * Add a resource.
     */
    $container.on('click', '.carrier-resource-add', function(e) {

        e.preventDefault();

        $container
            .find('.carrier-resource-rows')
            .append(createResourceRow());

    });

    /**
     * Remove a resource.
     */
    $container.on('click', '.carrier-resource-remove', function(e) {

        e.preventDefault();

        $(this).closest('.carrier-resource-row').remove();

    });

    /**
     * Switch between file and link.
     */
    $container.on('change', '.carrier-resource-type', function() {

        var $row = $(this).closest('.carrier-resource-row');

        var type = $(this).val();

        $row.find('.carrier-resource-file')
            .toggle(type === 'file');

        $row.find('.carrier-resource-link')
            .toggle(type === 'link');

        $row.find('.carrier-resource-email')
            .toggle(type === 'email');

    });

    /**
     * Open WordPress Media Library.
     */
    $container.on('click', '.carrier-resource-upload', function(e) {

        e.preventDefault();

        var $row = $(this).closest('.carrier-resource-row');

        var frame = wp.media({

            title: 'Select Featured Resource File',

            button: {
                text: 'Use This File'
            },

            multiple: false

        });

        frame.on('select', function() {

            var attachment = frame
                .state()
                .get('selection')
                .first()
                .toJSON();

            $row.find('.carrier-resource-attachment-id')
                .val(attachment.id);

            $row.find('.carrier-resource-filename')
                .text(attachment.filename || attachment.title || '');

        });

        frame.open();

    });

    /**
     * Remove selected file.
     */
    $container.on('click', '.carrier-resource-clear', function(e) {

        e.preventDefault();

        var $row = $(this).closest('.carrier-resource-row');

        $row.find('.carrier-resource-attachment-id')
            .val('0');

        $row.find('.carrier-resource-filename')
            .text('');

    });

});

JS
    );

});

/**
 * Carrier Ratings Editor JavaScript
 */
add_action('admin_enqueue_scripts', function ($hook) {

    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'ideaxchange_carrier') {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');

    wp_add_inline_script('jquery', <<<'JS'

 jQuery(function($) {

    var $container = $('#carrier-ratings');

    if (!$container.length) {
        return;
    }

    // Enable drag-and-drop sorting for Carrier Ratings.
var $ratingRows = $container.find('.carrier-rating-rows');

    $ratingRows.sortable({
      items: '> .carrier-rating-row',
      handle: '> summary',
      placeholder: 'carrier-sort-placeholder',
      forcePlaceholderSize: true,
      tolerance: 'pointer',

      start: function(event, ui) {
        ui.item.data('wasOpen', ui.item.prop('open'));
        ui.item.prop('open', false);
      },

      update: function(event, ui) {
        ui.item.data('justDragged', true);
      },

      stop: function(event, ui) {
          ui.item.prop('open', ui.item.data('wasOpen'));
        }
    });
    
    // Prevent accidental dropdown toggling after dragging.
    $ratingRows.on('click', '> .carrier-rating-row > summary', function(e) {
        var $row = $(this).closest('.carrier-rating-row');

        if ($row.data('justDragged')) {
          e.preventDefault();
          $row.removeData('justDragged');
        }
    });

    $('<style>')
    .text(`
      .carrier-rating-rows > .carrier-rating-row > summary {
        cursor: grab !important;
      }

      .carrier-rating-rows > .carrier-rating-row > summary:active {
        cursor: grabbing !important;
      }

      .carrier-rating-rows .carrier-sort-placeholder {
        border: 2px dashed #2271b1;
        background: #f0f6fc;
        border-radius: 6px;
        margin-bottom: 12px;
        visibility: visible !important;
      }
    `)
    .appendTo('head');


    /**
     * Create a new rating row.
     */
    function createRatingRow() {

        var $row = $('<details>', {
            class: 'carrier-rating-row',
            open: true
        }).css({
            border: '1px solid #ddd',
            borderRadius: '6px',
            marginBottom: '12px',
            background: '#fff'
        });

        var $summary = $('<summary>')
            .text('New Rating')
            .css({
                padding: '12px 15px',
                fontWeight: '600',
                cursor: 'pointer',
                background: '#f6f7f7'
            });

        var $content = $('<div>').css({
            padding: '16px'
        });

        $row.append($summary);


        var fields = {
            agency: 'Rating Agency',
            rating: 'Rating',
            description: 'Rating Description',
            outlook: 'Rating Outlook'
        };

        $.each(fields, function(key, label) {

            $content.append(
                $('<p>').append(
                    $('<label>').append(
                        $('<strong>').text(label)
                    )
                )
            );

            $content.append(
                $('<input>', {
                    type: 'text',
                    class: 'widefat',
                    name: 'carrier_rating_' + key + '[]'
                })
            );

        });

        // Agency logo
        $content.append(
            $('<p>').append(
                $('<strong>').text('Agency Logo')
            )
        );

        $content.append(
            $('<input>', {
                type: 'hidden',
                class: 'carrier-rating-logo-id',
                name: 'carrier_rating_logo_attachment_id[]',
                value: '0'
            })
        );

        $content.append(
            $('<div>', {
                class: 'carrier-rating-logo-preview'
            })
        );

        var $buttons = $('<p>');

        $buttons.append(
            $('<button>', {
                type: 'button',
                class: 'button carrier-rating-logo-upload',
                text: 'Select Logo'
            })
        );

        $buttons.append(' ');

        $buttons.append(
            $('<button>', {
                type: 'button',
                class: 'button carrier-rating-logo-remove',
                text: 'Remove Logo'
            })
        );

        $content.append($buttons);

        $content.append(
            $('<button>', {
                type: 'button',
                class: 'button-link-delete carrier-rating-remove',
                text: 'Remove Rating'
            })
        );

        $row.append($content);
        return $row;
    }

    /**
     * Update rating heading when agency name changes.
     */
    $container.on('input', 'input[name="carrier_rating_agency[]"]', function() {
    
        var $row = $(this).closest('.carrier-rating-row');
    
        var agency = $(this).val().trim();
    
        $row.children('summary')
            .text(agency || 'New Rating');
    
    });

    /**
     * Add Rating
     */
    $container.on('click', '.carrier-rating-add', function(e) {

        e.preventDefault();

        $container
            .find('.carrier-rating-rows')
            .append(createRatingRow());

    });

    /**
     * Remove Rating
     */
    $container.on('click', '.carrier-rating-remove', function(e) {

        e.preventDefault();

        $(this).closest('.carrier-rating-row').remove();

    });

    /**
     * Select Agency Logo
     */
    $container.on('click', '.carrier-rating-logo-upload', function(e) {

        e.preventDefault();

        var $row = $(this).closest('.carrier-rating-row');

        var frame = wp.media({
            title: 'Select Rating Agency Logo',
            button: {
                text: 'Use This Logo'
            },
            library: {
                type: 'image'
            },
            multiple: false
        });

        frame.on('select', function() {

            var attachment = frame
                .state()
                .get('selection')
                .first()
                .toJSON();

            $row.find('.carrier-rating-logo-id')
                .val(attachment.id);

            var imageUrl = attachment.url;

            if (
                attachment.sizes &&
                attachment.sizes.thumbnail
            ) {
                imageUrl = attachment.sizes.thumbnail.url;
            }

            $row.find('.carrier-rating-logo-preview')
                .empty()
                .append(
                    $('<img>', {
                        src: imageUrl,
                        alt: ''
                    }).css({
                        maxWidth: '150px',
                        height: 'auto'
                    })
                );

        });

        frame.open();

    });

    /**
     * Remove Agency Logo
     */
    $container.on('click', '.carrier-rating-logo-remove', function(e) {

        e.preventDefault();

        var $row = $(this).closest('.carrier-rating-row');

        $row.find('.carrier-rating-logo-id')
            .val('0');

        $row.find('.carrier-rating-logo-preview')
            .empty();

    });

});

JS
    );

});

/**
 * Carrier Core Products Editor JavaScript
 */
add_action('admin_enqueue_scripts', function ($hook) {

    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'ideaxchange_carrier') {
        return;
    }

    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');

    wp_add_inline_script('jquery', <<<'JS'
jQuery(function($) {

    var $container = $('#carrier-core-products');

    if (!$container.length) {
        return;
    }

    // Enable drag-and-drop for Core Product sections.
    var $productSections = $container.find('.carrier-product-sections');

    $productSections.sortable({
      items: '> .carrier-product-section',
      handle: '> summary',
      placeholder: 'carrier-sort-placeholder',
      forcePlaceholderSize: true,
      tolerance: 'pointer',

      start: function(event, ui) {
        ui.item.data('wasOpen', ui.item.prop('open'));
        ui.item.prop('open', false);
      },

      update: function(event, ui) {
        ui.item.data('justDragged', true);
      },

      stop: function(event, ui) {
        ui.item.prop('open', ui.item.data('wasOpen'));
      }
    });

    // Enable drag-and-drop for cards within each Core Product section.
    function initializeCardSorting() {
      $container.find('.carrier-product-cards').each(function() {
        var $cards = $(this);

        if ($cards.hasClass('ui-sortable')) {
          return;
        }

        $cards.sortable({
          items: '> .carrier-product-card',
          handle: '> summary',
          placeholder: 'carrier-sort-placeholder',
          forcePlaceholderSize: true,
          tolerance: 'pointer',

          start: function(event, ui) {
            ui.item.data('wasOpen', ui.item.prop('open'));
            ui.item.prop('open', false);
          },

          update: function(event, ui) {
            ui.item.data('justDragged', true);
          },

          stop: function(event, ui) {
            ui.item.prop('open', ui.item.data('wasOpen'));
          }
        });
      });
    }

    initializeCardSorting();

    // Prevent accidental dropdown toggling after dragging cards.
    $container.on(
      'click',
      '.carrier-product-card > summary',
      function(e) {
        var $card = $(this).closest('.carrier-product-card');

        if ($card.data('justDragged')) {
          e.preventDefault();
          $card.removeData('justDragged');
        }
      }
    );

    // Styling for draggable Core Product cards.
    $('<style>')
      .text(`
        .carrier-product-cards > .carrier-product-card > summary {
          cursor: grab !important;
        }

        .carrier-product-cards > .carrier-product-card > summary:active {
          cursor: grabbing !important;
        }

        .carrier-product-cards > .carrier-sort-placeholder {
          border: 2px dashed #2271b1;
          background: #f0f6fc;
          border-radius: 6px;
          margin-bottom: 10px;
          visibility: visible !important;
        }
      `)
      .appendTo('head');

    // Prevent accidental dropdown toggling after dragging.
    $productSections.on(
      'click',
      '> .carrier-product-section > summary',
      function(e) {
        var $section = $(this).closest('.carrier-product-section');

        if ($section.data('justDragged')) {
          e.preventDefault();
          $section.removeData('justDragged');
        }
      }
    );

    $('<style>')
    .text(`
      .carrier-product-sections > .carrier-product-section > summary {
        cursor: grab !important;
      }

      .carrier-product-sections > .carrier-product-section > summary:active {
        cursor: grabbing !important;
      }

      .carrier-product-sections > .carrier-sort-placeholder {
        border: 2px dashed #2271b1;
        background: #f0f6fc;
        border-radius: 6px;
        margin-bottom: 15px;
        visibility: visible !important;
      }
    `)
    .appendTo('head');

    // Use unique indices so removing a section or card
    // never creates duplicate input names.
    var nextSectionIndex = Date.now();
    var nextCardIndex = Date.now();

    function createCard(sectionIndex) {

        var cardIndex = nextCardIndex++;

        var prefix = 'carrier_product_sections[' +
            sectionIndex + '][cards][' + cardIndex + ']';

        var $card = $('<details>', {
            class: 'carrier-product-card',
            open: true
        }).css({
            border: '1px solid #ddd',
            borderRadius: '6px',
            marginBottom: '10px',
            background: '#fff'
        });

        var $summary = $('<summary>')
            .text('New Card')
            .css({
                padding: '12px',
                fontWeight: '600',
                cursor: 'pointer',
                background: '#fafafa'
            });

        var $content = $('<div>').css({
            padding: '14px'
        });

        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Card Title')
                )
            )
        );

        $content.append(
            $('<input>', {
                type: 'text',
                class: 'widefat carrier-product-card-title',
                name: prefix + '[title]'
            })
        );

        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Card URL')
                )
            )
        );

        $content.append(
            $('<input>', {
                type: 'url',
                class: 'widefat',
                name: prefix + '[url]',
                placeholder: 'https://'
            })
        );

        $content.append(
            $('<p>').append(
                $('<button>', {
                    type: 'button',
                    class: 'button-link-delete carrier-product-card-remove',
                    text: 'Remove Card'
                })
            )
        );

        $card.append($summary, $content);

        return $card;
    }

    function createSection() {

        var sectionIndex = nextSectionIndex++;

        var $section = $('<details>', {
            class: 'carrier-product-section',
            open: true
        }).css({
            border: '1px solid #dcdcde',
            borderRadius: '6px',
            marginBottom: '15px',
            background: '#fff'
        });

        var $summary = $('<summary>')
            .text('New Section')
            .css({
                padding: '14px',
                fontWeight: '600',
                cursor: 'pointer',
                background: '#f6f7f7'
            });

        var $content = $('<div>', {
            class: 'carrier-product-section-content'
        }).css({
            padding: '16px'
        });

        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Section Title')
                )
            )
        );

        $content.append(
            $('<input>', {
                type: 'text',
                class: 'widefat carrier-product-section-title',
                name: 'carrier_product_sections[' +
                    sectionIndex + '][title]'
            })
        );

        $content.append(
            $('<div>', {
                class: 'carrier-product-cards'
            }).css({
                marginTop: '15px'
            })
        );

        $content.append(
            $('<p>').append(
                $('<button>', {
                    type: 'button',
                    class: 'button carrier-product-card-add',
                    text: 'Add Card'
                })
            )
        );

        $content.append(
            $('<p>').append(
                $('<button>', {
                    type: 'button',
                    class: 'button-link-delete carrier-product-section-remove',
                    text: 'Remove Section'
                })
            )
        );

        $section.append($summary, $content);

        return $section;
    }

    /**
     * Add a new section.
     */
    $container.on('click', '.carrier-product-section-add', function(e) {
      e.preventDefault();

      $container.find('.carrier-product-sections')
        .append(createSection());

      initializeCardSorting();
    });

    /**
     * Remove a section and all its nested cards.
     */
    $container.on('click', '.carrier-product-section-remove', function(e) {

        e.preventDefault();

        $(this).closest('.carrier-product-section').remove();

    });

    /**
     * Add a card only to its parent section.
     */
    $container.on('click', '.carrier-product-card-add', function(e) {

        e.preventDefault();

        var $section = $(this).closest('.carrier-product-section');

        var name = $section
            .find('.carrier-product-section-title')
            .first()
            .attr('name');

        var match = name && name.match(
            /^carrier_product_sections\[([^\]]+)\]\[title\]$/
        );

        if (!match) {
            console.error('Could not identify product section.');
            return;
        }

        $section.children('.carrier-product-section-content')
            .children('.carrier-product-cards')
            .append(createCard(match[1]));

    });

    /**
     * Remove an individual card.
     */
    $container.on('click', '.carrier-product-card-remove', function(e) {

        e.preventDefault();

        $(this).closest('.carrier-product-card').remove();

    });

    /**
     * Update section headings as titles change.
     */
    $container.on('input', '.carrier-product-section-title', function() {

        var title = $(this).val().trim();

        $(this).closest('.carrier-product-section')
            .children('summary')
            .text(title || 'New Section');

    });

    /**
     * Update card headings as titles change.
     */
    $container.on('input', '.carrier-product-card-title', function() {

        var title = $(this).val().trim();

        $(this).closest('.carrier-product-card')
            .children('summary')
            .text(title || 'New Card');

    });

});
JS
    );

});

/**
 * Carrier Contact Information Editor JavaScript
 */
add_action('admin_enqueue_scripts', function ($hook) {

    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'ideaxchange_carrier') {
        return;
    }

    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');

    wp_add_inline_script('jquery', <<<'JS'
jQuery(function($) {

    var $container = $('#carrier-contacts');

    if (!$container.length) {
        return;
    }

    // Enable drag-and-drop for Contact Information sections.
    var $contactSections = $container.find('.carrier-contact-sections');

    $contactSections.sortable({
      items: '> .carrier-contact-section',
      handle: '> summary',
      placeholder: 'carrier-sort-placeholder',
      forcePlaceholderSize: true,
      tolerance: 'pointer',

      start: function(event, ui) {
        ui.item.data('wasOpen', ui.item.prop('open'));
        ui.item.prop('open', false);
      },

      update: function(event, ui) {
        ui.item.data('justDragged', true);
      },

      stop: function(event, ui) {
        ui.item.prop('open', ui.item.data('wasOpen'));
      }
    });

    // Enable drag-and-drop for rows within each Contact section.
    function initializeContactRowSorting() {
      $container.find('.carrier-contact-rows').each(function() {
        var $rows = $(this);

        if ($rows.hasClass('ui-sortable')) {
          return;
        }

        $rows.sortable({
          items: '> .carrier-contact-row',
          handle: '> summary',
          placeholder: 'carrier-sort-placeholder',
          forcePlaceholderSize: true,
          tolerance: 'pointer',

          start: function(event, ui) {
            ui.item.data('wasOpen', ui.item.prop('open'));
            ui.item.prop('open', false);
          },

          update: function(event, ui) {
            ui.item.data('justDragged', true);
          },

          stop: function(event, ui) {
            ui.item.prop('open', ui.item.data('wasOpen'));
          }
        });
      });
    }

    initializeContactRowSorting();

    // Prevent accidental dropdown toggling after dragging rows.
    $container.on(
      'click',
      '.carrier-contact-row > summary',
      function(e) {
        var $row = $(this).closest('.carrier-contact-row');

        if ($row.data('justDragged')) {
          e.preventDefault();
          $row.removeData('justDragged');
        }
      }
    );

    // Styling for draggable Contact Information rows.
    $('<style>')
        .text(`
          .carrier-contact-rows > .carrier-contact-row > summary {
            cursor: grab !important;
          }

          .carrier-contact-rows > .carrier-contact-row > summary:active {
            cursor: grabbing !important;
          }

          .carrier-contact-rows > .carrier-sort-placeholder {
            border: 2px dashed #2271b1;
            background: #f0f6fc;
            border-radius: 6px;
            margin-bottom: 10px;
            visibility: visible !important;
          }
        `)
        .appendTo('head');

    // Prevent accidental dropdown toggling after dragging.
    $contactSections.on(
      'click',
      '> .carrier-contact-section > summary',
      function(e) {
        var $section = $(this).closest('.carrier-contact-section');

        if ($section.data('justDragged')) {
          e.preventDefault();
          $section.removeData('justDragged');
        }
      }
    );

    $('<style>')
    .text(`
      .carrier-contact-sections > .carrier-contact-section > summary {
        cursor: grab !important;
      }

      .carrier-contact-sections > .carrier-contact-section > summary:active {
        cursor: grabbing !important;
      }

      .carrier-contact-sections > .carrier-sort-placeholder {
        border: 2px dashed #2271b1;
        background: #f0f6fc;
        border-radius: 6px;
        margin-bottom: 15px;
        visibility: visible !important;
      }
    `)
    .appendTo('head');

    // Unique indexes prevent collisions when sections or rows are removed.
    var nextSectionIndex = Date.now();
    var nextRowIndex = Date.now();

    /**
     * Create a nested contact row.
     */
    function createContactRow(sectionIndex) {

        var rowIndex = nextRowIndex++;

        var prefix = 'carrier_contact_sections[' +
            sectionIndex + '][rows][' + rowIndex + ']';

        var $row = $('<details>', {
            class: 'carrier-contact-row',
            open: true
        }).css({
            border: '1px solid #ddd',
            borderRadius: '6px',
            marginBottom: '10px',
            background: '#fff'
        });

        var $summary = $('<summary>')
            .text('New Contact Row')
            .css({
                padding: '12px',
                fontWeight: '600',
                cursor: 'pointer',
                background: '#fafafa'
            });

        var $content = $('<div>').css({
            padding: '14px'
        });

        var fields = {
            area: {
                label: 'Area',
                type: 'text'
            },
            phone: {
                label: 'Phone Number',
                type: 'tel'
            },
            email: {
                label: 'Email Address',
                type: 'email'
            }
        };

        $.each(fields, function(key, field) {

            $content.append(
                $('<p>').append(
                    $('<label>').append(
                        $('<strong>').text(field.label)
                    )
                )
            );

            var classes = 'widefat';

            if (key === 'area') {
                classes += ' carrier-contact-row-area';
            }

            $content.append(
                $('<input>', {
                    type: field.type,
                    class: classes,
                    name: prefix + '[' + key + ']'
                })
            );

        });

        // Optional Area Description
        var $descriptionLabel = $('<p>').append(
            $('<label>').append(
                $('<strong>').text('Area Description (Optional)')
            )
        );

        var $descriptionInput = $('<textarea>', {
            class: 'widefat',
            rows: 3,
            name: prefix + '[description]'
        });

        // Place description immediately after the Area input.
        var $areaInput = $content.find('.carrier-contact-row-area');

        $areaInput.after($descriptionInput);
        $areaInput.after($descriptionLabel);

        $content.append(
            $('<p>').append(
                $('<button>', {
                    type: 'button',
                    class: 'button-link-delete carrier-contact-row-remove',
                    text: 'Remove Row'
                })
            )
        );

        $row.append($summary, $content);

        return $row;
    }

    /**
     * Create a contact section.
     */
    function createContactSection() {

        var sectionIndex = nextSectionIndex++;

        var $section = $('<details>', {
            class: 'carrier-contact-section',
            open: true
        }).css({
            border: '1px solid #dcdcde',
            borderRadius: '6px',
            marginBottom: '15px',
            background: '#fff'
        });

        var $summary = $('<summary>')
            .text('New Contact Section')
            .css({
                padding: '14px',
                fontWeight: '600',
                cursor: 'pointer',
                background: '#f6f7f7'
            });

        var $content = $('<div>', {
            class: 'carrier-contact-section-content'
        }).css({
            padding: '16px'
        });

        $content.append(
            $('<p>').append(
                $('<label>').append(
                    $('<strong>').text('Section Title')
                )
            )
        );

        $content.append(
            $('<input>', {
                type: 'text',
                class: 'widefat carrier-contact-section-title',
                name: 'carrier_contact_sections[' +
                    sectionIndex + '][title]'
            })
        );

        $content.append(
            $('<div>', {
                class: 'carrier-contact-rows'
            }).css({
                marginTop: '15px'
            })
        );

        $content.append(
            $('<p>').append(
                $('<button>', {
                    type: 'button',
                    class: 'button carrier-contact-row-add',
                    text: 'Add Contact Row'
                })
            )
        );

        $content.append(
            $('<p>').append(
                $('<button>', {
                    type: 'button',
                    class: 'button-link-delete carrier-contact-section-remove',
                    text: 'Remove Section'
                })
            )
        );

        $section.append($summary, $content);

        return $section;
    }

    /**
     * Add a new contact section.
     */
    $container.on('click', '.carrier-contact-section-add', function(e) {
      e.preventDefault();

      $container.find('.carrier-contact-sections')
        .append(createContactSection());

      initializeContactRowSorting();
    });

    /**
     * Remove a contact section and its nested rows.
     */
    $container.on('click', '.carrier-contact-section-remove', function(e) {

        e.preventDefault();

        $(this).closest('.carrier-contact-section').remove();

    });

    /**
     * Add a contact row to its parent section only.
     */
    $container.on('click', '.carrier-contact-row-add', function(e) {

        e.preventDefault();

        var $section = $(this).closest('.carrier-contact-section');

        var name = $section
            .find('.carrier-contact-section-title')
            .first()
            .attr('name');

        var match = name && name.match(
            /^carrier_contact_sections\[([^\]]+)\]\[title\]$/
        );

        if (!match) {
            console.error('Could not identify contact section.');
            return;
        }

        $section.children('.carrier-contact-section-content')
            .children('.carrier-contact-rows')
            .append(createContactRow(match[1]));

    });

    /**
     * Remove an individual contact row.
     */
    $container.on('click', '.carrier-contact-row-remove', function(e) {

        e.preventDefault();

        $(this).closest('.carrier-contact-row').remove();

    });

    /**
     * Update section headings automatically.
     */
    $container.on('input', '.carrier-contact-section-title', function() {

        var title = $(this).val().trim();

        $(this).closest('.carrier-contact-section')
            .children('summary')
            .text(title || 'New Contact Section');

    });

    /**
     * Update contact row headings automatically.
     */
    $container.on('input', '.carrier-contact-row-area', function() {

        var area = $(this).val().trim();

        $(this).closest('.carrier-contact-row')
            .children('summary')
            .text(area || 'New Contact Row');

    });

});
JS
    );

});