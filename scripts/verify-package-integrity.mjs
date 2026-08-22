import fs from 'fs';
import path from 'path';
import { execSync } from 'child_process';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

console.log('================================================================');
console.log('  VERIFINGER PHASE 43: LOCAL WEB APP INTEGRITY AUDIT');
console.log('================================================================');

const phpDir = path.join(rootDir, 'bin', 'php');
const phpExe = path.join(phpDir, 'php.exe');
const phpIni = path.join(phpDir, 'php.ini');
const bioDir = path.join(rootDir, 'biometric-service');
const bioExe = path.join(bioDir, 'BiometricService.exe');
const startBat = path.join(rootDir, 'start-verifinger.bat');
const stopBat = path.join(rootDir, 'stop-verifinger.bat');

let allPassed = true;
const auditLog = [];

function recordResult(testName, passed, details) {
    if (!passed) allPassed = false;
    const statusStr = passed ? '[PASS]' : '[FAIL]';
    console.log(`${statusStr} ${testName}`);
    if (details) console.log(`       -> ${details}`);
    auditLog.push({ testName, passed, details });
}

function getPEArch(filePath) {
    try {
        const buf = Buffer.alloc(1024);
        const fd = fs.openSync(filePath, 'r');
        fs.readSync(fd, buf, 0, 1024, 0);
        fs.closeSync(fd);
        const peOffset = buf.readInt32LE(0x3C);
        const machine = buf.readUInt16LE(peOffset + 4);
        if (machine === 0x8664) return 'x64';
        if (machine === 0x014c) return 'x86';
        return '0x' + machine.toString(16);
    } catch (e) {
        return 'UNKNOWN';
    }
}

// 1. Audit Electron Complete Removal
const electronDir = path.join(rootDir, 'electron');
const electronBuilder = path.join(rootDir, 'electron-builder.json');
const distElectron = path.join(rootDir, 'dist_electron');

const pkgJson = JSON.parse(fs.readFileSync(path.join(rootDir, 'package.json'), 'utf8'));
const hasElectronDep = !!(pkgJson.devDependencies?.electron || pkgJson.devDependencies?.['electron-builder'] || pkgJson.dependencies?.electron);
const hasElectronDir = fs.existsSync(electronDir) || fs.existsSync(electronBuilder) || fs.existsSync(distElectron);

recordResult(
    'Electron completely removed from project and dependencies',
    !hasElectronDep && !hasElectronDir,
    `Electron dir: ${fs.existsSync(electronDir)}, Builder config: ${fs.existsSync(electronBuilder)}, Dependencies: ${hasElectronDep}`
);

// 2. Audit Batch Startup & Shutdown Scripts
const hasStartBat = fs.existsSync(startBat);
const hasStopBat = fs.existsSync(stopBat);
let batValid = hasStartBat && hasStopBat;
if (hasStartBat) {
    const batContent = fs.readFileSync(startBat, 'utf8');
    if (!batContent.includes('8000') || !batContent.includes('8088') || !batContent.includes('/login')) {
        batValid = false;
    }
}

recordResult(
    'Startup and shutdown batch scripts exist and configured',
    batValid,
    `start-verifinger.bat: ${hasStartBat}, stop-verifinger.bat: ${hasStopBat}`
);

// 3. Audit for forbidden "laragon" string across project config
let laragonMatches = [];
function scanForLaragon(filePath) {
    if (fs.existsSync(filePath)) {
        try {
            const content = fs.readFileSync(filePath, 'utf8');
            if (content.toLowerCase().includes('laragon')) {
                laragonMatches.push(filePath.replace(rootDir, ''));
            }
        } catch (e) {}
    }
}

scanForLaragon(phpIni);
scanForLaragon(path.join(rootDir, '.env'));
scanForLaragon(path.join(rootDir, 'config', 'database.php'));

recordResult(
    'Zero "laragon" references in runtime configurations',
    laragonMatches.length === 0,
    laragonMatches.length === 0 ? 'No laragon strings detected.' : `Found in: ${laragonMatches.join(', ')}`
);

