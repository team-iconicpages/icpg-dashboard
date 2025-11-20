<?php
require_once '../includes/db.php';
require_once '../includes/config.php';
requireLogin();

$invoice_id = $_GET['id'] ?? 0;

// Get invoice details
$stmt = $pdo->prepare("SELECT i.*, c.name as client_name, c.company as client_company, c.email as client_email, c.phone as client_phone, c.address as client_address 
                       FROM invoices i 
                       INNER JOIN clients c ON i.client_id = c.id
                       WHERE i.id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found");
}

// Get invoice items
$stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
$stmt->execute([$invoice_id]);
$items = $stmt->fetchAll();

// Get payments
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as paid FROM payments WHERE invoice_id = ? AND status = 'completed'");
$stmt->execute([$invoice_id]);
$paid_amount = $stmt->fetchColumn();

// Logo paths
$base_path = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
$logo_light = $base_path . 'assets/images/logo-dark.png';
$logo_dark = $base_path . 'assets/images/logo-light.png';
$logo_path = file_exists($logo_light) ? $logo_light : (file_exists($logo_dark) ? $logo_dark : '');

// Convert logo to base64 if exists
$logo_base64 = '';
if ($logo_path && file_exists($logo_path)) {
    $logo_data = file_get_contents($logo_path);
    $logo_ext = pathinfo($logo_path, PATHINFO_EXTENSION);
    $logo_base64 = 'data:image/' . ($logo_ext === 'png' ? 'png' : 'jpeg') . ';base64,' . base64_encode($logo_data);
}

