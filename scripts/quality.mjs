import {spawnSync} from 'node:child_process';
import {existsSync, mkdirSync, writeFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import path from 'node:path';

const root = fileURLToPath(new URL('../', import.meta.url));
const mode = process.argv[2] ?? 'all';
if (!['all', 'lint', 'test', 'security'].includes(mode) || process.argv.length > 3) {
    console.error('Usage: node scripts/quality.mjs [all|lint|test|security]');
    process.exit(2);
}

const directory = path.join(root, 'artifacts', 'quality', mode);
mkdirSync(directory, {recursive: true});
const checks = [];
const testEnvironment = {
    ...process.env,
    APP_ENV: 'testing',
    APP_DEBUG: 'false',
    APP_CONFIG_CACHE: path.join(directory, `config-testing-${process.pid}-${Date.now()}.php`),
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: ':memory:',
    CACHE_STORE: 'array',
    SESSION_DRIVER: 'array',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    BROADCAST_CONNECTION: 'null',
};

function run(name, command, args, options = {}) {
    console.log(`Checking ${name}...`);
    // Commands and arguments come only from the fixed checks below, never CLI input.
    let executable = command;
    let resolutionError;
    if (process.platform === 'win32' && command === 'npm') {
        executable = process.execPath;
        args = [path.join(path.dirname(process.execPath), 'node_modules/npm/bin/npm-cli.js'), ...args];
    } else if (process.platform === 'win32' && command === 'composer') {
        const location = spawnSync('where.exe', ['composer.bat'], {encoding: 'utf8'});
        const wrapper = location.stdout?.trim().split(/\r?\n/)[0];
        const phar = wrapper && path.join(path.dirname(wrapper), 'composer.phar');
        if (!phar || !existsSync(phar)) {
            resolutionError = new Error('Cannot locate composer.phar beside composer.bat. Install Composer using the standard Windows installer.');
        }
        executable = 'php';
        args = [phar ?? 'composer.phar', ...args];
    }
    const result = resolutionError ? {status: null, error: resolutionError} : spawnSync(executable, args, {
        cwd: root,
        encoding: 'utf8',
        timeout: 15 * 60 * 1000,
        maxBuffer: 32 * 1024 * 1024,
        ...options,
    });
    const output = `${result.stdout ?? ''}${result.stderr ?? ''}${result.error ? `\n${result.error.message}` : ''}`;
    writeFileSync(path.join(directory, `${name}.log`), output);
    const passed = result.status === 0 && !result.error;
    checks.push({name, passed, exitCode: result.status, log: `artifacts/quality/${mode}/${name}.log`});
    console.log(`${passed ? 'PASS' : 'FAIL'} ${name} (see ${checks.at(-1).log})`);
    return result;
}

if (mode === 'all' || mode === 'lint') {
    run('composer-validate', 'composer', ['validate', '--no-check-publish', '--no-interaction']);
    run('source-syntax', 'php', ['scripts/check-source.php']);
    run('php-style', 'php', ['vendor/bin/pint', '--test']);
    run('javascript-syntax', process.execPath, ['scripts/check-javascript.mjs']);
    run('frontend-build', 'npm', ['run', 'build']);
}

if (mode === 'all' || mode === 'test') {
    run('application-tests', 'php', ['vendor/bin/phpunit', '--log-junit', path.join(directory, 'junit.xml')], {env: testEnvironment});
}

if (mode === 'all' || mode === 'security') {
    run('repository-hygiene', process.execPath, ['--test', 'scripts/tests/repository-policy.test.mjs']);
    run('tracked-sensitive-files', process.execPath, ['scripts/check-repository.mjs']);
    run('composer-audit', 'composer', ['audit', '--locked', '--format=json', '--no-interaction']);
    run('npm-audit', 'npm', ['audit', '--package-lock-only', '--audit-level=moderate', '--json']);
    run('gateway-audit', 'npm', ['--prefix', 'services/live-media-gateway', 'audit', '--package-lock-only', '--audit-level=moderate', '--json']);
}

writeFileSync(path.join(directory, 'summary.json'), `${JSON.stringify({mode, createdAt: new Date().toISOString(), checks}, null, 2)}\n`);
console.log(`\n${checks.filter(check => check.passed).length}/${checks.length} checks passed. Reports: artifacts/quality/${mode}/`);
process.exitCode = checks.every(check => check.passed) ? 0 : 1;
