# myscoutee-template-server
Template server implementations for the MyScoutee deployment repository.

The template pins this repository at `server/app`. The Java implementation
is a standalone Gradle project under `java/`. Run `./gradlew bootJar` there
with JDK 25 and GitHub Packages access to MyScoutee Base. The parent template
owns Docker Compose and private deployment configuration in `server/secrets`.

## Native builds for 1.6.0

For local development, clone this server and `myscoutee-base` as siblings.
From this repository root, run the command for the desired language.

```sh
(cd go && CGO_ENABLED=0 go build -mod=readonly -trimpath -o build/libs/server .)
(cd rust && cargo build --locked --release)
```

In the deployment repository, `server/app` pins the server commit. Compose and
release builds provide the selected Base sources as the `server-base` Docker
build context. The deployment checkout does not contain a second Base tree.

## Additional template runtimes

Set `SERVER_LANGUAGE` to `python`, `nodejs`, `dotnet` or `php` in the
parent template checkout. Run the same Compose command as for Go and Rust.
For example, from the parent checkout run

```sh
SERVER_LANGUAGE=dotnet docker compose -f server/docker-compose.e2e.yml build server
```

Each entry point registers the template routes for the monolith or the
selected KVM service. Template-specific handlers live under each language's
`domain/` directory. The corresponding Base directory holds the common
handlers and dependency manifests. The image includes the template's
`resources/` for notification text, email layouts, update validation,
account cleanup, chat scripts and MCP events. Deployment secrets remain
outside the image.
