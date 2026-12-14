<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Imagens enviadas pelo usuario (logo, foto). Nunca se guarda o arquivo original: a imagem e
 * lida, redimensionada e regravada como PNG. Isso descarta metadados (EXIF), codigo embutido
 * e arquivos disfarcados. SVG nao e aceito.
 */
class Imagens
{
    public const TIPOS = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public const PIXELS_MAXIMOS = 25_000_000;

    /** Grava em storage/app/private/{pasta}/{nome}.png e devolve o caminho relativo. */
    public static function salvar(UploadedFile $arquivo, string $pasta, string $nome, int $ladoMaximo): string
    {
        $caminho = $arquivo->getRealPath();
        $info = $caminho ? @getimagesize($caminho) : false;

        if (! $info || ! in_array($info[2], self::TIPOS, true) || $info[0] * $info[1] > self::PIXELS_MAXIMOS) {
            throw new RuntimeException('Imagem inválida.');
        }

        $origem = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($caminho),
            IMAGETYPE_PNG => @imagecreatefrompng($caminho),
            IMAGETYPE_WEBP => @imagecreatefromwebp($caminho),
        };
        if (! $origem) {
            throw new RuntimeException('Imagem inválida.');
        }

        $escala = min(1, $ladoMaximo / max($info[0], $info[1]));
        $largura = max(1, (int) round($info[0] * $escala));
        $altura = max(1, (int) round($info[1] * $escala));

        $destino = imagecreatetruecolor($largura, $altura);
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 0, 0, 0, 127));
        imagecopyresampled($destino, $origem, 0, 0, 0, 0, $largura, $altura, $info[0], $info[1]);

        ob_start();
        imagepng($destino, null, 6);
        $png = ob_get_clean();

        $relativo = trim($pasta, '/').'/'.$nome.'.png';
        Storage::disk('local')->put($relativo, $png);

        return $relativo;
    }

    public static function apagar(?string $relativo): void
    {
        if ($relativo) {
            Storage::disk('local')->delete($relativo);
        }
    }

    public static function resposta(?string $relativo)
    {
        abort_unless($relativo && Storage::disk('local')->exists($relativo), 404);

        return response()->file(Storage::disk('local')->path($relativo), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
