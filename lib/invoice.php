<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/fpdf.php';

function generateInvoiceNumber(int $orderId): string {
    return 'SDT-' . date('Ymd') . '-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT);
}

function buildInvoiceHtml(array $order, array $items, array $user, ?array $billing, ?array $shipping): string {
    $rows = '';
    foreach ($items as $it) {
        $rows .= '<tr><td>' . sanitize($it['name']) . '</td><td align="right">' . (int)$it['quantity'] . '</td><td align="right">₹' . number_format((float)$it['unit_price'], 2) . '</td><td align="right">₹' . number_format((float)$it['line_total'], 2) . '</td></tr>';
    }
    $billingHtml = $billing ? sanitize($billing['name'] . ', ' . $billing['line1'] . ', ' . ($billing['line2'] ?: '') . ', ' . $billing['city'] . ', ' . $billing['state'] . ' ' . $billing['pincode']) : '';
    $shippingHtml = $shipping ? sanitize($shipping['name'] . ', ' . $shipping['line1'] . ', ' . ($shipping['line2'] ?: '') . ', ' . $shipping['city'] . ', ' . $shipping['state'] . ' ' . $shipping['pincode']) : '';
    return '<html><head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif} table{width:100%;border-collapse:collapse} th,td{border:1px solid #ddd;padding:8px}</style></head><body>' .
        '<h2>Invoice ' . sanitize($order['invoice_number']) . '</h2>' .
        '<p>Order ID: ' . (int)$order['id'] . ' | Date: ' . sanitize($order['created_at']) . '</p>' .
        '<p>Buyer: ' . sanitize($user['name']) . ' (' . sanitize($user['email']) . ')</p>' .
        '<p>GSTIN: ' . sanitize($order['gstin'] ?? '') . '</p>' .
        '<p><strong>Billing:</strong> ' . $billingHtml . '</p>' .
        '<p><strong>Shipping:</strong> ' . $shippingHtml . '</p>' .
        '<table><thead><tr><th>Item</th><th>Qty</th><th>Rate</th><th>Total</th></tr></thead><tbody>' . $rows . '</tbody></table>' .
        '<h3>Total: ₹' . number_format((float)$order['grand_total'], 2) . ' (incl. tax ₹' . number_format((float)$order['tax_amount'], 2) . ')</h3>' .
        '</body></html>';
}

function saveInvoicePdf(array $order, array $items, array $user, ?array $billing, ?array $shipping): string {
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',16);
    $pdf->Cell(0,10,'Invoice ' . $order['invoice_number'],0,1);
    $pdf->SetFont('Arial','',12);
    $pdf->Cell(0,8,'Order ID: ' . $order['id'] . '   Date: ' . $order['created_at'],0,1);
    $pdf->Cell(0,8,'Buyer: ' . $user['name'] . ' (' . $user['email'] . ')',0,1);
    if (!empty($order['gstin'])) {
        $pdf->Cell(0,8,'GSTIN: ' . $order['gstin'],0,1);
    }
    if ($billing) {
        $pdf->MultiCell(0,6,'Billing: ' . $billing['name'] . ', ' . $billing['line1'] . ', ' . ($billing['line2'] ?: '') . ', ' . $billing['city'] . ', ' . $billing['state'] . ' ' . $billing['pincode']);
    }
    if ($shipping) {
        $pdf->MultiCell(0,6,'Shipping: ' . $shipping['name'] . ', ' . $shipping['line1'] . ', ' . ($shipping['line2'] ?: '') . ', ' . $shipping['city'] . ', ' . $shipping['state'] . ' ' . $shipping['pincode']);
    }
    $pdf->Ln(4);
    $pdf->SetFont('Arial','B',12);
    $pdf->Cell(120,8,'Item');
    $pdf->Cell(20,8,'Qty',0,0,'R');
    $pdf->Cell(25,8,'Rate',0,0,'R');
    $pdf->Cell(25,8,'Total',0,1,'R');
    $pdf->SetFont('Arial','',12);
    foreach ($items as $it) {
        $pdf->Cell(120,8,$it['name']);
        $pdf->Cell(20,8,(string)$it['quantity'],0,0,'R');
        $pdf->Cell(25,8,number_format((float)$it['unit_price'],2),0,0,'R');
        $pdf->Cell(25,8,number_format((float)$it['line_total'],2),0,1,'R');
    }
    $pdf->Ln(2);
    $pdf->SetFont('Arial','B',12);
    $pdf->Cell(165,8,'Tax',0,0,'R');
    $pdf->Cell(25,8,'₹' . number_format((float)$order['tax_amount'],2),0,1,'R');
    $pdf->Cell(165,8,'Grand Total',0,0,'R');
    $pdf->Cell(25,8,'₹' . number_format((float)$order['grand_total'],2),0,1,'R');

    $dir = __DIR__ . '/../storage/invoices';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $path = $dir . '/' . $order['invoice_number'] . '.pdf';
    $pdf->Output('F', $path);
    return $path;
}

?>
