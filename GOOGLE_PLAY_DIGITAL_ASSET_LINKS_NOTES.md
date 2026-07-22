# Google Play Digital Asset Links Notes

## Destination

The Digital Asset Links file must eventually be served from:

`https://neveralonegaming.com/.well-known/assetlinks.json`

## Android App

- Package name: `com.neveralonegaming.app`
- App URL: `https://neveralonegaming.com/app/`
- Current Android foundation: `mobile/android/`

## Fingerprint Placeholder

Do not guess the signing fingerprint.

The final `assetlinks.json` must use the SHA-256 certificate fingerprint for the signing key that Google Play recognizes for this package.

Placeholder:

```json
[
  {
    "relation": ["delegate_permission/common.handle_all_urls"],
    "target": {
      "namespace": "android_app",
      "package_name": "com.neveralonegaming.app",
      "sha256_cert_fingerprints": [
        "REPLACE_WITH_FINAL_SHA256_SIGNING_CERT_FINGERPRINT"
      ]
    }
  }
]
```

## Update Steps

1. Finalize whether the app uses Play App Signing, an upload key, or a locally managed release key.
2. Get the correct SHA-256 certificate fingerprint from the release/app signing certificate.
3. Replace the placeholder fingerprint above.
4. Serve the JSON at `/.well-known/assetlinks.json` on `neveralonegaming.com` with `Content-Type: application/json`.
5. Verify the file is reachable over HTTPS without redirects to HTML.
6. Only then switch a future Android branch to a full Trusted Web Activity.

## Notes

- A TWA will not be fully trusted until the asset link is correct.
- Do not commit private keystores or signing passwords.
- Keep this document updated when the signing strategy is decided.