<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaActividadVulnerable;
use App\Models\AtestiaNotaria;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AtestiaAdminNotariaController extends Controller
{
    public function index()
    {
        $notarias = AtestiaNotaria::withoutGlobalScopes()
            ->with(['tenant', 'actividadVulnerable'])
            ->latest()
            ->paginate(15);

        $actividades = AtestiaActividadVulnerable::where('activo', true)
            ->orderBy('id')
            ->get();

        return view('atestia.admin.notarias.index', compact('notarias', 'actividades'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre_comercial'           => 'required|string|max:255',
            'rfc'                        => 'required|string|max:13',
            'titular'                    => 'required|string|max:255',
            'actividad_vulnerable_clave' => 'nullable|string|exists:atestia_actividades_vulnerables,clave',
            'tipo_fedatario'             => 'nullable|string|max:32',
            'perfil_servicio'            => 'required|in:lite,pro',
            'numero_fedatario'           => 'nullable|string|max:32',
            'entidad_federativa'         => 'nullable|string|max:64',
            'admin_name'                 => 'required|string|max:255',
            'admin_email'                => 'required|email|unique:users,email',
            'admin_password'             => 'required|string|min:8',
        ]);

        $clave = $data['actividad_vulnerable_clave']
            ?? (($data['tipo_fedatario'] ?? '') === 'CORREDOR' ? '17-XII-B' : '17-XII-A');
        $apartado = $clave === '17-XII-B' ? 'B' : ($clave === '17-XII-A' || $clave === '17-XII-D' ? 'A' : 'G');
        $tipoFedatario = match ($clave) {
            '17-XII-A' => 'NOTARIO',
            '17-XII-B' => 'CORREDOR',
            '17-XII-D' => 'MASC',
            default    => 'SUJETO_OBLIGADO',
        };

        DB::transaction(function () use ($data, $clave, $apartado, $tipoFedatario) {
            $tenant = Tenant::create([
                'name'   => $data['nombre_comercial'],
                'activo' => true,
            ]);

            AtestiaNotaria::create([
                'tenant_id'                  => $tenant->id,
                'rfc'                        => strtoupper(trim($data['rfc'])),
                'titular'                    => $data['titular'],
                'tipo_fedatario'             => $tipoFedatario,
                'actividad_vulnerable_clave' => $clave,
                'tipo_sujeto_obligado'       => $tipoFedatario,
                'perfil_apartado'            => $apartado,
                'perfil_servicio'            => $data['perfil_servicio'],
                'numero_fedatario'           => $data['numero_fedatario'] ?? null,
                'entidad_federativa'         => $data['entidad_federativa'] ?? null,
                'activo'                     => true,
            ]);

            $admin = User::create([
                'name'      => $data['admin_name'],
                'email'     => $data['admin_email'],
                'password'  => Hash::make($data['admin_password']),
                'tenant_id' => $tenant->id,
                'avatar'    => 'avatar-1.jpg',
                'activo'    => true,
            ]);

            $admin->assignRole('administrador');
        });

        return redirect()->route('atestia.admin.notarias.index')
            ->with('success', "Sujeto Obligado '{$data['nombre_comercial']}' ({$clave}) y su Administrador creados correctamente.");
    }

    public function toggle(int $id)
    {
        $notaria = AtestiaNotaria::withoutGlobalScopes()->findOrFail($id);
        $nuevoEstado = ! $notaria->activo;

        $notaria->update(['activo' => $nuevoEstado]);
        if ($notaria->tenant) {
            $notaria->tenant->update(['activo' => $nuevoEstado]);
        }

        return redirect()->route('atestia.admin.notarias.index')
            ->with('success', 'Estado de la notaría actualizado.');
    }
}
