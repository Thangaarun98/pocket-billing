<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InvoiceItem extends Model {
    protected $fillable=['product_id','name','sku','quantity','price_paise','line_total_paise'];
    protected function casts(): array { return ['quantity'=>'integer','price_paise'=>'integer','line_total_paise'=>'integer']; }
}
