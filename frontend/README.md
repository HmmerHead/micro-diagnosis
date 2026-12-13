# Health frontend

Requires npm and Node.js 22.22.2+, 24.15.0+, or 26+ (within those release
lines) for the full development and test toolchain.

```sh
npm ci
npm run dev
npm test
npm run build
```

The Vite development server defaults to port 5173. To listen on all interfaces,
run `npm run dev -- --host 0.0.0.0`.

The app requests `GET /health` from `VITE_API_BASE_URL`, which defaults to
`http://localhost:8000/api/v1`. Set it before starting Vite or building, for
example `VITE_API_BASE_URL=https://example.com/api/v1 npm run dev`.
The URL is used by the browser, so it must be reachable from the browser and
the API must allow cross-origin requests when applicable.
