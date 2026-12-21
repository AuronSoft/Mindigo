export function sensitiveFileReason(file) {
    if (/(^|\/)\.env($|\.)/.test(file) && !/(^|\/)\.env\.(example|testing)$/.test(file)) {
        return 'Environment file';
    }
    if (/(^|\/)(auth\.json|id_rsa|id_ed25519|credentials\.json|dump\.rdb)$/.test(file) || /\.(p12|pfx|pem|key|sql|sqlite|sqlite3)$/.test(file)) {
        return 'Credential, private key, or database dump';
    }
    return null;
}

export function containsPrivateKey(content) {
    return /-----BEGIN (?:RSA |EC |DSA |OPENSSH |ENCRYPTED )?PRIVATE KEY-----/.test(content);
}
