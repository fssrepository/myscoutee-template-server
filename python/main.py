import os
from pathlib import Path

import uvicorn
from base.common.bootstrap import ResponseHeaders, health, lifespan
from base.domain.accounts import devices, editor, lifecycle, location, session
from base.domain.accounts.purge import purge
from base.domain.accounts.warning import warnings
from base.domain.chat import chats, messages, socket
from base.domain.email import mail
from base.domain.help import consents, documents
from base.domain.integrations import clients, events
from base.domain.localization import bundle
from base.domain.media import assets
from base.domain.media.deletion import delete_batch
from base.domain.notifications import inbox
from base.domain.notifications.delivery import deliver
from base.domain.platform import configuration, email_secrets, tls, updates
from domain.accounts import realtime
from domain.showcase import cards
from starlette.applications import Starlette
from starlette.middleware import Middleware
from starlette.routing import Route

assembly = os.getenv("MYSCOUTEE_ASSEMBLY", "monolith")
groups = {
    "identity": (
        configuration,
        tls,
        updates,
        email_secrets,
        location,
        session,
        editor,
        lifecycle,
        realtime,
        clients,
        cards,
    ),
    "communication": (
        bundle,
        inbox,
        chats,
        messages,
        socket,
        devices,
        mail,
    ),
    "help": (
        documents,
        consents,
    ),
    "media": (assets,),
}
modules = [m for group in groups.values() for m in group] if assembly == "monolith" else groups[assembly]
app = Starlette(
    lifespan=lifespan,
    middleware=[Middleware(ResponseHeaders)],
    routes=[Route("/health", health), *[route for module in modules for route in module.routes]],
)


app.state.jobs = {}
app.state.release_check = updates.check
if assembly in ("monolith", "identity"):
    app.state.jobs["account-purge"] = purge
    app.state.jobs["notification-outbox"] = deliver
    app.state.jobs["integration-webhooks"] = events.deliver
    app.state.jobs["account-deletion-warning"] = lambda db, demo, at: warnings(db, demo, at, app.state.catalogs[db])
if assembly in ("monolith", "media"):
    app.state.jobs["media-deletion"] = delete_batch
if assembly != "monolith":
    from base.common.management import Management
    from base.domain.accounts.delegation import Delegation

    app.add_middleware(Delegation, assembly=assembly)
    app.add_middleware(Management)


def concurrency():
    count = os.process_cpu_count() or 1
    quota = Path("/sys/fs/cgroup/cpu.max")
    if quota.exists():
        cores, period = quota.read_text().split()
        if cores != "max":
            count = min(count, -(-int(cores) // int(period)))
    return int(os.getenv("WEB_CONCURRENCY", count))


if __name__ == "__main__":
    config = uvicorn.Config(
        "main:app",
        host=os.getenv("SERVER_ADDRESS", "0.0.0.0"),
        port=int(os.getenv("SERVER_PORT", "8080")),
        workers=concurrency(),
        access_log=False,
        server_header=False,
    )
    if assembly == "monolith":
        uvicorn.run(
            "main:app",
            host=config.host,
            port=config.port,
            workers=config.workers,
            access_log=False,
            server_header=False,
        )
    else:
        from base.common.management import serve

        serve(config)
