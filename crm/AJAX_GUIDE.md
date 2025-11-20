# AJAX & jQuery Integration Guide

This document explains how to use AJAX and jQuery in the Agency CRM application.

## Overview

The application now uses jQuery for AJAX operations, making it more dynamic and user-friendly. Forms can be submitted without page reloads, data can be filtered and searched in real-time, and the dashboard auto-refreshes.

## Features

### 1. **AJAX Form Submissions**
Forms can be submitted via AJAX without page reloads.

### 2. **Dynamic Dashboard**
Dashboard KPIs auto-refresh every 30 seconds.

### 3. **AJAX Search**
Real-time search functionality with debouncing.

### 4. **AJAX Filters**
Filter data without page reloads.

### 5. **AJAX Delete Operations**
Delete items with confirmation dialogs via AJAX.

## Usage Examples

### AJAX Form Submission

Add `data-ajax="true"` to any form to enable AJAX submission:

```html
<form method="POST" action="pages/api/common.php" data-ajax="true" data-redirect="pages/view-expenses.php">
    <input type="hidden" name="action" value="add_expense">
    <input type="text" name="description" required>
    <input type="number" name="amount" required>
    <button type="submit">Submit</button>
</form>
```

**Attributes:**
- `data-ajax="true"` - Enables AJAX submission
- `data-redirect="url"` - Redirect after successful submission (optional)
- `data-callback="functionName"` - Call JavaScript function after success (optional)

### AJAX Delete Button

Add `data-ajax-delete` attribute to delete buttons:

```html
<button data-ajax-delete="pages/api/common.php?action=delete_expense&id=123" 
        data-confirm="Are you sure?" 
        data-redirect="pages/view-expenses.php">
    Delete
</button>
```

**Attributes:**
- `data-ajax-delete="url"` - API endpoint URL
- `data-confirm="message"` - Confirmation message (optional)
- `data-redirect="url"` - Redirect after deletion (optional)

### AJAX Search

Add `data-ajax-search` to search inputs:

```html
<input type="text" 
       data-ajax-search="pages/api/common.php?action=search&type=expenses"
       data-target="#search-results"
       data-min-length="2"
       placeholder="Search...">
<div id="search-results"></div>
```

**Attributes:**
- `data-ajax-search="url"` - Search API endpoint
- `data-target="#element"` - Element to update with results
- `data-min-length="2"` - Minimum characters before searching

### AJAX Filters

Add `data-ajax-filter="true"` to filter forms:

```html
<form data-ajax-filter="true" data-target="#filter-results">
    <select name="status">
        <option value="">All</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
    </select>
</form>
<div id="filter-results">
    <!-- Results will be updated here -->
</div>
```

### Using AjaxHelper in JavaScript

The `AjaxHelper` object provides convenient methods for AJAX operations:

```javascript
// POST request
AjaxHelper.post('pages/api/common.php', {
    action: 'update_status',
    id: 123,
    status: 'approved'
}, {
    showLoading: true,
    loadingElement: $('#submit-btn'),
    showAlert: true,
    redirect: 'pages/view-expenses.php',
    callback: function(response) {
        console.log('Success:', response);
    }
});

// GET request
AjaxHelper.get('pages/api/common.php?action=search&type=expenses&q=test', {
    callback: function(response) {
        console.log('Results:', response.results);
    }
});

// Show alert
AjaxHelper.showAlert('Operation successful!', 'success');
AjaxHelper.showAlert('Error occurred!', 'error');
AjaxHelper.showAlert('Warning message', 'warning');
```

## API Endpoints

### Common API (`pages/api/common.php`)

**Actions:**
- `delete_expense` - Delete an expense
- `update_status` - Update status of expenses/tasks/leads
- `update_priority` - Update priority of tasks/leads
- `search` - Search expenses/tasks/leads

**Example:**
```javascript
$.ajax({
    url: 'pages/api/common.php',
    type: 'POST',
    data: {
        action: 'update_status',
        id: 123,
        status: 'approved',
        table: 'expenses'
    },
    dataType: 'json',
    success: function(response) {
        if (response.success) {
            AjaxHelper.showAlert(response.message, 'success');
        }
    }
});
```

### Dashboard API (`pages/api/dashboard.php`)

Returns dashboard statistics:

```javascript
$.ajax({
    url: 'pages/api/dashboard.php',
    type: 'GET',
    dataType: 'json',
    success: function(response) {
        if (response.success) {
            console.log('MTD:', response.data.total_mtd);
            console.log('YTD:', response.data.total_ytd);
        }
    }
});
```

## Global JavaScript Variables

- `window.BASE_URL` - Base URL of the application
- `window.AjaxHelper` - AJAX helper object
- `window.showAlert(message, type)` - Show alert message

## Auto-Initialized Features

The following features are automatically initialized on page load:

1. **Theme Management** - Dark/light mode toggle
2. **Sidebar** - Mobile sidebar toggle
3. **Mobile Search** - Mobile search functionality
4. **Time Updates** - Live clock updates
5. **Auto-Hide Alerts** - Alerts auto-hide after 5 seconds
6. **File Validation** - File upload validation
7. **Form Validation** - Required field validation
8. **Number Formatting** - Auto-format currency inputs
9. **AJAX Forms** - Forms with `data-ajax="true"`
10. **AJAX Delete** - Buttons with `data-ajax-delete`
11. **AJAX Filters** - Forms with `data-ajax-filter="true"`
12. **AJAX Search** - Inputs with `data-ajax-search`

## Best Practices

1. **Always use `data-ajax` attributes** for forms that should submit via AJAX
2. **Provide user feedback** using `AjaxHelper.showAlert()`
3. **Show loading states** using `AjaxHelper.showLoading()`
4. **Handle errors gracefully** with error callbacks
5. **Use debouncing** for search inputs (already implemented)
6. **Validate on both client and server side**

## Migration Guide

### Converting Existing Forms to AJAX

**Before:**
```html
<form method="POST" action="pages/add-expense.php">
    <!-- form fields -->
    <button type="submit">Submit</button>
</form>
```

**After:**
```html
<form method="POST" action="pages/add-expense.php" data-ajax="true" data-redirect="pages/view-expenses.php">
    <!-- form fields -->
    <button type="submit">Submit</button>
</form>
```

### Converting Delete Links to AJAX

**Before:**
```html
<a href="pages/delete-expense.php?id=123" onclick="return confirm('Delete?')">Delete</a>
```

**After:**
```html
<button data-ajax-delete="pages/api/common.php?action=delete_expense&id=123" 
        data-confirm="Are you sure you want to delete this expense?">
    Delete
</button>
```

## Troubleshooting

### AJAX requests not working

1. Check browser console for errors
2. Verify jQuery is loaded: `console.log(typeof $)`
3. Check BASE_URL is set: `console.log(window.BASE_URL)`
4. Verify API endpoint exists and returns JSON

### Forms submitting normally instead of AJAX

1. Ensure `data-ajax="true"` is present on the form
2. Check that `main.js` is loaded
3. Verify jQuery is loaded before `main.js`

### Alerts not showing

1. Check if `AjaxHelper` is available: `console.log(window.AjaxHelper)`
2. Verify alert container exists in DOM
3. Check for JavaScript errors in console

## Support

For issues or questions, refer to the main README.md or check the code comments in `assets/js/main.js`.

