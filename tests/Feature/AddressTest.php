<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsCustomer(): Customer
    {
        $customer = Customer::factory()->create();
        Auth::guard('customer')->login($customer);

        return $customer;
    }

    private function addressPayload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'phone' => '01712345678',
            'address' => 'House 12, Road 5, Block C',
            'city' => 'Dhaka',
            'area' => 'Banani',
        ], $overrides);
    }

    public function test_guest_cannot_access_addresses(): void
    {
        $this->getJson('/api/addresses')->assertStatus(401);
    }

    public function test_customer_can_store_an_address(): void
    {
        $customer = $this->actingAsCustomer();

        $response = $this->postJson('/api/addresses', $this->addressPayload());
        $response->assertStatus(201);
        $response->assertJsonPath('address.isDefault', true);

        $this->assertDatabaseCount('addresses', 1);
        $this->assertDatabaseHas('addresses', [
            'customer_id' => $customer->id,
            'label' => 'Home',
            'area' => 'Banani',
            'is_default' => 1,
        ]);
    }

    public function test_second_address_does_not_become_default_automatically(): void
    {
        $this->actingAsCustomer();
        $this->postJson('/api/addresses', $this->addressPayload())->assertStatus(201);

        $this->postJson('/api/addresses', $this->addressPayload([
            'label' => 'Office',
            'address' => 'Level 5, Concord Tower',
        ]))->assertStatus(201);

        $this->assertSame(1, Address::where('is_default', true)->count());
        $this->assertSame('Home', Address::where('is_default', true)->first()->label);
    }

    public function test_customer_can_set_default_address(): void
    {
        $customer = $this->actingAsCustomer();
        $first = $customer->addresses()->create($this->addressPayload());
        $second = $customer->addresses()->create($this->addressPayload(['label' => 'Office']));

        $this->postJson('/api/addresses/'.$second->id.'/default')->assertOk();

        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
    }

    public function test_customer_can_update_address(): void
    {
        $customer = $this->actingAsCustomer();
        $address = $customer->addresses()->create($this->addressPayload());

        $this->postJson('/api/addresses/'.$address->id, $this->addressPayload([
            'label' => 'Office',
            'area' => 'Mohakhali',
        ]))->assertOk();

        $this->assertSame('Office', $address->fresh()->label);
        $this->assertSame('Mohakhali', $address->fresh()->area);
    }

    public function test_customer_cannot_modify_another_customers_address(): void
    {
        $this->actingAsCustomer();
        $other = Customer::factory()->create();
        $foreign = Address::create(array_merge($this->addressPayload(), ['customer_id' => $other->id]));

        $this->deleteJson('/api/addresses/'.$foreign->id)->assertStatus(404);
        $this->postJson('/api/addresses/'.$foreign->id.'/default')->assertStatus(404);

        $this->assertDatabaseHas('addresses', ['id' => $foreign->id]);
    }

    public function test_customer_can_delete_address(): void
    {
        $customer = $this->actingAsCustomer();
        $address = $customer->addresses()->create($this->addressPayload());

        $this->deleteJson('/api/addresses/'.$address->id)->assertOk();
        $this->assertDatabaseCount('addresses', 0);
    }
}
