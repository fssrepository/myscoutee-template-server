using MyScoutee;
using MyScoutee.Template;
using static MyScoutee.Bootstrap;

var builder = WebApplication.CreateBuilder(args);
builder.WebHost.ConfigureKestrel(options => options.AddServerHeader = false);
builder.Logging.AddFilter("Microsoft.AspNetCore", LogLevel.Warning);
Register(builder);
var assembly = Env("MYSCOUTEE_ASSEMBLY", "monolith");
var modular = assembly != "monolith";
if (modular && assembly is not ("identity" or "communication" or "help" or "media")) throw new InvalidOperationException("Unknown service");
var jobs = new Dictionary<string, Job>();
if (!modular || assembly == "identity") { jobs["account-purge"] = Purge.Accounts; jobs["notification-outbox"] = Delivery.Run; jobs["integration-webhooks"] = Events.Deliver; }
if (!modular || assembly == "media") jobs["media-deletion"] = Assets.DeleteBatch;
if (jobs.Count > 0)
{
    builder.Services.AddSingleton<Dictionary<string, Job>>(sp =>
    {
        var catalog = sp.GetRequiredService<Catalog>();
        if (!modular || assembly == "identity") jobs["account-deletion-warning"] = (db, demo, now) => Warning.Run(db, demo, now, catalog);
        return jobs;
    });
    builder.Services.AddHostedService<Jobs>();
}
var app = builder.Build();
app.UseServer();
if (modular) { app.UseManagement(); app.UseDelegation(assembly); }
if (!modular || assembly == "identity")
{
    app.MapConfiguration();
    app.MapTls();
    app.MapUpdates();
    app.MapEmailSecrets();
    app.MapLocation();
    app.MapSessions();
    app.MapEditor();
    app.MapLifecycle();
    app.MapRealtime();
    app.MapClients();
    app.MapCards();
}
if (!modular || assembly == "communication")
{
    Catalog.Map(app);
    app.MapInbox();
    app.MapChats();
    app.MapMessages();
    app.MapSocket();
    app.MapDevices();
    app.MapMail();
}
if (!modular || assembly == "help")
{
    app.MapDocuments();
    app.MapConsents();
}
if (!modular || assembly == "media")
{
    app.MapAssets();
}
app.Urls.Add("http://" + Env("SERVER_ADDRESS", "0.0.0.0") + ":" + Env("SERVER_PORT", "8080"));
if (modular) app.Urls.Add("http://" + Env("MANAGEMENT_SERVER_ADDRESS", "0.0.0.0") + ":" + Env("MANAGEMENT_SERVER_PORT", "8081"));
app.Run();
