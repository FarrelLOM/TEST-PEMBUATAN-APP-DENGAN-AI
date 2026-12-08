<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_prefixes_formula_like_text_and_keeps_generated_codes_sequential(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin-test',
            'password' => 'Password123',
            'role' => 'admin',
        ]);

        $first = Item::createWithGeneratedCode([
            'name' => '=2+2',
            'quantity' => 1,
            'min_stock' => 0,
            'unit' => 'pcs',
            'condition' => 'baik',
            'created_by' => $user->id,
        ]);
        $second = Item::createWithGeneratedCode([
            'name' => 'Barang biasa',
            'quantity' => 1,
            'min_stock' => 0,
            'unit' => 'pcs',
            'condition' => 'baik',
            'created_by' => $user->id,
        ]);

        $this->assertSame('RT-00001', $first->code);
        $this->assertSame('RT-00002', $second->code);

        $response = $this->actingAs($user)->get(route('items.export'));

        $response->assertOk();
        $this->assertStringContainsString("'=2+2", $response->streamedContent());
    }
}
