import {execFileSync, spawnSync} from 'node:child_process';

const files = [...new Set(execFileSync('git', ['ls-files', '--cached', '--others', '--exclude-standard', '-z'], {encoding: 'utf8'}).split('\0'))]
    .filter(file => /\.(js|mjs|cjs)$/.test(file) && !/^(public\/vendor|artifacts|node_modules)\//.test(file));
let failed = false;
for (const file of files) {
    const result = spawnSync(process.execPath, ['--check', file], {encoding: 'utf8'});
    if (result.status !== 0 || result.error) {
        console.error(`${file}: ${result.stderr || result.error?.message}`);
        failed = true;
    }
}
console.log(`Checked ${files.length} JavaScript files.`);
process.exitCode = failed ? 1 : 0;
