# MVP verification checklist

- [ ] Open every seeded `/competitions/{slug}` detail page and check banner, verified host, status, requirements, dates, prizes, participation, contact, and guidebook.
- [ ] Register an individual account with required confirmations and a private document; verify confirmation notification and `My competitions` entry.
- [ ] Create a team with three accounts, accept two invitations, submit, and verify all three registrations and My Competitions team member names.
- [ ] Verify invite decline, member removal, leave, disband, and deadline locking.
- [ ] Run `php artisan reminders:send-deadline` twice; matching category gets one notice, while non-matching, registered, and host-organization members get none.
- [ ] Verify `/competitions` keyword, every filter, combinations, sort modes, query string, chips, clear all, pagination, and empty state.
- [ ] Verify `/my-competitions` active/completed/cancelled tabs and registration cancellation before deadline.
- [ ] Verify `/profile/achievements` summary, winner badge, team member awards, year/result filters, and empty state.
- [ ] Verify `/winners` contains newly declared entries and admin moderation continues to log hide/remove actions.

Automated deadline reminder coverage is in `Feature/DeadlineReminderCommandTest.php`.
