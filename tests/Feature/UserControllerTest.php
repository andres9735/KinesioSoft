<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Paciente;
use App\Models\User;
use App\Services\RolesPermisos\ConciliarIdentidadRolesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Role::findOrCreate(RoleEnum::SUPERADMIN->value, 'web');
        Role::findOrCreate(RoleEnum::ADMINISTRADOR->value, 'web');
        Role::findOrCreate(RoleEnum::KINESIOLOGO->value, 'web');
        Role::findOrCreate(RoleEnum::PACIENTE->value, 'web');
    }

    private function cambiarRolRevisado(User $actor, User $usuario, RoleEnum $destino)
    {
        app(ConciliarIdentidadRolesService::class)->ejecutar([], true);
        $antes = $usuario->fresh()->roles->pluck('id')->all();
        $rol = \App\Models\Role::findByName($destino->value, 'web');
        $revision = $this->actingAs($actor)->post(route('usuarios.roles.revisar', $usuario), ['rol_id' => $rol->id])->assertOk();
        $this->assertSame($antes, $usuario->fresh()->roles->pluck('id')->all());
        $this->withCookie(config('session.cookie'), session()->getId());

        return $this->put(route('usuarios.roles.confirmar', $usuario), ['contexto' => $revision->viewData('contexto')]);
    }

    private function superadmin(): User
    {
        $user = User::factory()->create([
            'name' => 'Super',
            'apellido' => 'Admin',
            'email' => 'superadmin_'.uniqid().'@example.com',
            'activo' => true,
        ]);

        $user->assignRole(RoleEnum::SUPERADMIN->value);

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'name' => 'Admin',
            'apellido' => 'Sistema',
            'email' => 'admin_'.uniqid().'@example.com',
            'activo' => true,
        ]);

        $user->assignRole(RoleEnum::ADMINISTRADOR->value);

        return $user;
    }

    private function paciente(): User
    {
        $user = User::factory()->create([
            'name' => 'Paciente',
            'apellido' => 'Prueba',
            'email' => 'paciente_'.uniqid().'@example.com',
            'activo' => true,
        ]);

        $user->assignRole(RoleEnum::PACIENTE->value);

        return $user;
    }

    private function kinesiologo(): User
    {
        $user = User::factory()->create([
            'name' => 'Kinesio',
            'apellido' => 'Prueba',
            'email' => 'kinesio_'.uniqid().'@example.com',
            'activo' => true,
        ]);

        $user->assignRole(RoleEnum::KINESIOLOGO->value);

        return $user;
    }

    public function test_admin_can_view_users_index(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('usuarios.index'));

        $response->assertOk();
        $response->assertSee('Usuarios');
    }

    public function test_users_index_shows_filtered_empty_state_with_clear_action(): void
    {
        $admin = $this->admin();

        $response = $this
            ->actingAs($admin)
            ->get(
                route(
                    'usuarios.index',
                    [
                        'buscar' => 'usuario-inexistente-155c',
                    ]
                )
            );

        $response
            ->assertOk()
            ->assertSee('No se encontraron usuarios')
            ->assertSee(
                'No hay usuarios que coincidan con los filtros aplicados.'
            )
            ->assertSee('Limpiar filtros');
    }

    public function test_superadmin_can_view_users_index(): void
    {
        $superadmin = $this->superadmin();

        $response = $this->actingAs($superadmin)->get(route('usuarios.index'));

        $response->assertOk();
    }

    public function test_non_admin_user_cannot_access_users_index(): void
    {
        $paciente = $this->paciente();

        $response = $this->actingAs($paciente)->get(route('usuarios.index'));

        $response->assertRedirect(route('perfil.completar'));
    }

    public function test_admin_can_view_create_form(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('usuarios.create'));

        $response->assertOk();
        $response->assertSee('Nuevo usuario');
        $response->assertSee('Paciente');
        $response->assertSee('Kinesi');
        $response->assertDontSee('Administrador');
    }

    public function test_superadmin_can_view_create_form_with_admin_role_available(): void
    {
        $superadmin = $this->superadmin();

        $response = $this->actingAs($superadmin)->get(route('usuarios.create'));

        $response->assertOk();
        $response->assertSee('Administrador');
    }

    public function test_admin_can_store_valid_paciente_user_and_create_paciente_profile(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Andrés',
            'apellido' => 'Schupiak',
            'email' => 'andres@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'rol' => RoleEnum::PACIENTE->value,
        ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $user = User::where('email', 'andres@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(RoleEnum::PACIENTE->value));
        $this->assertTrue((bool) $user->activo);

        $paciente = Paciente::where('user_id', $user->id)->first();

        $this->assertNotNull($paciente);
        $this->assertNull($paciente->direccion);
        $this->assertNull($paciente->contacto_emergencia_nombre);
        $this->assertNull($paciente->contacto_emergencia_telefono);
        $this->assertTrue($paciente->activo);

        $this->assertDatabaseCount('historias_clinicas', 0);
    }

    public function test_admin_can_store_valid_kinesiologo_user_without_creating_paciente_profile(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Fabiana',
            'apellido' => 'Alenka',
            'email' => 'fabiana@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'rol' => RoleEnum::KINESIOLOGO->value,
        ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $user = User::where('email', 'fabiana@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(RoleEnum::KINESIOLOGO->value));
        $this->assertNull($user->paciente);
    }

    public function test_superadmin_can_store_valid_admin_user(): void
    {
        $superadmin = $this->superadmin();

        $response = $this->actingAs($superadmin)->post(route('usuarios.store'), [
            'name' => 'Administrador',
            'apellido' => 'Secundario',
            'email' => 'admin2@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'rol' => RoleEnum::ADMINISTRADOR->value,
        ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $user = User::where('email', 'admin2@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(RoleEnum::ADMINISTRADOR->value));
    }

    public function test_store_hashes_password_before_persisting(): void
    {
        $admin = $this->admin();

        $response = $this
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Usuario',
                'apellido' => 'Seguro',
                'email' => 'usuario.seguro@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::KINESIOLOGO->value,
            ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHasNoErrors();

        $user = User::where(
            'email',
            'usuario.seguro@example.com'
        )->firstOrFail();

        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(
            Hash::check('password123', $user->password)
        );
    }

    public function test_admin_cannot_store_superadmin_user(): void
    {
        $admin = $this->admin();

        $response = $this
            ->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Superadmin',
                'apellido' => 'No permitido',
                'email' => 'superadmin.no.permitido@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::SUPERADMIN->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('rol');

        $this->assertDatabaseMissing('users', [
            'email' => 'superadmin.no.permitido@example.com',
        ]);
    }

    public function test_superadmin_cannot_store_superadmin_user(): void
    {
        $superadmin = $this->superadmin();

        $response = $this
            ->from(route('usuarios.create'))
            ->actingAs($superadmin)
            ->post(route('usuarios.store'), [
                'name' => 'Otro',
                'apellido' => 'Superadmin',
                'email' => 'otro.superadmin@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::SUPERADMIN->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('rol');

        $this->assertDatabaseMissing('users', [
            'email' => 'otro.superadmin@example.com',
        ]);
    }

    public function test_admin_cannot_store_admin_user(): void
    {
        $admin = $this->admin();

        $response = $this->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Administrador',
                'apellido' => 'Secundario',
                'email' => 'admin2@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::ADMINISTRADOR->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('rol');
    }

    public function test_store_requires_name(): void
    {
        $admin = $this->admin();

        $response = $this->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => '',
                'apellido' => 'Schupiak',
                'email' => 'andres@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('name');
    }

    public function test_store_requires_apellido(): void
    {
        $admin = $this->admin();

        $response = $this->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Andrés',
                'apellido' => '',
                'email' => 'andres@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('apellido');
    }

    public function test_store_requires_unique_email(): void
    {
        $admin = $this->admin();

        User::factory()->create([
            'email' => 'andres@example.com',
        ]);

        $response = $this->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Andrés',
                'apellido' => 'Schupiak',
                'email' => 'andres@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('email');
    }

    public function test_store_requires_password_confirmation(): void
    {
        $admin = $this->admin();

        $response = $this->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Andrés',
                'apellido' => 'Schupiak',
                'email' => 'andres@example.com',
                'password' => 'password123',
                'password_confirmation' => 'otra-password',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('password');
    }

    public function test_store_requires_rol(): void
    {
        $admin = $this->admin();

        $response = $this
            ->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Andrés',
                'apellido' => 'Schupiak',
                'email' => 'andres@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'rol' => '',
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('rol');

        $this->assertDatabaseMissing('users', [
            'email' => 'andres@example.com',
        ]);
    }

    public function test_store_rejects_password_shorter_than_eight_characters(): void
    {
        $admin = $this->admin();

        $response = $this
            ->from(route('usuarios.create'))
            ->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Andrés',
                'apellido' => 'Schupiak',
                'email' => 'andres@example.com',
                'password' => '1234567',
                'password_confirmation' => '1234567',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.create'));
        $response->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', [
            'email' => 'andres@example.com',
        ]);
    }

    public function test_admin_can_view_edit_form_for_paciente(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this->actingAs($admin)->get(route('usuarios.edit', $user));

        $response->assertOk();
        $response->assertSee($user->name);
    }

    public function test_admin_cannot_view_edit_form_for_admin(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();

        $response = $this->actingAs($admin)->get(route('usuarios.edit', $otherAdmin));

        $response->assertForbidden();
    }

    public function test_admin_cannot_view_edit_form_for_superadmin(): void
    {
        $admin = $this->admin();
        $superadmin = $this->superadmin();

        $response = $this->actingAs($admin)->get(route('usuarios.edit', $superadmin));

        $response->assertForbidden();
    }

    public function test_superadmin_can_view_edit_form_for_admin(): void
    {
        $superadmin = $this->superadmin();
        $admin = $this->admin();

        $response = $this->actingAs($superadmin)->get(route('usuarios.edit', $admin));

        $response->assertOk();
    }

    public function test_admin_can_update_basic_data_of_paciente(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this->actingAs($admin)->put(route('usuarios.update', $user), [
            'name' => 'Nombre actualizado',
            'apellido' => 'Apellido actualizado',
            'email' => 'actualizado@example.com',
            'rol' => RoleEnum::PACIENTE->value,
        ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nombre actualizado',
            'apellido' => 'Apellido actualizado',
            'email' => 'actualizado@example.com',
        ]);
    }

    public function test_update_allows_same_email_for_same_user(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => $user->name,
                'apellido' => $user->apellido,
                'email' => $user->email,
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHasNoErrors();
    }

    public function test_update_requires_name(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->from(route('usuarios.edit', $user))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => '',
                'apellido' => $user->apellido,
                'email' => $user->email,
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.edit', $user));
        $response->assertSessionHasErrors('name');
    }

    public function test_update_requires_apellido(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->from(route('usuarios.edit', $user))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => $user->name,
                'apellido' => '',
                'email' => $user->email,
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.edit', $user));
        $response->assertSessionHasErrors('apellido');
    }

    public function test_update_requires_email(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->from(route('usuarios.edit', $user))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => $user->name,
                'apellido' => $user->apellido,
                'email' => '',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.edit', $user));
        $response->assertSessionHasErrors('email');
    }

    public function test_update_rejects_invalid_email(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->from(route('usuarios.edit', $user))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => $user->name,
                'apellido' => $user->apellido,
                'email' => 'correo-no-valido',
                'rol' => RoleEnum::PACIENTE->value,
            ]);

        $response->assertRedirect(route('usuarios.edit', $user));
        $response->assertSessionHasErrors('email');
    }

    public function test_update_requires_rol(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->from(route('usuarios.edit', $user))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => $user->name,
                'apellido' => $user->apellido,
                'email' => $user->email,
                'rol' => '',
            ]);

        $response->assertRedirect(route('usuarios.edit', $user));
        $response->assertSessionHasErrors('rol');
    }

    public function test_admin_cannot_assign_admin_role_to_regular_user(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this
            ->from(route('usuarios.edit', $user))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user), [
                'name' => $user->name,
                'apellido' => $user->apellido,
                'email' => $user->email,
                'rol' => RoleEnum::ADMINISTRADOR->value,
            ]);

        $response->assertRedirect(route('usuarios.edit', $user));
        $response->assertSessionHasErrors('rol');

        $this->assertTrue(
            $user->fresh()->hasRole(RoleEnum::PACIENTE->value)
        );
    }

    public function test_superadmin_can_keep_superadmin_role_when_updating_own_data(): void
    {
        $superadmin = $this->superadmin();

        $response = $this
            ->actingAs($superadmin)
            ->put(route('usuarios.update', $superadmin), [
                'name' => 'Super actualizado',
                'apellido' => $superadmin->apellido,
                'email' => $superadmin->email,
                'rol' => RoleEnum::SUPERADMIN->value,
            ]);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $superadmin->id,
            'name' => 'Super actualizado',
        ]);

        $this->assertTrue(
            $superadmin->fresh()->hasRole(RoleEnum::SUPERADMIN->value)
        );
    }

    public function test_admin_can_change_role_from_kinesiologo_to_paciente_and_create_paciente_profile_if_missing(): void
    {
        $admin = $this->admin();
        $user = $this->kinesiologo();

        $this->assertNull($user->paciente);

        $response = $this->cambiarRolRevisado($admin, $user, RoleEnum::PACIENTE);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $user->refresh();

        $this->assertTrue($user->hasRole(RoleEnum::PACIENTE->value));
        $this->assertNotNull($user->paciente);
        $this->assertNull($user->paciente->direccion);
        $this->assertNull($user->paciente->contacto_emergencia_nombre);
        $this->assertNull($user->paciente->contacto_emergencia_telefono);
        $this->assertTrue($user->paciente->activo);

        $this->assertDatabaseCount('historias_clinicas', 0);
    }

    public function test_superadmin_can_change_role_of_admin_to_paciente(): void
    {
        $superadmin = $this->superadmin();
        $admin = $this->admin();

        $response = $this->cambiarRolRevisado($superadmin, $admin, RoleEnum::PACIENTE);

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $admin->refresh();

        $this->assertTrue($admin->hasRole(RoleEnum::PACIENTE->value));
    }

    public function test_admin_cannot_update_admin_user(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();

        $response = $this->actingAs($admin)->put(route('usuarios.update', $otherAdmin), [
            'name' => 'Nuevo nombre',
            'apellido' => 'Nuevo apellido',
            'email' => 'nuevo@example.com',
            'rol' => RoleEnum::PACIENTE->value,
        ]);

        $response->assertForbidden();
    }

    public function test_superadmin_cannot_change_role_of_superadmin(): void
    {
        $superadmin = $this->superadmin();

        $response = $this->actingAs($superadmin)->put(route('usuarios.update', $superadmin), [
            'name' => $superadmin->name,
            'apellido' => $superadmin->apellido,
            'email' => $superadmin->email,
            'rol' => RoleEnum::PACIENTE->value,
        ]);

        $response->assertForbidden();
    }

    public function test_update_requires_unique_email_except_current_user(): void
    {
        $admin = $this->admin();
        $user1 = $this->paciente();
        $user2 = $this->kinesiologo();

        $response = $this->from(route('usuarios.edit', $user2))
            ->actingAs($admin)
            ->put(route('usuarios.update', $user2), [
                'name' => $user2->name,
                'apellido' => $user2->apellido,
                'email' => $user1->email,
                'rol' => RoleEnum::KINESIOLOGO->value,
            ]);

        $response->assertRedirect(route('usuarios.edit', $user2));
        $response->assertSessionHasErrors('email');
    }

    public function test_toggle_activo_inactivates_regular_user(): void
    {
        $admin = $this->admin();
        $user = $this->paciente();

        $response = $this->actingAs($admin)
            ->patch(route('usuarios.toggle-activo', $user));

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'activo' => 0,
        ]);
    }

    public function test_toggle_activo_activates_regular_user(): void
    {
        $admin = $this->admin();

        $user = User::factory()->create([
            'activo' => false,
        ]);
        $user->assignRole(RoleEnum::PACIENTE->value);

        $response = $this->actingAs($admin)
            ->patch(route('usuarios.toggle-activo', $user));

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'activo' => 1,
        ]);
    }

    public function test_admin_cannot_toggle_admin_user(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();

        $response = $this->actingAs($admin)
            ->patch(route('usuarios.toggle-activo', $otherAdmin));

        $response->assertForbidden();
    }

    public function test_admin_cannot_toggle_superadmin_user(): void
    {
        $admin = $this->admin();
        $superadmin = $this->superadmin();

        $response = $this->actingAs($admin)
            ->patch(route('usuarios.toggle-activo', $superadmin));

        $response->assertForbidden();
    }

    public function test_cannot_deactivate_only_active_superadmin(): void
    {
        $superadmin = $this->superadmin();

        $response = $this->actingAs($superadmin)
            ->patch(route('usuarios.toggle-activo', $superadmin));

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('warning', 'No se puede desactivar al único superadmin activo.');

        $this->assertDatabaseHas('users', [
            'id' => $superadmin->id,
            'activo' => 1,
        ]);
    }

    public function test_superadmin_can_deactivate_one_superadmin_if_there_is_another_active_superadmin(): void
    {
        $actingSuperadmin = $this->superadmin();
        $otherSuperadmin = $this->superadmin();

        $response = $this->actingAs($actingSuperadmin)
            ->patch(route('usuarios.toggle-activo', $otherSuperadmin));

        $response->assertRedirect(route('usuarios.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $otherSuperadmin->id,
            'activo' => 0,
        ]);
    }
}