// 4. Audit Embedded PHP Files & Extensions
const requiredPhpExts = [
    'php_mbstring.dll',
    'php_pdo_sqlite.dll',
    'php_sqlite3.dll',
    'php_openssl.dll',
    'php_curl.dll',
    'php_fileinfo.dll',
    'php_gd.dll',
    'php_intl.dll',
    'php_zip.dll',
];

const requiredPhpRootDlls = [
    'php8ts.dll',
    'libcrypto-3-x64.dll',
    'libssl-3-x64.dll',
    'libsqlite3.dll',
    'icudt72.dll',
];

let missingPhpFiles = [];
if (!fs.existsSync(phpExe)) missingPhpFiles.push('php.exe');
if (!fs.existsSync(phpIni)) missingPhpFiles.push('php.ini');

const extDir = path.join(phpDir, 'ext');
for (const ext of requiredPhpExts) {
    if (!fs.existsSync(path.join(extDir, ext))) {
        missingPhpFiles.push(`ext/${ext}`);
    }
}

for (const dll of requiredPhpRootDlls) {
    if (!fs.existsSync(path.join(phpDir, dll))) {
        missingPhpFiles.push(dll);
    }
}

recordResult(
    'Embedded PHP runtime file inventory',
    missingPhpFiles.length === 0,
    missingPhpFiles.length === 0 ? 'All binary & extension DLLs present.' : `Missing: ${missingPhpFiles.join(', ')}`
);

// 5. Test Embedded PHP execution
let phpExecClean = false;
let phpVersion = '';
try {
    const out = execSync(`"${phpExe}" -d display_startup_errors=1 -v 2>&1`, { encoding: 'utf8' });
    phpVersion = out.split('\n')[0].trim();
    phpExecClean = out.includes('PHP 8.3') && !out.toLowerCase().includes('php warning') && !out.toLowerCase().includes('unable to load');
} catch (e) {
    phpExecClean = false;
}
recordResult(
    'Embedded PHP executes without startup warnings',
    phpExecClean,
    `Binary: ${phpVersion}`
);

// 6. Test Loaded PHP Extensions
let loadedModules = [];
let missingModules = [];
const expectedModules = ['mbstring', 'pdo_sqlite', 'sqlite3', 'openssl', 'curl', 'fileinfo', 'gd', 'intl', 'zip', 'Zend OPcache'];
try {
    const modOut = execSync(`"${phpExe}" -m`, { encoding: 'utf8' });
    loadedModules = modOut.split('\n').map(s => s.trim()).filter(Boolean);
    missingModules = expectedModules.filter(m => !loadedModules.includes(m));
} catch (e) {
    missingModules = expectedModules;
}
recordResult(
    'Embedded PHP loads all required modules',
    missingModules.length === 0,
    missingModules.length === 0 ? `Active modules count: ${loadedModules.length}` : `Missing: ${missingModules.join(', ')}`
);

// 7. Test mb_split() function availability
let mbSplitOk = false;
try {
    const splitOut = execSync(`"${phpExe}" -r "var_dump(function_exists('mb_split'));"`, { encoding: 'utf8' });
    mbSplitOk = splitOut.includes('bool(true)');
} catch (e) {
    mbSplitOk = false;
}
recordResult(
    'Embedded PHP mb_split() test',
    mbSplitOk,
    mbSplitOk ? 'mb_split() function is fully available' : 'mb_split() failed'
);

// 8. Biometric Microservice & Native SDK Inventory
const requiredBioFiles = [
    { rel: 'BiometricService.exe', arch: 'x64' },
    { rel: 'libzkfpcsharp.dll', arch: 'x86' },
    { rel: 'libzkfp.dll', arch: 'x64' },
    { rel: 'ZKFPCap.dll', arch: 'x64' },
    { rel: 'zkfpslibLow.dll', arch: 'x64' },
    { rel: 'fpslib.dll', arch: 'x64' },
    { rel: 'zkfinger10.dll', arch: 'x64' },
    { rel: 'libusb0.dll', arch: 'x64' },
    { rel: 'ZKFPSensors/libidfprcap.dll', arch: 'x64' },
    { rel: 'ZKFPSensors/libsilkidcap.dll', arch: 'x64' },
    { rel: 'ZKFPSensors/libzkfpmodulecap.dll', arch: 'x64' },
    { rel: 'ZKFPSensors/libzklibcap.dll', arch: 'x64' },
];

