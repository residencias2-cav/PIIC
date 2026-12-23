<?php

namespace App\Services\Usuarios;

use App\Models\Usuarios\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda y lee la imagen de la firma digital de un usuario.
 *
 * Las firmas se guardan en el disco privado "local"
 * (storage/app/private/firmas/{id}.{ext}), que no es accesible desde el
 * navegador. En la base de datos solo se guarda la ruta (usuarios.firma_path).
 */
class FirmaUsuarioService
{
    private const DISCO = 'local';

    private const CARPETA = 'firmas';

    /**
     * Guarda la imagen como firma del usuario y reemplaza la anterior.
     */
    public function guardar(Usuario $usuario, UploadedFile $archivo): void
    {
        $extension = strtolower($archivo->extension() ?: 'png');

        $ruta = Storage::disk(self::DISCO)->putFileAs(
            self::CARPETA,
            $archivo,
            $usuario->getKey() . '.' . $extension
        );

        // Si la firma anterior tenía otra extensión, se elimina.
        if ($usuario->firma_path && $usuario->firma_path !== $ruta) {
            Storage::disk(self::DISCO)->delete($usuario->firma_path);
        }

        $usuario->forceFill(['firma_path' => $ruta])->save();
    }

    /**
     * Elimina la firma del usuario.
     */
    public function eliminar(Usuario $usuario): void
    {
        if ($usuario->firma_path) {
            Storage::disk(self::DISCO)->delete($usuario->firma_path);
        }

        $usuario->forceFill(['firma_path' => null])->save();
    }

    /**
     * Firma como data URI para incrustarla en un PDF, o null si no tiene.
     */
    public function comoDataUri(?Usuario $usuario): ?string
    {
        if (! $usuario?->firma_path) {
            return null;
        }

        $disco = Storage::disk(self::DISCO);

        if (! $disco->exists($usuario->firma_path)) {
            return null;
        }

        $mime = $disco->mimeType($usuario->firma_path);

        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,'
            . base64_encode($disco->get($usuario->firma_path));
    }
}
