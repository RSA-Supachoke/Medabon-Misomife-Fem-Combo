/* ==========================================================================
   Client-Side Authenticated Encryption (PBKDF2 + AES-GCM 256-bit)
   Zero-server, PDPA-safe private patient link encoding/decoding
   ========================================================================== */

(function (global) {
  'use strict';

  const PBKDF2_ITERATIONS = 100000;
  const SALT_BYTES = 16;
  const IV_BYTES = 12;

  function normalizeDigits(str) {
    return String(str || '').replace(/\D/g, '');
  }

  function toBase64Url(bytes) {
    let bin = '';
    for (let i = 0; i < bytes.length; i++) {
      bin += String.fromCharCode(bytes[i]);
    }
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }

  function fromBase64Url(str) {
    const padded = str.replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((str.length + 3) % 4);
    const bin = atob(padded);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) {
      bytes[i] = bin.charCodeAt(i);
    }
    return bytes;
  }

  async function deriveAesKey(idDigits, phoneDigits, salt) {
    if (!global.crypto || !global.crypto.subtle) {
      throw new Error('SECURE_CONTEXT_REQUIRED');
    }
    const passphrase = `clinic-supachoke::${idDigits}::${phoneDigits}`;
    const keyMaterial = await global.crypto.subtle.importKey(
      'raw',
      new TextEncoder().encode(passphrase),
      { name: 'PBKDF2' },
      false,
      ['deriveKey']
    );
    return global.crypto.subtle.deriveKey(
      {
        name: 'PBKDF2',
        salt,
        iterations: PBKDF2_ITERATIONS,
        hash: 'SHA-256',
      },
      keyMaterial,
      { name: 'AES-GCM', length: 256 },
      false,
      ['encrypt', 'decrypt']
    );
  }

  async function encryptPatientPayload(payload, rawIdCard, rawPhone) {
    const idDigits = normalizeDigits(rawIdCard);
    const phoneDigits = normalizeDigits(rawPhone);
    if (idDigits.length !== 13) {
      throw new Error('INVALID_ID');
    }
    if (phoneDigits.length < 9 || phoneDigits.length > 10) {
      throw new Error('INVALID_PHONE');
    }

    const salt = global.crypto.getRandomValues(new Uint8Array(SALT_BYTES));
    const iv = global.crypto.getRandomValues(new Uint8Array(IV_BYTES));
    const key = await deriveAesKey(idDigits, phoneDigits, salt);

    const plainBytes = new TextEncoder().encode(JSON.stringify(payload));
    const cipherBuf = await global.crypto.subtle.encrypt(
      { name: 'AES-GCM', iv },
      key,
      plainBytes
    );
    const cipherBytes = new Uint8Array(cipherBuf);

    // Pack: [version=1][salt(16)][iv(12)][ciphertext...]
    const packed = new Uint8Array(1 + SALT_BYTES + IV_BYTES + cipherBytes.length);
    packed[0] = 1;
    packed.set(salt, 1);
    packed.set(iv, 1 + SALT_BYTES);
    packed.set(cipherBytes, 1 + SALT_BYTES + IV_BYTES);

    return toBase64Url(packed);
  }

  async function decryptPatientPayload(token, rawIdCard, rawPhone) {
    const idDigits = normalizeDigits(rawIdCard);
    const phoneDigits = normalizeDigits(rawPhone);
    if (idDigits.length !== 13 || phoneDigits.length < 9 || phoneDigits.length > 10) {
      throw new Error('INVALID_CREDENTIALS');
    }

    const packed = fromBase64Url(token);
    if (packed.length < 1 + SALT_BYTES + IV_BYTES + 16 || packed[0] !== 1) {
      throw new Error('CORRUPTED_TOKEN');
    }

    const salt = packed.slice(1, 1 + SALT_BYTES);
    const iv = packed.slice(1 + SALT_BYTES, 1 + SALT_BYTES + IV_BYTES);
    const cipherBytes = packed.slice(1 + SALT_BYTES + IV_BYTES);

    const key = await deriveAesKey(idDigits, phoneDigits, salt);
    try {
      const plainBuf = await global.crypto.subtle.decrypt(
        { name: 'AES-GCM', iv },
        key,
        cipherBytes
      );
      return JSON.parse(new TextDecoder().decode(plainBuf));
    } catch {
      throw new Error('WRONG_CREDENTIALS');
    }
  }

  global.PatientLinkCrypto = {
    normalizeDigits,
    encryptPatientPayload,
    decryptPatientPayload,
  };
})(window);
