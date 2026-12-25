<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_created_records_are_owned_by_the_signed_in_user(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.com']);
        $bob = User::factory()->create(['email' => 'bob@example.com']);

        $this->actingAs($bob)
            ->post('/customers', $this->customerPayload() + ['user_id' => $alice->id])
            ->assertRedirect('/customers');

        $this->actingAs($bob)
            ->post('/products', $this->productPayload() + ['user_id' => $alice->id])
            ->assertRedirect(route('products.index'));

        $this->actingAs($bob)
            ->post('/invoices', $this->invoicePayload() + ['user_id' => $alice->id])
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('customers', ['email' => 'billing@acme.test', 'user_id' => $bob->id]);
        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'user_id' => $bob->id]);
        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-0001', 'user_id' => $bob->id]);

        $this->assertDatabaseMissing('customers', ['user_id' => $alice->id]);
        $this->assertDatabaseMissing('products', ['user_id' => $alice->id]);
        $this->assertDatabaseMissing('invoices', ['user_id' => $alice->id]);
    }

    public function test_users_cannot_view_edit_update_or_delete_other_users_records(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.com']);
        $bob = User::factory()->create(['email' => 'bob@example.com']);

        $this->actingAs($alice);
        $customer = Customer::create($this->customerPayload());
        $product = Product::create($this->productPayload());
        $invoice = Invoice::create($this->invoicePayload());

        $this->actingAs($bob);

        $this->get('/customers')->assertOk()->assertDontSee('Acme Traders');
        $this->get("/customers/{$customer->id}/edit")->assertNotFound();
        $this->put("/customers/{$customer->id}", $this->customerPayload(['customer_name' => 'Hijacked']))->assertNotFound();
        $this->delete("/customers/{$customer->id}")->assertNotFound();

        $this->get('/products')->assertOk()->assertDontSee('SKU-001');
        $this->get("/products/{$product->id}/edit")->assertNotFound();
        $this->put("/products/{$product->id}", $this->productPayload(['product_name' => 'Hijacked']))->assertNotFound();
        $this->delete("/products/{$product->id}")->assertNotFound();

        $this->get('/invoices')->assertOk()->assertDontSee('INV-0001');
        $this->get("/invoices/{$invoice->id}/edit")->assertNotFound();
        $this->put("/invoices/{$invoice->id}", $this->invoicePayload(['total_amount' => 1]))->assertNotFound();
        $this->delete("/invoices/{$invoice->id}")->assertNotFound();

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'user_id' => $alice->id, 'customer_name' => 'Acme Traders']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'user_id' => $alice->id, 'sku' => 'SKU-001']);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'user_id' => $alice->id, 'invoice_number' => 'INV-0001']);
    }

    public function test_searches_and_reports_only_include_the_signed_in_users_records(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.com']);
        $bob = User::factory()->create(['email' => 'bob@example.com']);

        $this->actingAs($alice);
        Invoice::create($this->invoicePayload([
            'invoice_number' => 'INV-0001',
            'customer_name' => 'Alice Secret Corp',
            'status' => 'Paid',
        ]));

        $this->actingAs($bob);
        Invoice::create($this->invoicePayload([
            'invoice_number' => 'INV-0002',
            'customer_name' => 'Bob Corp',
        ]));

        // A customer-name search must not bypass the ownership scope.
        $this->get('/invoices?search=Corp')
            ->assertOk()
            ->assertSee('INV-0002')
            ->assertDontSee('INV-0001')
            ->assertDontSee('Alice Secret Corp');

        $this->get('/reports')
            ->assertOk()
            ->assertSee('Bob Corp')
            ->assertDontSee('Alice Secret Corp');

        $csv = $this->get('/reports/excel')->streamedContent();

        $this->assertStringContainsString('Bob Corp', $csv);
        $this->assertStringNotContainsString('Alice Secret Corp', $csv);
    }

    public function test_unique_fields_and_invoice_numbering_are_scoped_per_user(): void
    {
        $alice = User::factory()->create(['email' => 'alice@example.com']);
        $bob = User::factory()->create(['email' => 'bob@example.com']);

        $this->actingAs($alice);
        Customer::create($this->customerPayload());
        Product::create($this->productPayload());
        Invoice::create($this->invoicePayload());

        $this->actingAs($bob);

        // Bob can reuse Alice's customer email, GST number, SKU, and invoice number.
        $this->post('/customers', $this->customerPayload())->assertRedirect('/customers');
        $this->post('/products', $this->productPayload())->assertRedirect(route('products.index'));
        $this->post('/invoices', $this->invoicePayload())->assertRedirect(route('invoices.index'));

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('invoices', 2);

        // Auto-numbering starts at INV-0001 for each user independently.
        $this->get('/invoices/create')->assertOk()->assertSee('INV-0001');

        // Invoice numbers still have to be unique inside one account.
        $this->post('/invoices', $this->invoicePayload())
            ->assertSessionHasErrors('invoice_number');

        $this->assertDatabaseCount('invoices', 2);
    }

    public function test_existing_rows_are_assigned_to_the_earliest_user_when_migrating(): void
    {
        $alice = User::factory()->create(['email' => 'first@example.com']);
        User::factory()->create(['email' => 'second@example.com']);

        Artisan::call('migrate:rollback', ['--step' => 1]);

        DB::table('customers')->insert([
            'customer_name' => 'Legacy Customer',
            'email' => 'legacy@example.com',
            'phone' => '9876543210',
            'address' => '1 Old Road',
            'gst_number' => '22AAAAA0000A1Z5',
        ]);

        DB::table('products')->insert([
            'product_name' => 'Legacy Product',
            'sku' => 'OLD-001',
            'category' => 'Legacy',
            'price' => 10,
            'stock_quantity' => 1,
        ]);

        DB::table('invoices')->insert([
            'invoice_number' => 'INV-0001',
            'customer_name' => 'Legacy Customer',
            'invoice_date' => '2026-01-01',
            'total_amount' => 100,
            'status' => 'Pending',
        ]);

        Artisan::call('migrate');

        $this->assertDatabaseHas('customers', ['email' => 'legacy@example.com', 'user_id' => $alice->id]);
        $this->assertDatabaseHas('products', ['sku' => 'OLD-001', 'user_id' => $alice->id]);
        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-0001', 'user_id' => $alice->id]);
    }

    private function customerPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Acme Traders',
            'email' => 'billing@acme.test',
            'phone' => '9876543210',
            'address' => '12 Market Street',
            'gst_number' => '22AAAAA0000A1Z5',
        ], $overrides);
    }

    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'product_name' => 'Widget',
            'sku' => 'SKU-001',
            'category' => 'Hardware',
            'price' => 99.5,
            'stock_quantity' => 10,
            'description' => 'A widget',
        ], $overrides);
    }

    private function invoicePayload(array $overrides = []): array
    {
        return array_merge([
            'invoice_number' => 'INV-0001',
            'customer_name' => 'Acme Traders',
            'invoice_date' => '2026-12-01',
            'total_amount' => 500,
            'status' => 'Pending',
        ], $overrides);
    }
}
