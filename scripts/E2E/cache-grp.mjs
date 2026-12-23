import { createHash } from 'node:crypto';
import { chmodSync, copyFileSync, cpSync, existsSync, lstatSync, mkdirSync, mkdtempSync, readFileSync, readdirSync, realpathSync, renameSync, rmSync, unlinkSync, writeFileSync, constants } from 'node:fs';
import { basename, dirname, join, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const repo = fileURLToPath(new URL('../..', import.meta.url));
const testing = join(repo, 'storage/framework/testing');
const cache = join(testing, 'grp-e2e-cache');
const fase = process.env.KS_GRP_E2E_PHASE;
const id = process.env.KS_GRP_E2E_ID;
if (!/^[a-f0-9]{32}$/.test(id) || !['herencia_activa', 'identidades_preparadas'].includes(fase)) {
    throw new Error('La caché exige una corrida GRP y una fase conocidas.');
}
const corrida = join(testing, 'grp-e2e', id);
if (realpathSync(corrida) !== corrida) {
    throw new Error('La ruta de la corrida debe pertenecer al entorno descartable.');
}
const plan = join(corrida, 'cache-plan.json');

function archivos(ruta) {
    const estado = lstatSync(ruta);
    if (estado.isDirectory()) {
        return readdirSync(ruta).flatMap((nombre) => archivos(join(ruta, nombre)));
    }
    if (!estado.isFile()) {
        throw new Error(`Entrada inesperada al calcular la huella: ${ruta}`);
    }
    return [ruta];
}

function huella(rutas, base, datos = []) {
    const hash = createHash('sha256');
    hash.update(JSON.stringify(datos));
    for (const ruta of [...new Set(rutas)].sort()) {
        hash.update(JSON.stringify([relative(base, ruta).split(sep).join('/'), createHash('sha256').update(readFileSync(ruta)).digest('hex')]));
    }
    return hash.digest('hex');
}

function claves() {
    const php = resolve(process.env.KS_GRP_E2E_PHP);
    const motor = [php, join(dirname(php), 'ext/pdo_sqlite.dll'), join(dirname(php), 'libsqlite3.dll')].filter(existsSync);
    const comun = 'scripts/E2E/cache-grp.mjs';
    const esquema = ['app', 'bootstrap/app.php', 'config', 'database/migrations', 'database/factories', 'database/seeders',
        'composer.lock', 'routes', 'tests/E2E/grp-servidor.php', 'tests/E2E/datos-grp.php', comun];
    const frontend = ['resources', 'package.json', 'package-lock.json', 'vite.config.js', 'tailwind.config.js',
        'postcss.config.js', 'vendor/laravel/framework/src/Illuminate/Pagination/resources/views', comun];
    const frontendOpcional = ['node_modules/.package-lock.json', '.browserslistrc'].map((ruta) => join(repo, ruta)).filter(existsSync);
    return {
        plantilla: huella([...esquema.map((ruta) => join(repo, ruta)), ...motor].flatMap(archivos), repo, [fase]),
        vite: huella([...frontend.map((ruta) => join(repo, ruta)), ...frontendOpcional].flatMap(archivos), repo,
            [process.version, process.platform, process.arch]),
    };
}

function ubicacion(tipo, clave) {
    if (!/^[a-f0-9]{64}$/.test(clave)) {
        throw new Error('Clave de caché no válida.');
    }
    return tipo === 'plantilla' ? join(cache, 'sqlite', fase, `${clave}.json`) : join(cache, 'vite', `${clave}.json`);
}

function verificarCopia(ruta, clave) {
    if (realpathSync(ruta) !== ruta) {
        throw new Error('La entrada de caché debe estar dentro del espacio de GRP.');
    }
    const manifiesto = join(ruta, 'integridad.json');
    const inventario = archivos(ruta);
    if (!inventario.includes(manifiesto)) throw new Error('La entrada de caché no tiene manifiesto de integridad.');
    const datos = JSON.parse(readFileSync(manifiesto, 'utf8'));
    if (datos.clave !== clave || datos.huella !== huella(inventario.filter((f) => f !== manifiesto), ruta)) {
        throw new Error(`La entrada de caché cambió y no se puede reutilizar: ${ruta}`);
    }
}

function entrada(tipo, clave) {
    const referencia = ubicacion(tipo, clave);
    if (!existsSync(referencia)) return null;
    if (!lstatSync(referencia).isFile() || realpathSync(referencia) !== referencia) {
        throw new Error('Referencia de caché fuera del espacio reservado.');
    }
    const nombre = JSON.parse(readFileSync(referencia, 'utf8')).directorio;
    if (!/^contenido-[A-Za-z0-9]{6}$/.test(nombre)) throw new Error('Referencia de caché no válida.');

    const ruta = join(dirname(referencia), nombre);
    verificarCopia(ruta, clave);
    return ruta;
}

function clonarPlantilla(origen) {
    for (const nombre of ['grp.sqlite', 'fixtures.json']) {
        const copia = join(corrida, nombre);
        copyFileSync(join(origen, nombre), copia, constants.COPYFILE_EXCL);
        chmodSync(copia, 0o600);
    }
}

function recuperar() {
    const resultados = {};
    for (const [tipo, clave] of Object.entries(claves())) {
        const origen = entrada(tipo, clave);
        resultados[tipo] = { clave, estado: origen ? 'reutilizado' : 'generado' };
        if (!origen) continue;

        if (tipo === 'plantilla') {
            clonarPlantilla(origen);
        } else {
            cpSync(join(origen, 'build'), join(corrida, 'public/build'), { recursive: true, force: false, errorOnExist: true });
        }
    }
    writeFileSync(plan, JSON.stringify(resultados), { flag: 'wx' });
}

async function compilar(salida) {
    // Se excluyen el entorno real, el directorio público y las vistas compiladas de desarrollo.
    for (const nombre of Object.keys(process.env)) {
        if (nombre.startsWith('VITE_') || nombre.startsWith('BROWSERSLIST') || nombre === 'NODE_ENV') {
            delete process.env[nombre];
        }
    }
    const [{ build }, { default: tailwindcss }, { default: autoprefixer }, { default: cargarTailwind }] = await Promise.all([
        import('vite'), import('tailwindcss'), import('autoprefixer'), import('tailwindcss/loadConfig.js'),
    ]);
    const tailwind = cargarTailwind(join(repo, 'tailwind.config.js'));
    await build({
        base: '/build/', envDir: join(corrida, 'bootstrap'), configLoader: 'native', publicDir: false,
        resolve: { preserveSymlinks: true }, esbuild: false,
        css: { postcss: { plugins: [tailwindcss({ ...tailwind, content: tailwind.content.filter((ruta) => !ruta.startsWith('./storage/')) }), autoprefixer()] } },
        build: { outDir: salida, target: 'esnext', minify: false, cssMinify: false },
    });
}

function prepararDirectorio(destino) {
    let actual = testing;
    for (const segmento of relative(testing, destino).split(sep)) {
        actual = join(actual, segmento);
        mkdirSync(actual, { recursive: true });
        if (realpathSync(actual) !== actual) throw new Error('Ruta de caché fuera del espacio reservado.');
    }
}

async function publicar() {
    const resultados = JSON.parse(readFileSync(plan, 'utf8'));
    for (const [tipo, { clave, estado }] of Object.entries(resultados)) {
        if (estado !== 'generado') continue;

        const destino = ubicacion(tipo, clave);
        const padre = dirname(destino);
        prepararDirectorio(padre);

        const temporal = mkdtempSync(join(padre, 'contenido-'));
        const borrador = join(padre, `${basename(temporal)}.json.tmp`);
        let publicado = false;
        try {
            if (tipo === 'plantilla') {
                if (['-wal', '-shm', '-journal'].some((sufijo) => existsSync(join(corrida, 'semilla.sqlite' + sufijo)))) {
                    throw new Error('SQLite aún tiene archivos de transacción.');
                }
                copyFileSync(join(corrida, 'semilla.sqlite'), join(temporal, 'grp.sqlite'), constants.COPYFILE_EXCL);
                copyFileSync(join(corrida, 'fixtures-plantilla.json'), join(temporal, 'fixtures.json'), constants.COPYFILE_EXCL);
            } else {
                await compilar(join(temporal, 'build'));
            }
            if (claves()[tipo] !== clave) throw new Error('Las fuentes cambiaron durante la preparación.');

            writeFileSync(join(temporal, 'integridad.json'), JSON.stringify({ clave, huella: huella(archivos(temporal), temporal) }));
            for (const file of archivos(temporal)) chmodSync(file, 0o444);
            if (existsSync(destino)) {
                resultados[tipo].estado = 'reutilizado';
            } else {
                writeFileSync(borrador, JSON.stringify({ directorio: basename(temporal) }), { flag: 'wx' });
                try {
                    renameSync(borrador, destino);
                    publicado = true;
                } catch (error) {
                    if (!existsSync(destino)) throw error;
                    resultados[tipo].estado = 'reutilizado';
                }
            }
            const origen = entrada(tipo, clave);
            if (tipo === 'plantilla') {
                clonarPlantilla(origen);
                unlinkSync(join(corrida, 'semilla.sqlite'));
                unlinkSync(join(corrida, 'fixtures-plantilla.json'));
            } else {
                cpSync(join(origen, 'build'), join(corrida, 'public/build'), { recursive: true, force: false, errorOnExist: true });
            }
        } finally {
            if (existsSync(borrador)) unlinkSync(borrador);
            if (!publicado && existsSync(temporal) && realpathSync(temporal) === temporal && dirname(temporal) === padre) {
                for (const file of archivos(temporal)) chmodSync(file, 0o600);
                rmSync(temporal, { recursive: true });
            }
        }
    }
    writeFileSync(plan, JSON.stringify(resultados));
}

switch (process.argv[2]) {
    case 'recuperar': recuperar(); break;
    case 'publicar': await publicar(); break;
    default: throw new Error('Operación de caché no reconocida.');
}
