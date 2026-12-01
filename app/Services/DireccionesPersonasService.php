<?php

namespace App\Services;

use App\Models\Contactos\Direcciones;
use App\Models\Contactos\EntidadesDirecciones;
use App\Models\Geografias\Municipios;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * NUEVO (mejora 4): DIRECCIONES DE PERSONAS (alumnos, tutores y profesores).
 *
 * Es el hermano de DireccionesService (el de centros, de Jerónimo), que NO se toca.
 * Sigue exactamente sus mismas reglas, pero sobre la columna persona_id de
 * entidades_direcciones en vez de centro_id:
 *   · Solo una dirección principal por persona, y tiene que estar activa.
 *   · Tipos: general, fiscal o postal.
 *   · Si la dirección es compartida (por ejemplo, madre e hija en la misma casa) y se
 *     modifica, se crea una copia para no cambiar la de la otra persona.
 *   · Quitar una dirección solo la desvincula: no se borra de la tabla direcciones.
 */
class DireccionesPersonasService
{
    /**
     * Las direcciones de una persona: primero la principal.
     */
    public function dePersona(int $personaId): Collection
    {
        return EntidadesDirecciones::query()
            ->with('direccion.municipio.provincia')
            ->where('persona_id', $personaId)
            ->orderByDesc('principal')
            ->orderBy('id')
            ->get();
    }

    /**
     * Una dirección de esa persona (para el formulario de editar). 404 si no es suya.
     */
    public function relacionDePersona(int $personaId, int $relacionId): EntidadesDirecciones
    {
        return EntidadesDirecciones::query()
            ->with('direccion')
            ->where('persona_id', $personaId)
            ->whereKey($relacionId)
            ->firstOrFail();
    }

    /**
     * Crear una dirección y asociarla a la persona.
     */
    public function crearParaPersona(int $personaId, array $datos, ?int $usuarioRolId = null): EntidadesDirecciones
    {
        return DB::transaction(function () use ($personaId, $datos, $usuarioRolId) {
            $this->bloquearPersona($personaId);

            $activo = (bool) ($datos['activo'] ?? true);
            $principal = (bool) ($datos['principal'] ?? false);

            $this->validarPrincipal($principal, $activo);
            $this->validarTipo($datos['tipo'] ?? 'general');

            if ($principal) {
                $this->desmarcarPrincipales($personaId, null, $usuarioRolId);
            }

            $direccion = Direcciones::create($this->datosDireccion($datos) + [
                'persona_id_created' => $usuarioRolId,
            ]);

            $relacion = EntidadesDirecciones::create([
                'persona_id' => $personaId,
                'direccion_id' => $direccion->id,
                'tipo' => $datos['tipo'] ?? 'general',
                'principal' => $principal,
                'activo' => $activo,
                'observaciones' => $this->limpiar($datos['observaciones_relacion'] ?? null),
                'persona_id_created' => $usuarioRolId,
            ]);

            return $relacion->load('direccion');
        });
    }

