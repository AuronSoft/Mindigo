import {execFileSync} from 'node:child_process';
import {readFileSync, statSync} from 'node:fs';
import {containsPrivateKey, sensitiveFileReason} from './repository-policy.mjs';

// Only inspect versioned files; never read the developer's untracked .env.
const files = execFileSync('git', ['ls-files', '-z'], {encoding: 'utf8'}).split('\0').filter(Boolean);
let failed = false;
for (const file of files) {
    const reason = sensitiveFileReason(file);
    if (reason) {
        console.error(`${file}: ${reason}`);
        failed = true;
    }
    try {
        if (statSync(file).isFile() && containsPrivateKey(readFileSync(file, 'utf8'))) {
            console.error(`${file}: Private key marker detected (value redacted)`);
            failed = true;
        }
    } catch (error) {
        console.error(`${file}: Cannot inspect tracked file (${error.code ?? 'read error'})`);
        failed = true;
    }
}
console.log(`Inspected ${files.length} tracked files. This is a limited hygiene check, not a complete secret scanner.`);
process.exitCode = failed ? 1 : 0;
