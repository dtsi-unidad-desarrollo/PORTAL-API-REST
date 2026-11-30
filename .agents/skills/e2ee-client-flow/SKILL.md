---
name: e2ee-client-flow
description: >-
  Use this skill when testing, debugging, or rotating Libsodium E2EE keys and verifying sealed
  request/response payloads (sodium_crypto_box_seal) and anti-replay timestamps against the API.
---

# Libsodium E2EE Client & Key Rotation Flow

Use this workflow to test end-to-end encrypted payloads or rotate server X25519 / JWT secrets.

## Steps

1. **Key rotation (if requested or initializing a new environment):**
   ```bash
   docker compose exec -T app php bin/generate-keys.php
   ```
   Copy `E2EE_PUBLIC_KEY`, `E2EE_SECRET_KEY`, and `AUTH_TOKEN_SECRET` into `.env` (never commit `.env`), then recreate containers:
   ```bash
   docker compose up -d --force-recreate app web
   ```

2. **Retrieve the server's public key:**
   ```bash
   curl -s http://localhost:8080/api/v1/e2ee/public_key
   ```

3. **Execute an end-to-end encrypted round-trip from inside `app`:**
   - Generate an ephemeral client X25519 keypair via `sodium_crypto_box_keypair()`.
   - Seal the JSON payload (optionally including `"timestamp" => time()` for anti-replay within ±300s) with `sodium_crypto_box_seal($json, $serverPublicKey)`.
   - Send `{"encrypted_payload": "<base64>"}` plus header `X-Client-Public-Key: <client_pub_base64>`.
   - Unseal `data.encrypted_payload` from the response using `sodium_crypto_box_seal_open($cipher, $clientKeypair)`.

4. **Verify failure modes:**
   - Invalid `X-Client-Public-Key` header returns HTTP `400`.
   - Tampered `encrypted_payload` or expired `timestamp` (`time() - 600`) returns HTTP `400`.
   - When `E2EE_REQUIRED=true`, missing `encrypted_payload` on write methods or missing `X-Client-Public-Key` returns HTTP `400`.

## Validation Criteria

- Sealed response decrypts to valid `snake_case` JSON matching the expected endpoint contract.
- Expired or tampered ciphertexts fail closed with HTTP `400` and no plaintext or key leakage.
