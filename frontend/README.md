# Health frontend

Requires npm and Node.js 22.22.2+, 24.15.0+, or 26+ (within those release
lines) for the full development and test toolchain.

```sh
npm ci
npm run dev
npm test
npm run build
```

## Technology standard

The frontend uses Vue 3 Single-File Components with TypeScript. `src/App.vue`
composes the application, `src/components/` contains UI components,
`src/styles/` contains shared and component styles, and `src/tests/` contains
component tests. `vite.config.ts` configures Vite and Vitest.
Visual tokens and theme conventions are documented in
[docs/estilos.md](docs/estilos.md).

Quality tools are configured as follows:

- **vue-tsc** checks TypeScript and Vue templates.
- **Oxlint** checks JavaScript and TypeScript for suspicious code.
- **Biome** owns formatting and import organization.
- **Stylelint** validates CSS.
- **Knip** finds unused files, exports and dependencies.
- **Dependency Cruiser** rejects architectural violations and circular modules.
- **Vitest + Vue Test Utils** execute component behavior tests.

Do not introduce duplicate format/lint responsibilities. Prefer fixing source
code instead of suppressing a rule globally.

## Quality commands

| Command                | Purpose                                     |
| ---------------------- | ------------------------------------------- |
| `npm run dev`          | Start the Vite development server.          |
| `npm run build`        | Type-check and create the production build. |
| `npm run preview`      | Serve the production build locally.         |
| `npm run typecheck`    | Check TypeScript and Vue templates.         |
| `npm run lint`         | Run Oxlint.                                 |
| `npm run lint:fix`     | Apply Oxlint fixes where available.         |
| `npm run format`       | Format the workspace with Biome.            |
| `npm run format:check` | Verify formatting without changing files.   |
| `npm run stylelint`    | Check CSS.                                  |
| `npm run knip`         | Find dead files, exports and dependencies.  |
| `npm run deps:check`   | Validate Dependency Cruiser rules.          |
| `npm run deps:graph`   | Generate `dependency-graph.dot`.            |
| `npm test`             | Run all tests once.                         |
| `npm run test:watch`   | Run tests in watch mode.                    |
| `npm run check`        | Run the complete local quality gate.        |

Before sending a change, run:

```sh
npm run check
npm run build
```

VS Code users can install the recommended extensions and run the
`Frontend: check`, `Frontend: tests`, and `Frontend: dev` tasks.

The Vite development server defaults to port 5173. To listen on all interfaces,
run `npm run dev -- --host 0.0.0.0`.

The app requests `GET /health` from `VITE_API_BASE_URL`, which defaults to
`http://localhost:8000/api/v1`. Set it before starting Vite or building, for
example `VITE_API_BASE_URL=https://example.com/api/v1 npm run dev`.
The URL is used by the browser, so it must be reachable from the browser and
the API must allow cross-origin requests when applicable.
