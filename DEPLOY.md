# Deployment

P01 runs locally. P65 owns the production deployment and verification.

## Production checklist
- Configure Nginx TLS for the API and secure WebSocket proxying for Reverb. Keep PostgreSQL, Redis and internal services on a private network.
- Run Reverb and the queue worker under Supervisor and run the Laravel scheduler from cron.
- Configure real storage, mail, Firebase, SMS and payment credentials through managed environment variables. Disable debug and use production-only HTTPS endpoints.
- Schedule encrypted backups and verify recovery by restoring to a separate environment.
- Verify signing, build variants and the rollout procedure before distributing the app.
