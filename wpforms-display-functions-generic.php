<?php
// Register REST API endpoint for WPForms entries
add_action('rest_api_init', function () {
    register_rest_route('wpforms/v1', '/entries/(?P<form_id>\d+)', array(
        'methods' => 'GET',
        'callback' => 'get_wpforms_entries',
        'permission_callback' => '__return_true',
    ));
});

// Get WPForms entries
function get_wpforms_entries($request) {
    $form_id = $request['form_id'];
    
    if (!function_exists('wpforms')) {
        return new WP_Error('wpforms_not_active', 'WPForms plugin is not active');
    }
    
    global $wpdb;
    $entries_table = $wpdb->prefix . 'wpforms_entries';
    $entry_fields_table = $wpdb->prefix . 'wpforms_entry_fields';
    
    $entries = $wpdb->get_results($wpdb->prepare("
        SELECT entry_id, form_id, date FROM {$entries_table} 
        WHERE form_id = %d 
        ORDER BY date DESC
    ", $form_id));
    
    if (empty($entries)) {
        return array('entries' => array(), 'message' => 'No entries found');
    }
    
    $formatted_entries = array();
    foreach ($entries as $entry) {
        $fields = $wpdb->get_results($wpdb->prepare("
            SELECT field_id, value FROM {$entry_fields_table} 
            WHERE entry_id = %d
        ", $entry->entry_id), OBJECT_K);
        
        $entry_data = array(
            'id' => $entry->entry_id,
            'date' => date('M j, Y g:i A', strtotime($entry->date)),
            'fields' => array()
        );
        
        foreach ($fields as $field_id => $field) {
            $entry_data['fields'][$field_id] = sanitize_text_field($field->value);
        }
        
        $formatted_entries[] = $entry_data;
    }
    
    return array('success' => true, 'entries' => $formatted_entries);
}

// Register shortcode
add_shortcode('wpforms_entries_table', 'wpforms_entries_table_shortcode');

function wpforms_entries_table_shortcode($atts) {
    $atts = shortcode_atts(array(
        'form_id' => '4513',
        'height' => '500px',
        'field_mapping' => '1,8,7,10,13,11',
        'field_titles' => 'Full Name,Email,Will you attend,Adults,Youth,Kids',
        'show_summary' => 'true',
        'summary_fields' => '', // Which field indices to sum up (0-based, excluding date) - leave empty to hide summary
        'summary_labels' => 'Adults,Youth,Kids',
        'attendance_field' => '2' // Which field index represents attendance (0-based, excluding date)
    ), $atts);
    
    $field_ids = explode(',', trim($atts['field_mapping']));
    $field_titles = explode(',', trim($atts['field_titles']));
    $summary_fields = !empty($atts['summary_fields']) ? explode(',', trim($atts['summary_fields'])) : array();
    $summary_labels = !empty($atts['summary_labels']) ? explode(',', trim($atts['summary_labels'])) : array();
    $attendance_field = intval($atts['attendance_field']);
    $show_summary = ($atts['show_summary'] === 'true');
    
    // Ensure we have matching number of field IDs and titles
    if (count($field_titles) !== count($field_ids)) {
        return '<div class="wpforms-error">Error: Number of field titles must match number of field IDs.</div>';
    }
    
    $table_id = 'wpforms-table-' . uniqid();
    
    ob_start();
    ?>
    <div id="<?php echo esc_attr($table_id); ?>" class="wpforms-entries-container">
        <div class="wpforms-loading">
            <p>Loading entries for form <?php echo esc_html($atts['form_id']); ?>...</p>
        </div>
        <div class="wpforms-error" style="display:none;">
            <p>Error loading entries. Please check your form ID and ensure you have entries.</p>
        </div>
        <?php if ($show_summary && !empty($summary_fields) && !empty(trim($atts['summary_fields']))): ?>
        <div class="wpforms-summary" style="display:none;">
            <h3>Summary Totals</h3>
            <div class="summary-stats">
                <?php foreach ($summary_fields as $index => $field_index): ?>
                    <?php $label = isset($summary_labels[$index]) ? $summary_labels[$index] : 'Field ' . ($field_index + 1); ?>
                    <div class="stat-item">
                        <span class="stat-label"><?php echo esc_html($label); ?>:</span>
                        <span class="stat-value" id="total-<?php echo esc_attr($index); ?>">0</span>
                    </div>
                <?php endforeach; ?>
                <div class="stat-item total">
                    <span class="stat-label">Total:</span>
                    <span class="stat-value" id="grand-total">0</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <div class="wpforms-table-wrapper" style="display:none;">
            <table class="wpforms-entries-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <?php foreach ($field_titles as $title): ?>
                            <th><?php echo esc_html(trim($title)); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    
    <style>
        .wpforms-entries-container {
            margin: 20px 0;
            font-family: Arial, sans-serif;
        }
        
        .wpforms-loading, .wpforms-error {
            text-align: center;
            padding: 20px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .wpforms-error {
            background: #ffe6e6;
            border-color: #ff9999;
            color: #cc0000;
        }
        
        .wpforms-summary {
            background: #f0f8ff;
            border: 1px solid #b3d9ff;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .wpforms-summary h3 {
            margin: 0 0 15px 0;
            color: #2c5aa0;
            font-size: 18px;
        }
        
        .summary-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 80px;
        }
        
        .stat-item.total {
            border-left: 2px solid #2c5aa0;
            padding-left: 20px;
            margin-left: 10px;
        }
        
        .stat-label {
            font-weight: bold;
            color: #555;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c5aa0;
        }
        
        .stat-item.total .stat-value {
            color: #d63384;
            font-size: 28px;
        }
        
        @media (max-width: 768px) {
            .summary-stats {
                justify-content: center;
            }
            
            .stat-item.total {
                border-left: none;
                border-top: 2px solid #2c5aa0;
                padding-left: 0;
                padding-top: 15px;
                margin-left: 0;
                margin-top: 15px;
            }
        }
        
        .wpforms-table-wrapper {
            overflow-x: auto;
            max-height: <?php echo esc_attr($atts['height']); ?>;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .wpforms-entries-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        .wpforms-entries-table th {
            background: #f8f9fa;
            padding: 12px 8px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #dee2e6;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .wpforms-entries-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: top;
        }
        
        .wpforms-entries-table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .wpforms-entries-table tbody tr:nth-child(odd) {
            background-color: #ffffff;
        }
        
        .wpforms-entries-table tbody tr:hover {
            background-color: #e3f2fd;
        }
        
        @media (max-width: 768px) {
            .wpforms-entries-table th,
            .wpforms-entries-table td {
                padding: 8px 4px;
                font-size: 14px;
            }
        }
    </style>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('<?php echo esc_js($table_id); ?>');
        const loading = container.querySelector('.wpforms-loading');
        const error = container.querySelector('.wpforms-error');
        const tableWrapper = container.querySelector('.wpforms-table-wrapper');
        const tbody = container.querySelector('tbody');
        const summaryContainer = container.querySelector('.wpforms-summary');
        
        // Configuration from PHP
        const config = {
            fieldIds: <?php echo json_encode($field_ids); ?>,
            fieldTitles: <?php echo json_encode($field_titles); ?>,
            summaryFields: <?php echo json_encode($summary_fields); ?>,
            summaryLabels: <?php echo json_encode($summary_labels); ?>,
            attendanceField: <?php echo intval($attendance_field); ?>,
            showSummary: <?php echo $show_summary ? 'true' : 'false'; ?>
        };
        
        console.log('Config:', config);
        
        // Helper function to mask email addresses
        function maskEmail(email) {
            if (!email || email === 'N/A' || email.indexOf('@') === -1) return email;
            const atIndex = email.indexOf('@');
            if (atIndex <= 0) return email;
            
            const localPart = email.substring(0, atIndex);
            const domainPart = email.substring(atIndex);
            
            if (localPart.length <= 4) {
                return localPart + domainPart;
            } else {
                const visiblePart = localPart.substring(0, 4);
                const maskedPart = '*'.repeat(localPart.length - 4);
                return visiblePart + maskedPart + domainPart;
            }
        }
        
        // Helper function to check if field should be treated as email
        function isEmailField(fieldTitle) {
            return fieldTitle.toLowerCase().includes('email');
        }
        
        // Fetch and display entries
        fetch('<?php echo rest_url('wpforms/v1/entries/'); ?><?php echo intval($atts['form_id']); ?>', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            loading.style.display = 'none';
            
            if (data.success && data.entries && data.entries.length > 0) {
                // Initialize summary totals
                const summaryTotals = new Array(config.summaryFields.length).fill(0);
                let grandTotal = 0;
                
                // Process each entry
                data.entries.forEach((entry) => {
                    const row = tbody.insertRow();
                    
                    // Add date column
                    const dateCell = row.insertCell();
                    dateCell.textContent = entry.date;
                    
                    // Add data columns based on field mapping
                    config.fieldIds.forEach((fieldId, index) => {
                        const cell = row.insertCell();
                        let value = entry.fields[fieldId] || '';
                        
                        // Apply email masking if this appears to be an email field
                        if (isEmailField(config.fieldTitles[index])) {
                            value = maskEmail(value) || 'N/A';
                        } else if (value === '' || value === null || value === undefined) {
                            // For numeric fields, default to 0, for text fields default to N/A
                            const fieldTitle = config.fieldTitles[index].toLowerCase();
                            if (fieldTitle.includes('adult') || fieldTitle.includes('youth') || 
                                fieldTitle.includes('kid') || fieldTitle.includes('child') || 
                                fieldTitle.includes('count') || fieldTitle.includes('number') ||
                                fieldTitle.includes('quantity') || fieldTitle.includes('total') ||
                                fieldTitle.includes('amount')) {
                                value = '0';
                            } else {
                                value = 'N/A';
                            }
                        }
                        
                        cell.textContent = value;
                    });
                    
                    // Calculate summary totals if summary is enabled
                    if (config.showSummary && config.summaryFields.length > 0) {
                        // Check attendance field if specified
                        let shouldCount = true;
                        if (config.attendanceField >= 0) {
                            // attendance_field is now an index into the field_mapping array
                            if (config.attendanceField < config.fieldIds.length) {
                                const attendanceFieldId = config.fieldIds[config.attendanceField];
                                const attendanceValue = entry.fields[attendanceFieldId] || '';
                                shouldCount = attendanceValue.toLowerCase() === 'yes';
                                console.log('Attendance check - fieldIndex:', config.attendanceField, 'fieldId:', attendanceFieldId, 'value:', attendanceValue, 'shouldCount:', shouldCount);
                            }
                        }
                        
                        if (shouldCount) {
                            config.summaryFields.forEach((fieldIndex, summaryIndex) => {
                                const fieldIndexInt = parseInt(fieldIndex);
                                // fieldIndex is now an index into the field_mapping array
                                if (fieldIndexInt < config.fieldIds.length) {
                                    const fieldId = config.fieldIds[fieldIndexInt];
                                    const rawValue = entry.fields[fieldId] || '0';
                                    const value = parseInt(rawValue) || 0;
                                    console.log('Summary calc:', 'fieldIndex:', fieldIndexInt, 'fieldId:', fieldId, 'rawValue:', rawValue, 'value:', value);
                                    summaryTotals[summaryIndex] += value;
                                    grandTotal += value;
                                }
                            });
                        }
                    }
                });
                
                // Update summary display if enabled
                if (config.showSummary && summaryContainer) {
                    config.summaryFields.forEach((fieldIndex, summaryIndex) => {
                        const totalElement = document.getElementById('total-' + summaryIndex);
                        if (totalElement) {
                            totalElement.textContent = summaryTotals[summaryIndex];
                        }
                    });
                    
                    const grandTotalElement = document.getElementById('grand-total');
                    if (grandTotalElement) {
                        grandTotalElement.textContent = grandTotal;
                    }
                    
                    summaryContainer.style.display = 'block';
                }
                
                tableWrapper.style.display = 'block';
            } else {
                const colSpan = config.fieldIds.length + 1; // +1 for date column
                tbody.innerHTML = '<tr><td colspan="' + colSpan + '" style="text-align: center; padding: 20px;">' + 
                                 (data.message || 'No entries found') + '</td></tr>';
                tableWrapper.style.display = 'block';
            }
        })
        .catch(err => {
            console.error('Error loading entries:', err);
            loading.style.display = 'none';
            error.style.display = 'block';
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
