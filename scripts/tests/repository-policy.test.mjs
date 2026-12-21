import assert from 'node:assert/strict';
import test from 'node:test';
import {containsPrivateKey, sensitiveFileReason} from '../repository-policy.mjs';

test('rejects nested environment secrets, credentials and database files', () => {
    for (const file of ['.env', '.env.production', 'services/api/.env.local', 'auth.json', 'keys/id_ed25519', 'storage/server.pem', 'dump.rdb', 'backup.sql', 'database/prod.sqlite']) {
        assert.ok(sensitiveFileReason(file), file);
    }
});

test('allows committed examples and isolated test configuration', () => {
    for (const file of ['.env.example', '.env.testing', 'services/api/.env.example', 'config/session.php', 'package-lock.json']) {
        assert.equal(sensitiveFileReason(file), null, file);
    }
});

test('detects common private key headers without printing material', () => {
    for (const kind of ['', 'RSA ', 'EC ', 'OPENSSH ', 'ENCRYPTED ']) {
        assert.equal(containsPrivateKey(`prefix\n-----BEGIN ${kind}PRIVATE KEY-----\nfixture`), true);
    }
    assert.equal(containsPrivateKey('-----BEGIN CERTIFICATE-----'), false);
});
