<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BillingController
{
    public function overview()
    {
        $today = Invoice::whereDate('created_at', now()->toDateString());
        return [
            'products' => Product::orderBy('name')->get(),
            'today_sales' => (int) (clone $today)->sum('total_paise'),
            'today_invoices' => (clone $today)->count(),
            'today_units' => (int) (clone $today)->sum('item_count'),
            'low_stock' => Product::whereColumn('stock', '<=', 'low_stock_threshold')->count(),
            'recent' => Invoice::latest('id')->limit(8)->get(),
        ];
    }
    private function productData(Request $request, ?Product $product = null): array
    {
        $rules = [
            'name' => 'required|string|max:120',
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product?->id)],
            'price_paise' => 'required|integer|min:1|max:100000000',
            'low_stock_threshold' => 'required|integer|min:0|max:1000000',
        ];
        if (!$product) $rules['stock'] = 'required|integer|min:0|max:1000000';
        return $request->validate($rules);
    }
    public function createProduct(Request $request)
    {
        return response()->json(Product::create($this->productData($request)), 201);
    }
    public function updateProduct(Request $request, Product $product)
    {
        $product->update($this->productData($request, $product));
        return $product->fresh();
    }
    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate(['delta' => 'required|integer|min:-1000000|max:1000000|not_in:0']);
        return DB::transaction(function () use ($product, $data) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $stock = $locked->stock + $data['delta'];
            if ($stock < 0 || $stock > 1000000) throw ValidationException::withMessages(['delta' => 'Stock must remain between 0 and 1,000,000.']);
            $locked->update(['stock' => $stock]);
            return $locked;
        }, 3);
    }
    public function createInvoice(Request $request)
    {
        $data = $request->validate([
            'customer' => 'nullable|string|max:120',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
        ]);
        $invoice = DB::transaction(function () use ($data) {
            $quantities = collect($data['items'])->pluck('quantity','product_id');
            $products = Product::whereIn('id', $quantities->keys())->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== $quantities->count()) throw ValidationException::withMessages(['items'=>'A product is no longer available.']);
            $lines = []; $total = 0; $units = 0;
            foreach ($products as $product) {
                $quantity = (int) $quantities[$product->id];
                if ($quantity > $product->stock) throw ValidationException::withMessages(['items' => $product->name . ': only ' . $product->stock . ' in stock.']);
                $amount = $quantity * $product->price_paise;
                $total += $amount; $units += $quantity;
                $lines[] = ['product_id'=>$product->id, 'name'=>$product->name, 'sku'=>$product->sku, 'quantity'=>$quantity, 'price_paise'=>$product->price_paise, 'line_total_paise'=>$amount];
                $product->decrement('stock', $quantity);
            }
            $invoice = Invoice::create(['number'=>'INV-'.Str::ulid(), 'customer'=>$data['customer'] ?? null, 'total_paise'=>$total, 'item_count'=>$units]);
            $invoice->items()->createMany($lines);
            return $invoice->load('items');
        }, 3);
        return response()->json($invoice, 201);
    }
    public function invoice(Invoice $invoice) { return $invoice->load('items'); }
    private function reportQuery(Request $request)
    {
        $data = $request->validate(['from'=>'nullable|date_format:Y-m-d', 'to'=>'nullable|date_format:Y-m-d']);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        if ($to < $from) throw ValidationException::withMessages(['to'=>'End date must not precede start date.']);
        return Invoice::whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to);
    }
    public function report(Request $request)
    {
        $query = $this->reportQuery($request);
        return [
            'sales' => (int) (clone $query)->sum('total_paise'),
            'count' => (clone $query)->count(),
            'units' => (int) (clone $query)->sum('item_count'),
            'daily' => (clone $query)->selectRaw('DATE(created_at) as day, SUM(total_paise) as sales, COUNT(*) as invoices')->groupByRaw('DATE(created_at)')->orderBy('day')->get(),
            'invoices' => (clone $query)->latest('id')->paginate(25),
        ];
    }
    public function export(Request $request)
    {
        $query = $this->reportQuery($request);
        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Invoice','Date','Customer','Units','Total (INR)'], ',', '"', '');
            foreach ($query->orderBy('id')->cursor() as $invoice) {
                $customer = $invoice->customer ?? 'Walk-in';
                if (preg_match('/^[\s]*[=+\-@]/u', $customer) || preg_match('/^[\t\r\n]/u', $customer)) $customer = "'".$customer;
                fputcsv($output, [$invoice->number, $invoice->created_at->format('Y-m-d H:i'), $customer, $invoice->item_count, number_format($invoice->total_paise/100, 2, '.', '')], ',', '"', '');
            }
            fclose($output);
        }, 'sales-report.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
