import { serve } from '../../base/common/bootstrap.mjs';
import { sessions } from '../../base/domain/accounts/session.mjs';
import { location } from '../../base/domain/accounts/location.mjs';
import { documents } from '../../base/domain/help/documents.mjs';
import { configuration } from '../../base/domain/platform/configuration.mjs';
import { localization } from '../../base/domain/localization/bundle.mjs';
import { webhooks } from '../../base/domain/integrations/events.mjs';
import { deliver } from '../../base/domain/notifications/delivery.mjs';
import { inbox } from '../../base/domain/notifications/inbox.mjs';
import { chats } from '../../base/domain/chat/chats.mjs';
import { messages } from '../../base/domain/chat/messages.mjs';
import { socket } from '../../base/domain/chat/socket.mjs';
import { clients } from '../../base/domain/integrations/clients.mjs';
import { lifecycle } from '../../base/domain/accounts/lifecycle.mjs';
import { consents } from '../../base/domain/help/consents.mjs';
import { devices } from '../../base/domain/accounts/devices.mjs';
import { assets } from '../../base/domain/media/assets.mjs';
import { editor } from '../../base/domain/accounts/editor.mjs';
import { mail } from '../../base/domain/email/mail.mjs';
import { emailSecrets } from '../../base/domain/platform/email-secrets.mjs';
import { updates, checkReleases } from '../../base/domain/platform/updates.mjs';
import { tls } from '../../base/domain/platform/tls.mjs';
import { realtime } from './domain/accounts/realtime.mjs';
import { cards } from './domain/showcase/cards.mjs';

import { schedule } from '../../base/domain/notifications/jobs.mjs';
import { warnings } from '../../base/domain/accounts/warning.mjs';
import { purge } from '../../base/domain/accounts/purge.mjs';
import { deleteBatch } from '../../base/domain/media/deletion.mjs';
const assembly = process.env.MYSCOUTEE_ASSEMBLY || 'monolith';
const groups = {
  identity: [
    configuration,
    updates,
    emailSecrets,
    tls,
    location,
    sessions,
    editor,
    lifecycle,
    realtime,
    clients,
    cards,
  ],
  communication: [inbox, chats, messages, socket, devices, mail],
  help: [documents, consents],
  media: [assets],
};
await serve(async (app) => {
  if (assembly !== 'monolith') {
    const { delegation } = await import('../../base/domain/accounts/delegation.mjs');
    delegation(app, assembly);
  }
  localization(app, assembly === 'monolith' || assembly === 'communication');
  const modules = assembly === 'monolith' ? Object.values(groups).flat() : groups[assembly];
  for (const register of modules) register(app);
  const jobs = {};
  if (['monolith', 'identity'].includes(assembly)) {
    jobs['account-purge'] = purge;
    jobs['notification-outbox'] = deliver;
    jobs['integration-webhooks'] = webhooks;
    jobs['account-deletion-warning'] = warnings;
  }
  if (['monolith', 'media'].includes(assembly)) jobs['media-deletion'] = deleteBatch;
  schedule(app, jobs, checkReleases);
});