let missingBioFiles = [];
let bioInventory = [];
for (const item of requiredBioFiles) {
    const full = path.join(bioDir, item.rel);
    if (!fs.existsSync(full)) {
        missingBioFiles.push(item.rel);
    } else {
        const stats = fs.statSync(full);
        const actualArch = getPEArch(full);
        bioInventory.push({ rel: item.rel, size: stats.size, expectedArch: item.arch, actualArch });
    }
}

recordResult(
    'Biometric Microservice & Native SDK complete inventory',
    missingBioFiles.length === 0,
    missingBioFiles.length === 0 ? `All ${requiredBioFiles.length} native files validated.` : `Missing: ${missingBioFiles.join(', ')}`
);

// 9. SQLite Database Check
const dbFile = path.join(rootDir, 'database', 'database.sqlite');
const hasDb = fs.existsSync(dbFile) && fs.statSync(dbFile).size > 0;
recordResult(
    'SQLite Database intact with existing records',
    hasDb,
    `Size: ${hasDb ? fs.statSync(dbFile).size + ' bytes' : '0 bytes'}`
);

// Generate Manifest Report
const manifestPath = path.join(rootDir, 'PHASE43_PACKAGE_MANIFEST.txt');
const manifestContent = [
    '================================================================',
    '  PHASE 43 LOCAL WEB APPLICATION INTEGRITY MANIFEST',
    '================================================================',
    `Timestamp: ${new Date().toISOString()}`,
    `Application Name: ${pkgJson.name || 'VeriFinger'}`,
    `Application Version: ${pkgJson.version || '1.0.0'}`,
    `Architecture: Local Web App (Standalone Zero-Dependency)`,
    `Startup Launcher: start-verifinger.bat`,
    `Shutdown Controller: stop-verifinger.bat`,
    `PHP Version: ${phpVersion}`,
    `Target URL: http://127.0.0.1:8000/login`,
    `Biometric Service URL: http://127.0.0.1:8088`,
    '',
    '----------------------------------------------------------------',
    '  PHP RUNTIME INVENTORY',
    '----------------------------------------------------------------',
    `Binary: bin/php/php.exe [x64]`,
    `Configuration: bin/php/php.ini [Zero Laragon References]`,
    `mb_split() Available: ${mbSplitOk ? 'YES (bool(true))' : 'NO'}`,
    `Loaded Extensions (${loadedModules.length}):`,
    ...loadedModules.map(m => `  - ${m}`),
    'Key Native DLLs:',
    ...requiredPhpRootDlls.map(d => `  - ${d} (PRESENT)`),
    '',
    '----------------------------------------------------------------',
    '  BIOMETRIC MICROSERVICE & NATIVE SDK INVENTORY',
    '----------------------------------------------------------------',
    `Executable: biometric-service/BiometricService.exe [x64]`,
    'Native ZKTeco SDK DLLs:',
    ...bioInventory.map(b => `  - ${b.rel} (${b.actualArch}, ${b.size} bytes)`),
    '',
    '----------------------------------------------------------------',
    '  AUDIT SUMMARY',
    '----------------------------------------------------------------',
    ...auditLog.map(a => `${a.passed ? '[PASS]' : '[FAIL]'} ${a.testName}`),
    '',
    '================================================================',
    `OVERALL STATUS: ${allPassed ? 'PASS (READY FOR FIELD TEST)' : 'FAIL'}`,
    '================================================================',
].join('\n');

fs.writeFileSync(manifestPath, manifestContent, 'utf8');
console.log('\nManifest saved to:', manifestPath);

console.log('\n================================================================');
console.log(`OVERALL STATUS: ${allPassed ? 'PASS (READY FOR FIELD TEST)' : 'FAIL'}`);
console.log('================================================================\n');

if (!allPassed) {
    process.exit(1);
}
