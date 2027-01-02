<?php

namespace App\Http\Controllers;

use App\Actions\Usuarios\ActualizarUsuarioAction;
use App\Actions\Usuarios\CambiarEstadoUsuarioAction;
use App\Actions\Usuarios\CrearUsuarioAction;
use App\Exceptions\Usuarios\NoSePuedeDesactivarUnicoSuperadminException;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\RolesPermisos\AccesoConsultaRoles;
use App\Services\RolesPermisos\ResolverPermisosEfectivos;
use App\Services\RolesPermisos\RolesAsignablesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly CrearUsuarioAction $crearUsuarioAction,
        private readonly ActualizarUsuarioAction $actualizarUsuarioAction,
        private readonly CambiarEstadoUsuarioAction $cambiarEstadoUsuarioAction
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $usuarios = app(AccesoConsultaRoles::class)->limitarUsuarios(User::query(), $request->user())
            ->with(['roles', 'paciente', 'kinesiologa'])
            ->when($request->filled('buscar'), function ($query) use ($request) {
                $buscar = $request->string('buscar')->toString();

                $query->where(function ($q) use ($buscar) {
                    $q->where('name', 'like', '%'.$buscar.'%')
                        ->orWhere('apellido', 'like', '%'.$buscar.'%')
                        ->orWhere('email', 'like', '%'.$buscar.'%')
                        ->orWhere('dni', 'like', '%'.$buscar.'%');
                });
            })
            ->when($request->filled('rol'), function ($query) use ($request) {
                $rol = $request->string('rol')->toString();

                $query->whereHas('roles', function ($q) use ($rol) {
                    $q->where('name', $rol);
                });
            })
            ->when($request->filled('activo'), function ($query) use ($request) {
                $activo = $request->string('activo')->toString();

                if ($activo === '1') {
                    $query->where('activo', true);
                }

                if ($activo === '0') {
                    $query->where('activo', false);
                }
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $rolesFiltro = Role::query()->where('guard_name', 'web')->orderBy('name')->pluck('name');

        return view('usuarios.index', compact('usuarios', 'rolesFiltro'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        /** @var User $usuarioAutenticado */
        $usuarioAutenticado = Auth::user();

        $rolesDisponibles = app(RolesAsignablesService::class)->listar($usuarioAutenticado);

        return view('usuarios.create', compact('rolesDisponibles'));
    }

    public function store(
        StoreUserRequest $request
    ): RedirectResponse {
        Gate::authorize('create', User::class);

        $data = $request->validated();

        $this->crearUsuarioAction->ejecutar(
            $data,
            Role::findByName($data['rol'], 'web')
        );

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $user): View
    {
        abort_unless(app(UserPolicy::class)->update(Auth::user(), $user), 403);
        Gate::authorize('update', $user);

        /** @var User $usuarioAutenticado */
        $usuarioAutenticado = Auth::user();

        $user->load('roles');

        $rolActual = app(ResolverPermisosEfectivos::class)->rol($user)?->name;

        return view('usuarios.edit', compact('user', 'rolActual'));
    }

    public function update(
        UpdateUserRequest $request,
        User $user
    ): RedirectResponse {
        abort_unless(app(UserPolicy::class)->update(Auth::user(), $user), 403);
        Gate::authorize('update', $user);

        $data = $request->validated();

        $rolActual = app(ResolverPermisosEfectivos::class)->rol($user)?->name;
        if (isset($data['rol']) && $data['rol'] !== $rolActual) {
            abort_unless(app(UserPolicy::class)->changeRole(Auth::user(), $user, $data['rol']), 403);
            throw ValidationException::withMessages(['rol' => 'Usá Cambiar rol para revisar y confirmar una sustitución.']);
        }

        $this->actualizarUsuarioAction->ejecutar(
            $user,
            $data
        );

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function toggleActivo(User $user): RedirectResponse
    {
        abort_unless(app(UserPolicy::class)->toggleActivo(Auth::user(), $user), 403);
        Gate::authorize('toggleActivo', $user);

        try {
            $usuarioActualizado = $this
                ->cambiarEstadoUsuarioAction
                ->ejecutar($user);
        } catch (NoSePuedeDesactivarUnicoSuperadminException $exception) {
            return redirect()
                ->route('usuarios.index')
                ->with('warning', $exception->getMessage());
        }

        $mensaje = $usuarioActualizado->activo
            ? 'Usuario activado correctamente.'
            : 'Usuario inactivado correctamente.';

        return redirect()
            ->route('usuarios.index')
            ->with('success', $mensaje);
    }
}