    /**
     * Actualizar una dirección de la persona.
     * Si está compartida con otras entidades, se crea una copia solo para esta persona.
     */
    public function actualizarDePersona(int $personaId, int $relacionId, array $datos, ?int $usuarioRolId = null): EntidadesDirecciones
    {
        return DB::transaction(function () use ($personaId, $relacionId, $datos, $usuarioRolId) {
            $this->bloquearPersona($personaId);

            $relacion = EntidadesDirecciones::query()
                ->where('persona_id', $personaId)
                ->whereKey($relacionId)
                ->lockForUpdate()
                ->firstOrFail();

            $direccion = Direcciones::query()
                ->lockForUpdate()
                ->findOrFail($relacion->direccion_id);

            $activo = (bool) ($datos['activo'] ?? $relacion->activo);
            $principal = (bool) ($datos['principal'] ?? $relacion->principal);
            $principal = $activo && $principal;

            $tipo = $datos['tipo'] ?? $relacion->tipo;
            $this->validarTipo($tipo);

            if ($principal) {
                $this->desmarcarPrincipales($personaId, (int) $relacion->id, $usuarioRolId);
            }

            // ¿La usa también otra entidad (otra persona, un centro...)?
            $compartida = EntidadesDirecciones::query()
                ->where('direccion_id', $direccion->id)
                ->where('id', '!=', $relacion->id)
                ->exists();

            if ($compartida) {
                // Copia independiente para esta persona: la de los demás no cambia.
                $nuevaDireccion = Direcciones::create($this->datosDireccion($datos) + [
                    'persona_id_created' => $usuarioRolId,
                ]);

                $relacion->direccion_id = $nuevaDireccion->id;
            } else {
                $direccion->update($this->datosDireccion($datos) + [
                    'persona_id_updated' => $usuarioRolId,
                ]);
            }

            $relacion->update([
                'direccion_id' => $relacion->direccion_id,
                'tipo' => $tipo,
                'principal' => $principal,
                'activo' => $activo,
                'observaciones' => $this->limpiar($datos['observaciones_relacion'] ?? $relacion->observaciones),
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $relacion->refresh()->load('direccion');
        });
    }

    /**
     * Marcar una dirección como principal (las demás de la persona dejan de serlo).
     */
    public function marcarPrincipalDePersona(int $personaId, int $relacionId, ?int $usuarioRolId = null): EntidadesDirecciones
    {
        return DB::transaction(function () use ($personaId, $relacionId, $usuarioRolId) {
            $this->bloquearPersona($personaId);

            $relacion = EntidadesDirecciones::query()
                ->where('persona_id', $personaId)
                ->whereKey($relacionId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $relacion->activo) {
                throw ValidationException::withMessages([
                    'principal' => 'No se puede marcar como principal una dirección inactiva.',
                ]);
            }

            $this->desmarcarPrincipales($personaId, (int) $relacion->id, $usuarioRolId);

            $relacion->update([
                'principal' => true,
                'persona_id_updated' => $usuarioRolId,
            ]);

            return $relacion->refresh()->load('direccion');
        });
    }

    /**
     * Desvincular una dirección de la persona. No se borra de la tabla direcciones.
     */
    public function desvincularDePersona(int $personaId, int $relacionId): void
    {
        DB::transaction(function () use ($personaId, $relacionId) {
            $this->bloquearPersona($personaId);

            EntidadesDirecciones::query()
                ->where('persona_id', $personaId)
                ->whereKey($relacionId)
                ->lockForUpdate()
                ->firstOrFail()
                ->delete();
        });
    }

    // ─────────────────────────────────────────────────────────────────────
    // NUEVO (mejora 4): LA DIRECCIÓN PRINCIPAL DENTRO DE "DATOS".
    // Los formularios de alumno, tutor y profesor llevan un bloque "Dirección" con
    // cuatro campos (dir_linea_direccion_1, dir_linea_direccion_2, dir_codigo_postal y
    // dir_municipio_id). Se guarda junto con la persona, como su dirección principal.
    // ─────────────────────────────────────────────────────────────────────

    /**
     * La dirección principal de la persona (o null si no tiene).
     */
    public function principalDePersona(int $personaId): ?EntidadesDirecciones
    {
        return EntidadesDirecciones::query()
            ->with('direccion')
            ->where('persona_id', $personaId)
            ->where('principal', true)
            ->first();
    }

    /**
     * Municipios para el desplegable, por nombre.
     */
    public function municipiosParaElegir(): Collection
    {
        return Municipios::query()->with('provincia')->orderBy('nombre')->get();
    }

    /**
     * Reglas del bloque "Dirección".
     * $obligatoria = true cuando la persona ya tiene dirección principal: no se puede
     * dejar en blanco (para quitarla está "Quitar" en la tarjeta de direcciones).
     * Si no la tiene, el bloque es opcional, pero si se escribe algo, la dirección y el
     * municipio son obligatorios.
     */
    public function reglasPrincipal(bool $obligatoria): array
    {
        $siSeRellena = $obligatoria
            ? 'required'
            : 'required_with:dir_linea_direccion_1,dir_linea_direccion_2,dir_codigo_postal,dir_municipio_id';

        return [
            'dir_linea_direccion_1' => [$siSeRellena, 'nullable', 'string', 'max:220'],
            'dir_linea_direccion_2' => ['nullable', 'string', 'max:220'],
            'dir_codigo_postal' => ['nullable', 'string', 'max:15'],
            'dir_municipio_id' => [$siSeRellena, 'nullable', 'integer', 'exists:municipios,id'],
        ];
    }

    /**
     * Mensajes en castellano para esas reglas.
     */
    public function mensajesPrincipal(): array
    {
        return [
            'dir_linea_direccion_1.required' => 'Escribe la dirección (para quitarla usa "Quitar" en la tarjeta de direcciones).',
            'dir_linea_direccion_1.required_with' => 'Escribe la dirección o deja todo el bloque en blanco.',
            'dir_municipio_id.required' => 'Elige el municipio.',
            'dir_municipio_id.required_with' => 'Elige el municipio o deja todo el bloque en blanco.',
            'dir_municipio_id.exists' => 'El municipio elegido no existe.',
        ];
    }

    /**
     * Saca del formulario ya validado los cuatro campos del bloque, sin el prefijo dir_.
     */
    public function datosPrincipal(array $validados): array
    {
        return [
            'linea_direccion_1' => $validados['dir_linea_direccion_1'] ?? null,
            'linea_direccion_2' => $validados['dir_linea_direccion_2'] ?? null,
            'codigo_postal' => $validados['dir_codigo_postal'] ?? null,
            'municipio_id' => $validados['dir_municipio_id'] ?? null,
        ];
    }

    /**
     * Guardar la dirección principal que viene del bloque "Dirección" de Datos.
     *   · Bloque en blanco → no se hace nada.
     *   · No tenía principal → se crea (general, principal y activa).
     *   · Ya tenía → se actualiza con las reglas de siempre (si es compartida, copia).
     *     Si no ha cambiado nada, no se toca (así no se crean copias sin motivo).
     * Se llama dentro de la transacción del controlador: si falla, no se guarda nada.
     */
    public function guardarPrincipalDePersona(int $personaId, array $datos, ?int $usuarioRolId = null): void
    {
        if ($this->limpiar($datos['linea_direccion_1'] ?? null) === null) {
            return;
        }

        $relacion = $this->principalDePersona($personaId);

        if (! $relacion) {
            $this->crearParaPersona($personaId, $datos + [
                'tipo' => 'general',
                'principal' => true,
                'activo' => true,
            ], $usuarioRolId);

            return;
        }

        $direccion = $relacion->direccion;

        $sinCambios = $direccion
            && trim((string) $datos['linea_direccion_1']) === (string) $direccion->linea_direccion_1
            && $this->limpiar($datos['linea_direccion_2'] ?? null) === $direccion->linea_direccion_2
            && $this->limpiar($datos['codigo_postal'] ?? null) === $direccion->codigo_postal
            && (int) $datos['municipio_id'] === (int) $direccion->municipio_id;

        if ($sinCambios) {
            return;
        }

        // Lo que no está en el bloque (observaciones, "requiere revisión", tipo...) se conserva.
        $this->actualizarDePersona($personaId, (int) $relacion->id, $datos + [
            'observaciones' => $direccion?->observaciones,
            'requiere_revision' => (bool) $direccion?->requiere_revision,
        ], $usuarioRolId);
    }

    // ─────────────────────────────────────────────────────────────────────

    /**
     * Desmarcar las demás direcciones principales de la persona.
     */
    private function desmarcarPrincipales(int $personaId, ?int $exceptId = null, ?int $usuarioRolId = null): void
    {
        EntidadesDirecciones::query()
            ->where('persona_id', $personaId)
            ->where('principal', true)
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->update([
                'principal' => false,
                'persona_id_updated' => $usuarioRolId,
            ]);
    }

    /**
     * Bloquear la fila de la persona mientras dura la transacción (como hace el de centros
     * con el centro). Si no existe, "no encontrado" (404).
     */
    private function bloquearPersona(int $personaId): void
    {
        $existe = DB::table('personas')->where('id', $personaId)->lockForUpdate()->exists();

        abort_unless($existe, 404);
    }

    /**
     * Los campos de la tabla direcciones, ya limpios.
     */
    private function datosDireccion(array $datos): array
    {
        return [
            'linea_direccion_1' => trim($datos['linea_direccion_1']),
            'linea_direccion_2' => $this->limpiar($datos['linea_direccion_2'] ?? null),
            'codigo_postal' => $this->limpiar($datos['codigo_postal'] ?? null),
            'municipio_id' => (int) $datos['municipio_id'],
            'observaciones' => $this->limpiar($datos['observaciones'] ?? null),
            'requiere_revision' => (bool) ($datos['requiere_revision'] ?? false),
        ];
    }

    /**
     * La dirección principal tiene que estar activa.
     */
    private function validarPrincipal(bool $principal, bool $activo): void
    {
        if ($principal && ! $activo) {
            throw ValidationException::withMessages([
                'principal' => 'La dirección principal debe estar activa.',
            ]);
        }
    }

    /**
     * Tipo de dirección válido.
     */
    private function validarTipo(string $tipo): void
    {
        if (! in_array($tipo, ['general', 'fiscal', 'postal'], true)) {
            throw ValidationException::withMessages([
                'tipo' => 'El tipo de dirección seleccionado no es válido.',
            ]);
        }
    }

    /**
     * Texto opcional: vacío → null.
     */
    private function limpiar(mixed $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
