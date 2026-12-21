<?php

namespace App\Services;

use App\Models\BillingInvoice;
use App\Models\CraftNmbInvoice;
use App\Models\InvoiceBrandingSetting;
use Dompdf\Dompdf;
use Dompdf\Options;

class InvoicePdfService
{
    public function render(string $type, BillingInvoice|CraftNmbInvoice $invoice, ?InvoiceBrandingSetting $branding): string
    {
        if ($type === 'craft-nmb') {
            $logoPath = public_path('craft-silicon-invoice-logo.jpg');
            $logoDataUri = is_file($logoPath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath)) : null;
            $html = view('craft-nmb.invoice-pdf', compact('invoice', 'branding', 'logoDataUri'))->render();
            $options = new Options();
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $pdf = new Dompdf($options);
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();

            return $pdf->output();
        }

        $statement = $invoice->statement ?? [];
        $lines = [
            $branding?->company_name ?? ($type === 'craft-nmb' ? 'Craft Silicon' : 'Elma Bank'),
            $branding?->address ?? 'Address not configured',
        ];
        if ($branding?->phone) $lines[] = 'Phone: '.$branding->phone;
        if ($branding?->email) $lines[] = 'Email: '.$branding->email;
        if ($branding?->tagline) $lines[] = $branding->tagline;
        $lines[] = '';
        $lines[] = $type === 'craft-nmb' ? 'CRAFT SILICON' : 'INVOICE';
        $lines[] = 'Invoice number: '.$invoice->invoice_number;
        $lines[] = 'Invoice date: '.$invoice->created_at->format('d M Y');

        if ($type === 'craft-nmb') {
            $lines[] = 'Billed to: NMB Bank Plc';
            $lines[] = 'Billing period: '.$invoice->period_label.' ('.$invoice->period_start->format('d M Y').' - '.$invoice->period_end->format('d M Y').')';
            $lines[] = '';
            $lines[] = 'SERVICE SUMMARY';
            $lines[] = 'Service | Successful transactions | Craft settlement (TZS)';
            foreach (['GEPG', 'LUKU'] as $service) {
                $details = $statement['services'][$service] ?? [];
                $lines[] = $service.' | '.number_format((int) ($details['transactionCount'] ?? 0)).' | '.number_format((float) ($details['craftSettlement'] ?? 0), 2);
            }
            $lines[] = '';
            $lines[] = 'Subtotal (TZS): '.number_format((float) ($statement['subtotal'] ?? 0), 2);
            if ((float) ($statement['taxRate'] ?? 0) > 0) $lines[] = 'VAT ('.number_format((float) $statement['taxRate'], 2).'%) (TZS): '.number_format((float) ($statement['taxAmount'] ?? 0), 2);
            $lines[] = 'TOTAL (TZS): '.number_format((float) ($statement['netPayable'] ?? 0), 2);
        } else {
            $billedTo = $statement['billedTo'] ?? [];
            $lines[] = 'Billed to: '.($billedTo['name'] ?? 'Client '.$invoice->client_id);
            $lines[] = 'Client account: '.$invoice->client_id;
            if (!empty($billedTo['address'])) $lines[] = 'Address: '.$billedTo['address'];
            if (!empty($billedTo['email'])) $lines[] = 'Email: '.$billedTo['email'];
            if (!empty($billedTo['phone'])) $lines[] = 'Phone: '.$billedTo['phone'];
            $lines[] = 'Billing period: '.$invoice->period;
            if ($statement['invoiceProvisional'] ?? false) {
                $asOf = !empty($statement['invoiceAsOf']) ? \Carbon\CarbonImmutable::parse($statement['invoiceAsOf'])->format('d M Y') : $invoice->updated_at->format('d M Y');
                $lines[] = 'RUNNING INVOICE - figures through '.$asOf.'; regenerate to include later transactions.';
            }
            $lines[] = '';
            $lines[] = 'SERVICE SUMMARY';
            $lines[] = 'Service | Successful transactions | Commission (TZS)';
            foreach (['GEPG', 'LUKU'] as $service) {
                $lines[] = $service.' | '.number_format((int) ($statement['invoiceTransactionCounts'][$service] ?? 0)).' | '.number_format((float) ($statement['invoiceCommissionByService'][$service] ?? 0), 2);
            }
            $lines[] = '';
            $lines[] = 'Subtotal (TZS): '.number_format((float) ($statement['clientCommission'] ?? 0), 2);
            if ((float) ($statement['adjustments'] ?? 0) !== 0.0) $lines[] = 'Adjustments (TZS): '.number_format((float) $statement['adjustments'], 2);
            if ((float) ($statement['taxAmount'] ?? 0) !== 0.0) $lines[] = 'Tax (TZS): '.number_format((float) $statement['taxAmount'], 2);
            $lines[] = 'TOTAL DUE (TZS): '.number_format((float) ($statement['netPayable'] ?? 0), 2);
        }

        if ($branding?->footer_note) $lines[] = '\n'.$branding->footer_note;

        return $this->makePdf($lines);
    }

    private function makePdf(array $lines): string
    {
        $wrapped = [];
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '') {
                $wrapped[] = '';
                continue;
            }
            $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $line) : false;
            $line = $ascii !== false ? $ascii : preg_replace('/[^\x20-\x7E]/', '?', $line);
            foreach (explode("\n", wordwrap($line, 96, "\n", true)) as $part) $wrapped[] = $part;
        }

        $pages = array_chunk($wrapped, 50);
        if ($pages === []) $pages = [['INVOICE']];
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageRefs = [];
        foreach ($pages as $index => $pageLines) $pageRefs[] = (4 + ($index * 2)).' 0 R';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageRefs).'] /Count '.count($pages).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        foreach ($pages as $index => $pageLines) {
            $pageObject = 4 + ($index * 2);
            $contentObject = $pageObject + 1;
            $commands = [
                'BT',
                '/F1 9 Tf',
                '45 800 Td',
                '13 TL',
            ];
            foreach ($pageLines as $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $commands[] = '('.$escaped.') Tj';
                $commands[] = 'T*';
            }
            $commands[] = 'ET';
            $stream = implode("\n", $commands);
            $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentObject.' 0 R >>';
            $objects[$contentObject] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $maxObject = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxObject + 1)."\n0000000000 65535 f \n";
        for ($number = 1; $number <= $maxObject; $number++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$number] ?? 0)."\n";
        }
        $pdf .= "trailer\n<< /Size ".($maxObject + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }
}
