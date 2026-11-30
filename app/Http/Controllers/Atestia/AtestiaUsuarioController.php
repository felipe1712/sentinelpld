<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AtestiaUsuarioController extends Controller
{
    public static function permisosCatalogo(): array
    {
        return [
            'atestia.expedientes.ver' => [
                'grupo' => 'Operación',
                'label' => 'Ver Expediente Único',
                'desc'  => 'Consultar clientes, beneficiarios controladores y grado de riesgo EBR.',
            ],
            'atestia.expedientes.editar' => [
                'grupo' => 'Operación',
                'label' => 'Crear y Editar Expedientes',
                'desc'  => 'Dar de alta clientes, versionar expedientes y registrar bajas.',
            ],
            'atestia.actos.registrar' => [
                'grupo' => 'Operación',
                'label' => 'Registrar Actos e Instrumentos',
                'desc'  => 'Capturar actos, formatos UIF y descargar XML fep.xsd.',
            ],
            'atestia.pagos.registrar' => [
                'grupo' => 'Operación',
                'label' => 'Registrar Pagos (Art. 32/33)',
                'desc'  => 'Capturar formas de pago y ejecutar monitoreo de efectivo.',
            ],
            'atestia.alertas.revisar' => [
                'grupo' => 'Monitoreo',
                'label' => 'Revisar y Cerrar Alertas',
                'desc'  => 'Atender alertas A01–A18 y registrar análisis escrito.',
            ],
            'atestia.avisos.ver' => [
                'grupo' => 'Monitoreo',
                'label' => 'Ver Calendario de Avisos',
                'desc'  => 'Consultar avisos mensuales / 24h (Art. 63 fr. II).',
            ],
            'atestia.avisos.presentar' => [
                'grupo' => 'Monitoreo',
                'label' => 'Registrar Acuses de Avisos',
                'desc'  => 'Capturar folio y acuse cifrado SAT/UIF.',
            ],
            'atestia.acuses.ver' => [
                'grupo' => 'Monitoreo',
                'label' => 'Ver Acuses Presentados',
                'desc'  => 'Consultar acuses cifrados de avisos presentados.',
            ],
            'atestia.auditoria.exportar' => [
                'grupo' => 'Gobierno',
                'label' => 'Auditoría y EBR Institucional',
                'desc'  => 'Consultar insumos solo lectura y exportar paquete JSON.',
            ],
            'atestia.parametros.editar' => [
                'grupo' => 'Gobierno',
                'label' => 'Cumplimiento Interno y Parámetros',
                'desc'  => 'Registrar evidencias F-07/F-08/F-10 y editar parámetros.',
            ],
            'atestia.usuarios.gestionar' => [
                'grupo' => 'Configuración',
                'label' => 'Gestionar Usuarios',
                'desc'  => 'Crear usuarios, asignar permisos, MFA y contraseñas.',
            ],
        ];
    }

    public static function roleDefaultPermissions(): array
    {
        $allNotaria = array_keys(self::permisosCatalogo());

        return [
            'administrador' => $allNotaria,
            'operador'      => [
                'atestia.expedientes.ver',
                'atestia.expedientes.editar',
                'atestia.actos.registrar',
                'atestia.pagos.registrar',
            ],
            'auditor_ro'    => [
                'atestia.expedientes.ver',
                'atestia.auditoria.exportar',
            ],
            'super_admin'   => $allNotaria,
        ];
    }

    public function index()
    {
        $authUser = auth()->user();
        $isSuper = $authUser->hasRole('super_admin');

        $query = User::with(['roles', 'permissions', 'tenant'])->latest();
        if (! $isSuper) {
            $query->where('tenant_id', $authUser->tenant_id);
        }

        $usuarios = $query->paginate(20);
        $tenants = $isSuper ? Tenant::orderBy('name')->get() : collect();
        $permisosCatalogo = self::permisosCatalogo();
        $roleDefaults = self::roleDefaultPermissions();

        return view('atestia.usuarios.index', compact(
            'usuarios', 'tenants', 'isSuper', 'permisosCatalogo', 'roleDefaults'
        ));
    }

    public function store(Request $request)
    {
        $authUser = auth()->user();
        $isSuper = $authUser->hasRole('super_admin');

        $allowedRoles = $isSuper
            ? 'super_admin,administrador,operador,auditor_ro'
            : 'administrador,operador,auditor_ro';

        $allowedPerms = array_keys(self::permisosCatalogo());

        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'password'      => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
            'role'          => "required|in:{$allowedRoles}",
            'tenant_id'     => $isSuper ? 'nullable|exists:tenants,id' : 'nullable',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|in:' . implode(',', $allowedPerms),
        ], [
            'password.min' => 'La contraseña debe tener al menos 12 caracteres, incluyendo mayúsculas, minúsculas, números y símbolos.',
        ]);

        if ($isSuper && $data['role'] !== 'super_admin' && empty($data['tenant_id'])) {
            return back()->withErrors(['tenant_id' => 'Selecciona la notaría/cliente para este usuario.'])->withInput();
        }

        $tenantId = $isSuper
            ? ($data['role'] === 'super_admin' ? null : (int) $data['tenant_id'])
            : $authUser->tenant_id;

        $user = User::create([
            'name'                 => $data['name'],
            'email'                => $data['email'],
            'password'             => Hash::make($data['password']),
            'tenant_id'            => $tenantId,
            'avatar'               => 'avatar-1.jpg',
            'activo'               => true,
            'must_change_password' => true,
            'mfa_enabled'          => $request->boolean('mfa_enabled', false),
        ]);

        $this->applyRoleAndPermissions($user, $data['role'], $request->has('permissions') ? ($data['permissions'] ?? []) : null);

        return redirect()->route('atestia.usuarios.index')
            ->with('success', "Usuario {$user->email} creado correctamente. Se exigirá cambio de contraseña en su primer inicio.");
    }

    public function updatePermissions(Request $request, int $id)
    {
        $authUser = auth()->user();
        $target = $this->authorizeTarget($authUser, $id);

        if ($target->hasRole('super_admin')) {
            return back()->with('error', 'No se pueden modificar los permisos de un Superadministrador.');
        }

        $allowedPerms = array_keys(self::permisosCatalogo());
        $data = $request->validate([
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|in:' . implode(',', $allowedPerms),
        ]);

        $selected = array_values(array_unique((array) ($data['permissions'] ?? [])));

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        foreach ($selected as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'personalizado', 'guard_name' => 'web']);
        $target->syncRoles([$role]);
        $target->syncPermissions($selected);

        return redirect()->route('atestia.usuarios.index')
            ->with('success', "Permisos actualizados para {$target->email} (" . count($selected) . " activos).");
    }

    protected function applyRoleAndPermissions(User $user, string $baseRole, ?array $selectedPerms): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if ($selectedPerms === null || $baseRole === 'super_admin') {
            $user->assignRole($baseRole);
            return;
        }

        $selected = array_values(array_unique($selectedPerms));
        sort($selected);

        $defaults = self::roleDefaultPermissions()[$baseRole] ?? [];
        sort($defaults);

        if ($selected === $defaults) {
            $user->assignRole($baseRole);
            return;
        }

        foreach ($selected as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        $customRole = Role::firstOrCreate(['name' => 'personalizado', 'guard_name' => 'web']);
        $user->syncRoles([$customRole]);
        $user->syncPermissions($selected);
    }

    public function toggle(int $id)
    {
        $authUser = auth()->user();
        $target = $this->authorizeTarget($authUser, $id);

        if ($target->id === $authUser->id) {
            return back()->with('error', 'No puedes desactivar tu propio usuario.');
        }

        $target->update(['activo' => ! $target->activo]);

        return redirect()->route('atestia.usuarios.index')
            ->with('success', 'Estado del usuario actualizado.');
    }

    public function toggleMfa(int $id)
    {
        $authUser = auth()->user();
        $target = $this->authorizeTarget($authUser, $id);

        $nuevoEstado = ! $target->mfa_enabled;
        $target->update([
            'mfa_enabled'    => $nuevoEstado,
            'mfa_code'       => $nuevoEstado ? $target->mfa_code : null,
            'mfa_expires_at' => $nuevoEstado ? $target->mfa_expires_at : null,
        ]);

        $estadoTxt = $nuevoEstado ? 'activado' : 'desactivado';

        return redirect()->route('atestia.usuarios.index')
            ->with('success', "Doble factor (MFA por correo) {$estadoTxt} para {$target->email}.");
    }

    public function updatePassword(Request $request, int $id)
    {
        $authUser = auth()->user();
        $target = $this->authorizeTarget($authUser, $id);

        $data = $request->validate([
            'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $target->update([
            'password'             => Hash::make($data['password']),
            'must_change_password' => true,
        ]);

        return redirect()->route('atestia.usuarios.index')
            ->with('success', "Contraseña actualizada para {$target->email}.");
    }

    public function destroy(int $id)
    {
        $authUser = auth()->user();
        $target = $this->authorizeTarget($authUser, $id);

        if ($target->id === $authUser->id) {
            return back()->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $email = $target->email;
        $target->delete();

        return redirect()->route('atestia.usuarios.index')
            ->with('success', "Usuario {$email} eliminado.");
    }

    protected function authorizeTarget(User $authUser, int $id): User
    {
        $target = User::findOrFail($id);

        if (! $authUser->hasRole('super_admin')) {
            if ($target->tenant_id !== $authUser->tenant_id || $target->hasRole('super_admin')) {
                abort(403);
            }
        }

        return $target;
    }
}
