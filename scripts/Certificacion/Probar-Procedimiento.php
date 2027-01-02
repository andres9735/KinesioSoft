<?php

declare(strict_types=1);

require __DIR__.'/RespaldoCertificacion.php';

if (PDO::getAvailableDrivers() !== []) {
    throw new RuntimeException('La verificación local exige PHP -n sin drivers PDO.');
}
$checks = 0;
$assert = function (bool $condition) use (&$checks): void {
    $checks++;
    if (! $condition) {
        throw new RuntimeException('Comprobación local fallida: '.$checks);
    }
};
$denied = function (callable $operation) use ($assert): void {
    try {
        $operation();
    } catch (RuntimeException) {
        $assert(true);

        return;
    }
    $assert(false);
};
$observed = [
    'GRANT USAGE ON *.* TO `kscertmig`@`127.0.0.1`',
    'GRANT SELECT, CREATE, REFERENCES, INDEX, ALTER, TRIGGER ON `kinesiosoftcert`.* TO `kscertmig`@`127.0.0.1`',
];
$issues = RespaldoCertificacion::coverage($observed, false);
$assert(in_array('INVENTARIO_EVENTOS_NO_ACREDITADO', $issues, true));
$assert(in_array('INVENTARIO_RUTINAS_NO_ACREDITADO', $issues, true));
$assert(! in_array('FALTA_SELECT_EN_ESQUEMA', $issues, true));
$assert(! in_array('FALTA_TRIGGER_EN_ESQUEMA', $issues, true));
$complete = [...$observed, 'GRANT EVENT ON `kinesiosoftcert`.* TO `kscertmig`@`127.0.0.1`', 'GRANT SELECT ON `mysql`.`proc` TO `kscertmig`@`127.0.0.1`'];
$assert(RespaldoCertificacion::coverage($complete, true) === []);
$assert(RespaldoCertificacion::coverage($complete, false) !== []);
$assert(RespaldoCertificacion::coverage([...$complete, 'GRANT ALL PRIVILEGES ON *.* TO `x`@`localhost`'], true) !== []);
$assert(! RespaldoCertificacion::grant(['GRANT SELECT ON `otra`.* TO `x`@`localhost`'], 'SELECT', '`kinesiosoftcert`.*'));
$assert(RespaldoCertificacion::tokens("SELECT 'otro.esquema', `x`; -- otro.esquema\n") === ['SELECT', "'otro.esquema'", ',', '`x`', ';']);
$assert(RespaldoCertificacion::tokens('/*!50003 CREATE*/ /*M!100100 TABLE*/ `x`') === ['CREATE', 'TABLE', '`x`']);
$assert(RespaldoCertificacion::tokens('/*M!999999\- enable the sandbox mode */') === []);
$assert(RespaldoCertificacion::tokens('SELECT 1.25') === ['SELECT', '1.25']);
$denied(fn () => RespaldoCertificacion::tokens("SELECT 'incompleto"));
$denied(fn () => RespaldoCertificacion::tokens('/* incompleto'));
$tables = [];
$logical = [];
$sql = '';
foreach (['auditorias', 'kscert_entorno', 'migrations'] as $name) {
    $tables[$name] = 'CREATE TABLE `'.$name.'` (`id` int NOT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB';
    $logical[$name] = ['rows' => 1, 'sha256' => str_repeat('0', 64)];
    $sql .= $tables[$name].";\nINSERT INTO `".$name."` (`id`) VALUES (1);\n";
}
$sql = str_replace('INSERT INTO `kscert_entorno` (`id`) VALUES (1);',
    "INSERT INTO `kscert_entorno` (`id`, `entorno_id`, `proposito`) VALUES (1, '".RespaldoCertificacion::MARKER."', 'CERTIFICACION_SINTETICA');", $sql);
$trigger = 'CREATE DEFINER=`root`@`localhost` TRIGGER `prueba` AFTER INSERT ON `auditorias` FOR EACH ROW INSERT INTO `migrations` (`id`) VALUES (NEW.id)';
$sql .= "DELIMITER ;;\n/*!50003 ".$trigger." */;;\nDELIMITER ;\n";
$before = ['ok' => true, 'definitions' => ['tables' => $tables, 'triggers' => ['prueba' => $trigger]], 'logical' => $logical];
$directory = __DIR__;
$path = $directory.'/local-'.bin2hex(random_bytes(12)).'.fixture';
try {
    if (file_put_contents($path, $sql, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo crear el fixture sintético.');
    }
    $verified = RespaldoCertificacion::verify($path, $before);
    $assert($verified['ok'] && $verified['rows'] === 3 && $verified['restoration'] === 'PENDIENTE');
    $assert($verified['sha256'] === hash('sha256', $sql));
    $assert($verified['sql_execution_authorized'] === false);
    $denied(fn () => RespaldoCertificacion::verify($path, ['ok' => false]));
    foreach ([
        $sql.' USE kinesiosoft_db;',
        $sql.' SELECT * FROM `kinesiosoft_db`.`roles`;',
        $sql.' /*!50001 SELECT * FROM `otra`.`roles` */;',
        $sql.' SET GLOBAL general_log=1;',
        str_replace('`root`@`localhost`', '`otro`@`localhost`', $sql),
        $sql.$tables['migrations'].';',
        str_replace("INSERT INTO `migrations` (`id`) VALUES (1);\n", '', $sql),
        $sql.' INSERT INTO `otra_tabla` (`id`) VALUES (1);',
        str_replace("'CERTIFICACION_SINTETICA'", "'OTRO_PROPOSITO'", $sql),
        $sql." SELECT 'sin cierre",
    ] as $invalid) {
        file_put_contents($path, $invalid, LOCK_EX);
        $denied(fn () => RespaldoCertificacion::verify($path, $before));
    }
} finally {
    if (is_file($path)) {
        unlink($path); // Únicamente el archivo ficticio recién creado por esta prueba.
    }
}
echo 'PASS: '.$checks." comprobaciones locales; cero drivers PDO, cero conexiones.\n";
