<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Product;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        foreach ([['Notebook','ST-001',7500,48],['Gel Pen','ST-002',2500,120],['Desk Organiser','ST-003',34900,18],['Water Bottle','ST-004',29900,7],['USB Cable','AC-001',19900,4],['Mouse Pad','AC-002',14900,0]] as [$name,$sku,$price,$stock]) {
            Product::firstOrCreate(['sku'=>$sku],['name'=>$name,'price_paise'=>$price,'stock'=>$stock,'low_stock_threshold'=>5]);
        }
    }
}
