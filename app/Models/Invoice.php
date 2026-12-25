<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Invoice extends Model {
    protected $fillable=['number','customer','total_paise','item_count'];
    protected function casts(): array { return ['total_paise'=>'integer','item_count'=>'integer']; }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class); }
}
