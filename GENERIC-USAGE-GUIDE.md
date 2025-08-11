# WPForms Generic Table Display - Usage Guide

This generic version allows you to display any WPForms entries in a table by specifying field IDs, titles, and summary options through shortcode parameters.

## 🚀 Basic Usage

```
[wpforms_entries_table form_id="123" field_mapping="1,2,3" field_titles="Name,Email,Phone"]
```

## 📋 All Available Parameters

### Required Parameters
- **`form_id`** - Your WPForms form ID
- **`field_mapping`** - Comma-separated list of WPForms field IDs
- **`field_titles`** - Comma-separated list of column titles (must match number of field IDs)

### Optional Parameters
- **`height`** - Maximum table height (default: "500px")
- **`show_summary`** - Show summary totals (default: "true")
- **`summary_fields`** - Which field indices to sum (0-based, excluding date) - **leave empty to hide summary section**
- **`summary_labels`** - Labels for summary fields
- **`attendance_field`** - Which field represents attendance for filtering summaries

## 📊 Examples

### Simple Contact Form
```
[wpforms_entries_table 
    form_id="123" 
    field_mapping="1,2,3" 
    field_titles="Full Name,Email,Message"
    show_summary="false"]
```

### Event Registration with Summary
```
[wpforms_entries_table 
    form_id="456" 
    field_mapping="1,2,3,4,5,6" 
    field_titles="Name,Email,Attending,Adults,Youth,Kids"
    summary_fields="3,4,5" 
    summary_labels="Adults,Youth,Kids"
    attendance_field="2"]
```

### Survey Results
```
[wpforms_entries_table 
    form_id="789" 
    field_mapping="1,2,3,4,5" 
    field_titles="Name,Age,Rating,Comments,Location"
    height="600px"
    show_summary="false"]
```

### Product Orders
```
[wpforms_entries_table 
    form_id="101" 
    field_mapping="1,2,3,4,5" 
    field_titles="Customer,Email,Product,Quantity,Total"
    summary_fields="3,4" 
    summary_labels="Items,Revenue"
    show_summary="true"]
```

## 🔍 How to Find Your Field IDs

1. **Go to WPForms > All Forms** in your WordPress admin
2. **Edit your form**
3. **Click on each field** to see its Field ID in the Advanced Options
4. **Note down the Field IDs** in the order you want them displayed

## ⚙️ Parameter Details

### field_mapping
- List your WPForms field IDs in the order you want columns to appear
- Example: `"1,3,5,7"` will show fields 1, 3, 5, and 7 in that order

### field_titles
- Column headers for your table
- Must have the same number of titles as field IDs
- Example: `"Name,Email,Phone,Message"`

### summary_fields
- **0-based indices** of fields to sum up (excluding the date column)
- These are positions in your `field_mapping` array, not the actual WPForms field IDs
- If your field_mapping is `"1,8,7,10,13,11"` and you want to sum the last 3 fields (10,13,11):
- Use `summary_fields="3,4,5"` (because field 10 is at index 3, field 13 is at index 4, field 11 is at index 5)

### attendance_field
- **0-based index** of the field that determines if entry should be counted in summary
- This is the position in your `field_mapping` array, not the actual WPForms field ID
- Only entries with "Yes" in this field will be included in totals
- If your field_mapping is `"1,8,7,10,13,11"` and field 7 is attendance:
- Use `attendance_field="2"` (because field 7 is at index 2 in the array)

## 🎨 Features

### Automatic Email Masking
- Fields with "email" in the title are automatically masked
- `john.doe@example.com` becomes `john****@example.com`

### Responsive Design
- Tables automatically adapt to screen size
- Horizontal scrolling on mobile devices
- Sticky headers when scrolling

### Alternating Row Colors
- Even rows: Light gray background
- Odd rows: White background
- Hover effect: Light blue highlight

### Summary Totals
- Automatically calculates sums for specified numeric fields
- Can filter by attendance field
- Shows individual totals and grand total

## 🛠️ Troubleshooting

### "Number of field titles must match number of field IDs"
- Count your field IDs: `"1,2,3"` = 3 fields
- Count your titles: `"Name,Email,Phone"` = 3 titles
- They must match exactly

### "No entries found"
- Check your form ID is correct
- Verify your form has submitted entries
- Ensure WPForms plugin is active

### Wrong data in columns
- Double-check your field IDs in WPForms admin
- Make sure field IDs exist in your form
- Verify field mapping order

### Summary not calculating correctly
- Check your `summary_fields` indices are 0-based
- Verify `attendance_field` index is correct
- Ensure summary fields contain numeric values

## 📝 Complete Example

For a wedding RSVP form with these fields:
- Field 1: Full Name
- Field 2: Email  
- Field 3: Will you attend? (Yes/No)
- Field 4: Number of Adults
- Field 5: Number of Children
- Field 6: Dietary Requirements

```
[wpforms_entries_table 
    form_id="4513"
    field_mapping="1,2,3,4,5,6" 
    field_titles="Full Name,Email,Attending,Adults,Children,Dietary"
    summary_fields="3,4" 
    summary_labels="Adults,Children"
    attendance_field="2"
    height="600px"]
```

This will:
- Display all 6 fields in a table
- Show summary totals for Adults and Children
- Only count entries where "Attending" = "Yes"
- Mask email addresses automatically
- Set table height to 600px

## 🔒 Security Notes

- Current setup allows public access to form entries
- To restrict access, modify the `permission_callback` in the PHP code
- Consider who should be able to view form submissions

## 📱 Mobile Compatibility

- Tables are fully responsive
- Horizontal scrolling on small screens
- Compressed layout for better mobile viewing
- Touch-friendly interface

---

**Need help?** Check that your field IDs and indices are correct, and ensure your form has submitted entries to display.
