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
    // EMPRESA DEL USUARIO. usuarios.empresa_id puede ir VACÍO (null):
    //   · Sin empresa y con el permiso 'empresas.ver' → administrador general: trabaja por encima
    //     de las empresas y ve TODAS.
    //   · Sin empresa y sin ese permiso → no ve nada (no se sabe de qué empresa es).
    //   · Con empresa → solo la suya.
    // ─────────────────────────────────────────────────────────────────────

    // ¿Ve todas las empresas? (usuario sin empresa con permiso empresas.ver).
    protected function veTodasLasEmpresas(): bool
    {
        $usuario = request()->user();

        return $usuario->empresa_id === null && $usuario->can('empresas.ver');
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
        return request()->user()->empresa_id === null
            ? DB::table('empresas')->where('activo', true)->orderBy('razon_social')->get(['id', 'razon_social', 'nombre_comercial'])
            : collect();
    }
}
