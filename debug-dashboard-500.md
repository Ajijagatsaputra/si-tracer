# Debug session: dashboard-500

- Project root: `/home/lanangejagat/Documents/SKRIPSI/project_skripsi /si-tracer-revisi`
- Debug evidence dir: `/tmp/si-tracer-dashboard-500`
- Log path: `/tmp/si-tracer-dashboard-500/trae-debug-log-dashboard-500.ndjson`
- Env path: `/tmp/si-tracer-dashboard-500/dashboard-500.env`
- Current status: investigation started; no account writes or logic fixes made.

## Hypotheses
1. The app container is connected to a different DB/schema than the one containing existing users.
2. Required user/profile/admin migration is pending or inconsistent, making dashboard query fail.
3. Dashboard controller/view assumes user relationship/columns that are missing or null.
4. Existing accounts are present under a different email/identifier or soft-deleted, rather than deleted.

## Evidence
Pending bounded read-only runtime inspection of Laravel logs, database identity, user table metadata/count, and dashboard request exception.

## Progress
`progress_status: investigating`
