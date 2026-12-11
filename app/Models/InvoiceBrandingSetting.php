<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceBrandingSetting extends Model
{
    protected $fillable = [
        'company_name', 'tagline', 'email', 'phone', 'address', 'logo_path', 'primary_color', 'accent_color', 'footer_note',
        'tax_identification_number', 'vat_registration_number', 'recipient_name', 'recipient_address',
        'bank_account_name', 'bank_name', 'bank_account_number', 'bank_swift',
    ];
}
