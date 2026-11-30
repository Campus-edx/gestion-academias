<?php

// Dirección del archivo: carpeta app/Http/Controllers.

namespace App\Http\Controllers;

// Pieza de Laravel que añade $this->authorize() a los controladores.
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
// La petición (para leer el formulario en empresaParaGuardar).
use Illuminate\Http\Request;
// Herramienta de Laravel para hacer consultas sencillas a la base de datos.
use Illuminate\Support\Facades\Auth;
// Pieza para arreglar el problema con id undefined method
use Illuminate\Support\Facades\DB;

// Controlador base del proyecto: todos los controladores heredan de este ("extends Controlador").
// Lo que se pone aquí lo pueden usar todos.
abstract class Controlador
{
    use AuthorizesRequests;   // ← esta es la que faltaba y por lo que fallaba UsuariosController
    // en la parte de autorizaciones.

    // Controlador base del proyecto.
    // NUEVO: id del rol con el que trabaja el usuario conectado (tabla
    // usuario_rol).
    // Es lo que se guarda en persona_id_created y persona_id_updated.
    // Busca su primer rol vigente: ya empezado y sin terminar.
    // Devuelve null si el usuario no tiene ningún rol vigente.
    protected function usuarioRolId(): ?int
    {
        $hoy = now()->toDateString();

        return DB::table('usuario_rol')
            ->where('usuario_id', Auth::id())
            ->where('fecha_inicio', '<=', $hoy)
            ->where(fn ($consulta) => $consulta->whereNull('fecha_fin')
                ->orWhere('fecha_fin', '>=', $hoy))
            ->orderBy('id')
            ->value('id');
    }

    // ─────────────────────────────────────────────────────────────────────
    // EMPRESA DEL USUARIO. usuarios.empresa_id puede ir VACÍO (null).
    // Mismo criterio que los servicios de la Persona 3 (CentrosService, GruposService):
    //   · Con el rol 'administrador_general' vigente y para todos los centros → trabaja por encima
    //     de las empresas y ve TODAS, tenga o no empresa. Al crear algo, si tiene empresa se usa la
    //     suya; si no tiene, la elige en el desplegable "Empresa".
    //   · Sin ese rol y con empresa → solo la suya.
    //   · Sin ese rol y sin empresa → no ve nada (no se sabe de qué empresa es).
    // ─────────────────────────────────────────────────────────────────────

    // ¿Ve todas las empresas? Si tiene el rol "administrador_general" vigente y sin centro.
    // once(): la consulta se hace una sola vez por página, aunque se llame muchas veces.
    protected function veTodasLasEmpresas(): bool
    {
        return once(fn () => DB::table('usuario_rol as ur')
            ->join('roles as r', 'r.id', '=', 'ur.rol_id')
            ->where('ur.usuario_id', request()->user()->id)
            ->where('r.codigo', 'administrador_general')
            ->whereNull('ur.centro_id')
            ->where('ur.fecha_inicio', '<=', now()->toDateString())
            ->where(fn ($q) => $q->whereNull('ur.fecha_fin')->orWhere('ur.fecha_fin', '>=', now()->toDateString()))
            ->exists());
    }

    // LISTADOS: limita una consulta a la empresa del usuario. $columna = la columna con la empresa
    // (por ejemplo 'cursos.empresa_id' o 'e.id'). El administrador general la ve entera;
    // un usuario sin empresa y sin permiso no ve nada (empresa 0 no existe).
    protected function soloMiEmpresa($consulta, string $columna)
    {
        if ($this->veTodasLasEmpresas()) {
            return $consulta;
        }

        return $consulta->where($columna, request()->user()->empresa_id ?? 0);
    }

    // FICHAS: "no encontrado" (404) si el registro es de otra empresa.
    protected function abortarSiNoEsMiEmpresa(?int $empresaId): void
    {
        abort_unless(
            $this->veTodasLasEmpresas() || (int) $empresaId === (int) request()->user()->empresa_id,
            404
        );
    }

    // AL CREAR algo que lleva empresa (cursos, módulos...): la del usuario; si no tiene
    // (administrador general), la que ha elegido en el desplegable "Empresa" del formulario.
    protected function empresaParaGuardar(Request $request): int
    {
        if ($request->user()->empresa_id !== null) {
            return (int) $request->user()->empresa_id;
        }

        abort_unless($this->veTodasLasEmpresas(), 403);

        $datos = $request->validate([
            'empresa_id' => ['required', 'integer', 'exists:empresas,id'],
        ], [
            'empresa_id.required' => 'Elige la empresa.',
        ]);

        return (int) $datos['empresa_id'];
    }

    // Empresas para el desplegable "Empresa" de los formularios: solo si el usuario no tiene empresa
    // (si la tiene, el desplegable no sale y se usa la suya).
    protected function empresasParaElegir()
    {
        return request()->user()->empresa_id === null && $this->veTodasLasEmpresas()
            ? DB::table('empresas')->where('activo', true)->orderBy('razon_social')->get(['id', 'razon_social', 'nombre_comercial'])
            : collect();
    }
}
