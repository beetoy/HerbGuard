---
name: intake-reminders
description: Use when changing herbal intake records, completion tracking, notifications, or scheduled intake reminders.
---

# Herbal intakes and reminders

## Related code

- Intake validation and user-scoped CRUD: `app/Http/Controllers/IntakeController.php`.
- End-date and active-state behavior: `app/Models/Intake.php`.
- Notification content and channels: `app/Notifications/IntakeNotification.php` and `app/Notifications/Channels/CustomDatabaseChannel.php`.
- Reminder command: `app/Console/Commands/SendIntakeNotifications.php`.
- Schedule: `app/Console/Kernel.php` (09:00, 12:00, and 18:00 application time).

## Change checklist

- Keep reads, updates, and deletes scoped to the authenticated user's intake.
- Preserve date boundaries for upcoming, active, and completed intakes.
- Prevent duplicate daily or end-of-intake notifications when changing the scheduled command.
- Keep the email and in-app notification payloads aligned when adding notification types.
- Add focused tests for date boundaries, ownership, or duplicate notification behavior relevant to the change.
