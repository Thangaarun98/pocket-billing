<?php
namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge(['name'=>'Test product','sku'=>'P-001','price_paise'=>12550,'stock'=>10,'low_stock_threshold'=>2], $attributes));
    }
    public function test_login_and_protected_routes(): void
    {
        $this->getJson('/api/overview')->assertUnauthorized();
        $this->postJson('/api/login',['password'=>'wrong'])->assertUnauthorized();
        $this->postJson('/api/login',['password'=>'test-password'])->assertOk();
        $this->getJson('/api/overview')->assertOk();
        $this->postJson('/api/logout')->assertOk();
        $this->getJson('/api/overview')->assertUnauthorized();
    }
    public function test_invoice_uses_server_price_and_updates_stock_and_report(): void
    {
        $p = $this->product();
        $response = $this->withSession(['billing_auth'=>true])->postJson('/api/invoices', [
            'customer'=>'Sample customer', 'items'=>[['product_id'=>$p->id,'quantity'=>3,'price_paise'=>1]],
        ])->assertCreated()->assertJsonPath('total_paise',37650)->assertJsonPath('items.0.quantity',3);
        $this->assertSame(7,$p->fresh()->stock);
        $this->getJson('/api/invoices/'.$response->json('id'))->assertOk()->assertJsonPath('items.0.price_paise',12550);
        $this->getJson('/api/reports?from='.now()->toDateString().'&to='.now()->toDateString())
            ->assertOk()->assertJsonPath('sales',37650)->assertJsonPath('units',3)->assertJsonPath('count',1);
        $this->get('/api/reports/export')->assertOk();
    }
    public function test_insufficient_stock_rolls_back_entire_invoice(): void
    {
        $p = $this->product(); $q = $this->product(['sku'=>'P-002','stock'=>1]);
        $this->withSession(['billing_auth'=>true])->postJson('/api/invoices',['items'=>[
            ['product_id'=>$p->id,'quantity'=>2],['product_id'=>$q->id,'quantity'=>2],
        ]])->assertUnprocessable();
        $this->assertSame(10,$p->fresh()->stock); $this->assertSame(1,$q->fresh()->stock);
        $this->assertDatabaseCount('invoices',0);
    }
    public function test_product_creation_and_adjustment(): void
    {
        $response = $this->withSession(['billing_auth'=>true])->postJson('/api/products',[
            'name'=>'New product','sku'=>'NEW','price_paise'=>5000,'stock'=>5,'low_stock_threshold'=>1,
        ])->assertCreated();
        $id = $response->json('id');
        $this->postJson('/api/products/'.$id.'/stock',['delta'=>-6])->assertUnprocessable();
        $this->postJson('/api/products/'.$id.'/stock',['delta'=>3])->assertOk()->assertJsonPath('stock',8);
    }
}
