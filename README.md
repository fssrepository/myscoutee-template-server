# myscoutee-template-server
myscoutee-template-server java/go/rust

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
