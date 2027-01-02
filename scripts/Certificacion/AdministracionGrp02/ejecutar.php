<?php

declare(strict_types=1);

use Certificacion\Grp02\Nucleo;
use Certificacion\Grp02\Operacion;

require dirname(__DIR__, 3).'/vendor/autoload.php';
require dirname(__DIR__).'/RespaldoCertificacion.php';
require __DIR__.'/Nucleo.php';
require __DIR__.'/Operacion.php';

// Ningún modo predeterminado conecta. Credenciales únicamente por stdin del lanzador.
$mode = $argv[1] ?? '';
if ($mode === '--planificar') {
    echo json_encode(Operacion::plan(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit(0);
}
if ($mode !== '--aplicar') {
    fwrite(STDERR, "MODO_EXPLICITO_REQUERIDO\n");
    exit(20);
}
try {
    $input = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
    $dir = str_replace('\\', '/', $input['evidence_directory'] ?? '');
    Nucleo::exigir(preg_match('~\AC:/Users/Asus/KinesioSoft-Privado/grp02-[0-9]{8}T[0-9]{6}Z-[0-9a-f]{32}\z~D', $dir) === 1 && is_dir($dir), 'DIRECTORIO_NO_AUTORIZADO');
    $record = static function (string $point, array $data) use ($dir): void {
        static $position = 0;
        $path = $dir.'/'.sprintf('%02d-', ++$position).preg_replace('/[^a-zA-Z0-9_-]/', '-', $point).'.json';
        $stream = fopen($path, 'x');
        Nucleo::exigir($stream !== false, 'EVIDENCIA_NO_PERSISTIDA');
        try {
            $bytes = json_encode(['utc' => gmdate('c'), 'point' => $point, 'data' => $data], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            Nucleo::exigir(fwrite($stream, $bytes) === strlen($bytes) && fflush($stream) && fsync($stream), 'EVIDENCIA_NO_PERSISTIDA');
        } finally {
            fclose($stream);
        }
    };
    $result = Operacion::ejecutar($input, $record);
    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit($result['ok'] ? 0 : 20);
} catch (Throwable) {
    echo '{"ok":false,"reason":"ENTRADA_O_EVIDENCIA_INVALIDA","retry":false}';
    exit(20);
}
