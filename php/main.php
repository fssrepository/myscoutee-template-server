<?php
declare(strict_types=1);
namespace MyScoutee;
require __DIR__ . "/../../vendor/autoload.php";
$base = __DIR__ . "/../../base";
require $base . "/common/bootstrap.php";
require $base . "/domain/accounts/location.php";
require $base . "/domain/accounts/profile.php";
require $base . "/domain/accounts/session.php";
require $base . "/domain/help/documents.php";
require $base . "/domain/localization/bundle.php";
require $base . "/domain/platform/configuration.php";
require $base . "/domain/notifications/inbox.php";
require $base . "/domain/notifications/chat.php";
require $base . "/domain/chat/chats.php";
require $base . "/domain/chat/messages.php";
require $base . "/domain/chat/socket.php";
require $base . "/domain/integrations/clients.php";
require $base . "/domain/accounts/lifecycle.php";
require $base . "/domain/help/consents.php";
require $base . "/domain/accounts/devices.php";
require $base . "/domain/media/assets.php";
require $base . "/domain/accounts/editor.php";
require $base . "/domain/email/mail.php";
require $base . "/domain/platform/tls.php";
require $base . "/domain/platform/updates.php";
require $base . "/domain/platform/email_secrets.php";
require __DIR__ . "/domain/showcase/cards.php";
require __DIR__ . "/domain/accounts/realtime.php";

require $base . "/domain/notifications/jobs.php";
require $base . "/domain/notifications/delivery.php";
require $base . "/domain/accounts/purge.php";
require $base . "/domain/accounts/warning.php";
require $base . "/domain/media/deletion.php";
$assembly = getenv("MYSCOUTEE_ASSEMBLY") ?: "monolith";
$jobs = [];
if (in_array($assembly, ["monolith", "identity"], true)) {
    $jobs["account-purge"] = purgeAccounts(...);
    $jobs["notification-outbox"] = deliverNotifications(...);
    $jobs["integration-webhooks"] = Events::deliver(...);
    $jobs["account-deletion-warning"] = accountWarnings(...);
}
if (in_array($assembly, ["monolith", "media"], true)) {
    $jobs["media-deletion"] = deleteBatch(...);
}
scheduleJobs($jobs);
serve(function (Server $app) use ($assembly) {
    if ($assembly !== "monolith") {
        require_once dirname(__DIR__, 2) . "/base/domain/accounts/delegation.php";
        $app->delegation = new Delegation($assembly);
    }
    $groups = [
        "identity" => [
            configuration(...),
            tls(...),
            updates(...),
            emailSecrets(...),
            location(...),
            sessions(...),
            editor(...),
            lifecycle(...),
            realtime(...),
            clients(...),
            cards(...),
        ],
        "communication" => [
            localization(...),
            inbox(...),
            chats(...),
            messages(...),
            socket(...),
            devices(...),
            mail(...),
        ],
        "help" => [documents(...), consents(...)],
        "media" => [assets(...)],
    ];
    if ($assembly !== "monolith" && !isset($groups[$assembly])) {
        throw new \LogicException("Unknown service");
    }
    foreach ($groups as $role => $modules) {
        if ($assembly === "monolith" || $role === $assembly) {
            foreach ($modules as $register) {
                $register($app);
            }
        }
    }
});
