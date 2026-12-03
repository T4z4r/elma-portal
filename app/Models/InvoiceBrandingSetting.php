<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceBrandingSetting extends Model
{
    protected $fillable = ['company_name', 'tagline', 'email', 'phone', 'address', 'logo_path', 'primary_color', 'accent_color', 'footer_note'];
}
