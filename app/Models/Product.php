<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
    protected $fillable=['name','sku','price_paise','stock','low_stock_threshold'];
    protected function casts(): array { return ['price_paise'=>'integer','stock'=>'integer','low_stock_threshold'=>'integer']; }
}