$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice ' . escape($invoice['invoice_number']) . '</title>
    <style>
        @page {
            margin: 20mm;
            size: A4;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: #1f2937;
            line-height: 1.6;
            background: #ffffff;
        }
        .invoice-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20mm;
            background: #ffffff;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid #1b3e98;
        }
        .logo-section {
            flex: 1;
        }
        .logo {
            max-width: 200px;
            max-height: 80px;
            margin-bottom: 10px;
        }
        .company-info {
            margin-top: 10px;
        }
        .company-info h1 {
            font-size: 28px;
            color: #1b3e98;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .company-info p {
            font-size: 12px;
            color: #6b7280;
        }
        .invoice-title {
            text-align: right;
            flex: 1;
        }
        .invoice-title h2 {
            font-size: 36px;
            color: #1b3e98;
            font-weight: 700;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .invoice-number {
            font-size: 14px;
            color: #6b7280;
            font-weight: 600;
        }
        .invoice-info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            gap: 30px;
        }
        .bill-to, .invoice-details {
            flex: 1;
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #1b3e98;
        }
        .bill-to h3, .invoice-details h3 {
            font-size: 16px;
            color: #1b3e98;
            font-weight: 700;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .bill-to p, .invoice-details p {
            font-size: 13px;
            color: #374151;
            margin-bottom: 8px;
            line-height: 1.8;
        }
        .bill-to strong {
            font-size: 16px;
            color: #111827;
            display: block;
            margin-bottom: 10px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .items-table thead {
            background: linear-gradient(135deg, #1b3e98 0%, #2563eb 100%);
            color: #ffffff;
        }
        .items-table th {
            padding: 15px 12px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .items-table th.text-right {
            text-align: right;
        }
        .items-table tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }
        .items-table tbody tr:hover {
            background: #f9fafb;
        }
        .items-table td {
            padding: 15px 12px;
            font-size: 13px;
            color: #374151;
        }
        .items-table td.text-right {
            text-align: right;
        }
        .totals-section {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        .totals-box {
            width: 350px;
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 14px;
            color: #374151;
        }
        .totals-row.total {
            border-top: 2px solid #1b3e98;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 18px;
            font-weight: 700;
            color: #1b3e98;
        }
        .totals-row.balance {
            border-top: 1px solid #d1d5db;
            margin-top: 5px;
            padding-top: 10px;
            font-weight: 600;
        }
        .notes-section {
            margin-top: 40px;
            padding: 20px;
            background: #f9fafb;
            border-radius: 8px;
            border-left: 4px solid #1b3e98;
        }
        .notes-section h3 {
            font-size: 16px;
            color: #1b3e98;
            font-weight: 700;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .notes-section p {
            font-size: 13px;
            color: #374151;
            line-height: 1.8;
        }
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 12px;
            color: #6b7280;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-draft { background: #e5e7eb; color: #374151; }
        .status-sent { background: #dbeafe; color: #1e40af; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-partial { background: #fef3c7; color: #92400e; }
        .status-overdue { background: #fee2e2; color: #991b1b; }
        @media print {
            .invoice-container {
                padding: 0;
            }
            body {
                background:rgb(222, 230, 255);
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="header">
            <div class="logo-section">
                ' . ($logo_base64 ? '<img src="' . $logo_base64 . '" alt="Logo" class="logo">' : '<div class="company-info"></div>') . '
                ' . (!$logo_base64 ? '' : '<div class="company-info"></div>') . '
            </div>
            <div class="invoice-title">
                <h2>INVOICE</h2>
                <div class="invoice-number">Invoice #: ' . escape($invoice['invoice_number']) . '</div>
            </div>
        </div>
        
        <div class="invoice-info-section">
            <div class="bill-to">
                <h3>Bill To</h3>
                <p><strong>' . escape($invoice['client_name']) . '</strong></p>';
if ($invoice['client_company']) {
    $html .= '<p>' . escape($invoice['client_company']) . '</p>';
}
if ($invoice['client_address']) {
    $html .= '<p>' . nl2br(escape($invoice['client_address'])) . '</p>';
}
if ($invoice['client_email']) {
    $html .= '<p><strong>Email:</strong> ' . escape($invoice['client_email']) . '</p>';
}
if ($invoice['client_phone']) {
    $html .= '<p><strong>Phone:</strong> ' . escape($invoice['client_phone']) . '</p>';
}
$html .= '</div>
            <div class="invoice-details">
                <h3>Invoice Details</h3>
                <p><strong>Issue Date:</strong> ' . formatDate($invoice['issue_date']) . '</p>';
if ($invoice['due_date']) {
    $html .= '<p><strong>Due Date:</strong> ' . formatDate($invoice['due_date']) . '</p>';
}
$html .= '<p><strong>Status:</strong> <span class="status-badge status-' . $invoice['status'] . '">' . ucfirst($invoice['status']) . '</span></p>
            </div>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>HSN/SAC</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Discount</th>
                    <th class="text-right">Tax %</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>';

foreach ($items as $item) {
    $html .= '<tr>
                <td>' . escape($item['description']) . '</td>
                <td>' . escape($item['hsn_sac'] ?? 'N/A') . '</td>
                <td class="text-right">' . $item['quantity'] . '</td>
                <td class="text-right">' . formatCurrency($item['unit_price']) . '</td>
                <td class="text-right">' . formatCurrency($item['discount_amount']) . '</td>
                <td class="text-right">' . number_format($item['tax_percent'], 2) . '%</td>
                <td class="text-right"><strong>' . formatCurrency($item['line_total']) . '</strong></td>
              </tr>';
}

$html .= '</tbody>
        </table>
        
        <div class="totals-section">
            <div class="totals-box">
                <div class="totals-row">
                    <span>Subtotal:</span>
                    <span><strong>' . formatCurrency($invoice['subtotal']) . '</strong></span>
                </div>';
if ($invoice['discount'] > 0) {
    $html .= '<div class="totals-row">
                    <span>Discount:</span>
                    <span>' . formatCurrency($invoice['discount']) . '</span>
                </div>';
}
if ($invoice['tax_total'] > 0) {
    $html .= '<div class="totals-row">
                    <span>Tax:</span>
                    <span>' . formatCurrency($invoice['tax_total']) . '</span>
                </div>';
}
$html .= '<div class="totals-row total">
                    <span>Total:</span>
                    <span>' . formatCurrency($invoice['total']) . '</span>
                </div>';
if ($paid_amount > 0) {
    $html .= '<div class="totals-row">
                    <span>Paid:</span>
                    <span style="color: #059669;">' . formatCurrency($paid_amount) . '</span>
                </div>
                <div class="totals-row balance">
                    <span>Balance:</span>
                    <span style="color: ' . ($invoice['total'] - $paid_amount > 0 ? '#dc2626' : '#059669') . ';">' . formatCurrency($invoice['total'] - $paid_amount) . '</span>
                </div>';
}
$html .= '</div>
        </div>';

if ($invoice['notes']) {
    $html .= '<div class="notes-section">
                <h3>Notes</h3>
                <p>' . nl2br(escape($invoice['notes'])) . '</p>
              </div>';
}

$html .= '<div class="footer">
            <p><strong>Thank you for your business!</strong></p>
            <p>This is a computer-generated invoice. For any queries, please contact us.</p>
        </div>
    </div>
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>';

// Output as HTML (for browser print to PDF)
header('Content-Type: text/html; charset=UTF-8');
echo $html;
?>
