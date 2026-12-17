# myscoutee-template-server
myscoutee-template-server java/go/rust

The template pins this repository at `server/app`. The Java implementation
is a standalone Gradle project under `java/`. Run `./gradlew bootJar` there
with JDK 25 and GitHub Packages access to MyScoutee Base. The parent template
owns Docker Compose and private deployment configuration in `server/secrets`.
Java is the only implemented server language in 1.5.2.
