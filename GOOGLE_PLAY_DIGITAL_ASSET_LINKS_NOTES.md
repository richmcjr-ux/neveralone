# Google Play Digital Asset Links Notes

## Destination

The Digital Asset Links file must eventually be served from:

`https://neveralonegaming.com/.well-known/assetlinks.json`

It must be served as JSON over HTTPS. Do not let this route return WordPress HTML.

## Android App

- Package name: `com.neveralonegaming.app`
- Domain: `neveralonegaming.com`
- App URL: `https://neveralonegaming.com/app/`
- Current Android foundation: `mobile/android/`

## Supported Android App Link Paths

The Android manifest currently declares verified HTTPS app-link intent filters for:

- `https://neveralonegaming.com/`
- `https://neveralonegaming.com/app/`
- `https://neveralonegaming.com/dashboard/`
- `https://neveralonegaming.com/lobbies/`
- `https://neveralonegaming.com/create-lobby/`
- `https://neveralonegaming.com/find-players/`
- `https://neveralonegaming.com/friends/`
- `https://neveralonegaming.com/squads/`
- `https://neveralonegaming.com/gear/`

No-trailing-slash versions of those paths are also declared where applicable.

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

## Debug vs Release Warning

Debug builds and release builds normally use different signing certificates.

- Debug app-link verification may need the local debug SHA-256 fingerprint for emulator testing.
- Google Play production/closed-test app-link verification must use the final Play-recognized app signing certificate fingerprint.
- Do not publish a guessed fingerprint.
- Do not commit keystores or signing passwords.

## Update Steps

1. Finalize whether the app uses Play App Signing, an upload key, or a locally managed release key.
2. Get the correct SHA-256 certificate fingerprint from the certificate Google Play uses for this package.
3. Replace the placeholder fingerprint above.
4. Serve the JSON at `/.well-known/assetlinks.json` on `neveralonegaming.com` with `Content-Type: application/json`.
5. Verify the file is reachable over HTTPS without redirects to HTML.
6. Test Android App Links from browser, email, messages, and `adb`.
7. Only then treat verified Android App Links as complete.

## Notes

- Android `autoVerify` can be declared now, but verification will not fully pass until `assetlinks.json` is live and correct.
- A future TWA will not be fully trusted until Digital Asset Links are correct.
- Keep this document updated when the signing strategy is decided.