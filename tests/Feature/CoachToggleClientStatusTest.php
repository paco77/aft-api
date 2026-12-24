<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoachToggleClientStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_coach_can_disable_and_enable_own_client_and_access_is_denied_when_disabled(): void
    {
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);
        $otherCoach = User::factory()->create(['role' => 'coach', 'is_active' => true]);

        $client = User::factory()->create([
            'role' => 'client',
            'coach_id' => $coach->id,
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $otherClient = User::factory()->create([
            'role' => 'client',
            'coach_id' => $otherCoach->id,
            'is_active' => true,
        ]);

        // Crear token móvil para verificar revocación
        $client->createToken('mobile_token');
        $this->assertEquals(1, $client->tokens()->count());

        // 1. Coach ve el botón de activar/desactivar en listado de usuarios
        $this->actingAs($coach)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('toggle-status-btn');

        // 2. Coach desactiva a su cliente
        $this->actingAs($coach)
            ->patch(route('admin.users.toggle-status', $client))
            ->assertRedirect();

        $client->refresh();
        $this->assertFalse($client->is_active);
        $this->assertEquals(0, $client->tokens()->count());

        // 3. Cliente desactivado no puede iniciar sesión en API móvil
        $this->postJson('/api/login', [
            'login' => $client->email,
            'password' => 'secret123',
        ])->assertStatus(422);

        // 4. Coach vuelve a habilitar a su cliente
        $this->actingAs($coach)
            ->patch(route('admin.users.toggle-status', $client))
            ->assertRedirect();

        $client->refresh();
        $this->assertTrue($client->is_active);

        // 5. Cliente habilitado vuelve a iniciar sesión correctamente
        $this->postJson('/api/login', [
            'login' => $client->email,
            'password' => 'secret123',
        ])->assertOk()->assertJsonStructure(['access_token']);

        // 6. Coach NO puede desactivar clientes de otro coach ni a otro coach
        $this->actingAs($coach)
            ->patch(route('admin.users.toggle-status', $otherClient))
            ->assertForbidden();

        $this->actingAs($coach)
            ->patch(route('admin.users.toggle-status', $otherCoach))
            ->assertForbidden();
    }
}
