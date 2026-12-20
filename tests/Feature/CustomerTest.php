<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_be_created(): void
    {
        $response = $this->postJson('/api/customers', [
            'name' => 'Rana Khoury',
            'email' => 'rana@cedarandco.com',
            'phone' => '+961 1 336 220',
            'company' => 'Cedar & Co',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Rana Khoury')
            ->assertJsonPath('data.email', 'rana@cedarandco.com')
            ->assertJsonPath('data.company', 'Cedar & Co');

        $this->assertDatabaseHas('customers', ['email' => 'rana@cedarandco.com']);
    }

    public function test_customer_email_must_be_unique(): void
    {
        Customer::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/customers', [
            'name' => 'Someone Else',
            'email' => 'taken@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_customer_list_includes_order_counts_and_pagination(): void
    {
        $customer = Customer::factory()->create();
        Customer::factory()->count(2)->create();

        $response = $this->getJson('/api/customers');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonPath('data.2.id', $customer->id)
            ->assertJsonPath('data.2.orders_count', 0);
    }
}
