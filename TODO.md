# TODO

## Deployment and operations

- [ ] Configure SMTP environment variables and verify reset email delivery with a campus test account.
- [x] Install Mosquitto, configure localhost listeners, and verify browser WebSocket connections plus an authenticated publisher smoke test.
- [ ] Verify a real reservation/proposal update through Apache; configure campus-network access and TLS only if clients on other devices need MQTT.
- [ ] Schedule `ops/run-student-proposals.ps1` every five minutes and confirm successful runs in Task Scheduler.
- [ ] Create encrypted database and `uploads` backups; test restoring them into a separate database and directory.
- [ ] Rotate and externalize database credentials currently embedded in application configuration before production deployment.

## Verification and coverage

- [ ] Add HTTP-level integration tests against a dedicated test database for sign-in, reservation submission, attendance scanning, and public/account event access.
- [ ] Verify the 3D event explorer in each signed-in dashboard using a staging test account.
- [ ] Add reviewed 3D coordinates for venues that currently only show a floor view; the supplied model does not contain a named Function Hall location.
