# MediLink — Web-Based Healthcare Management Platform

A PHP + MySQL telemedicine platform connecting **patients**, **doctors**, and
**administrators**: doctor search & booking, online payments (card / bKash /
Nagad / Rocket), live chat consultation, digital prescriptions, and an admin
doctor-verification workflow — built from the MediLink project proposal.

No framework, no Composer dependency — plain PHP with PDO and a tiny PSR-4-style
autoloader, so it runs on any standard PHP + MySQL stack.

## Setup

1. **Create the database**
   ```bash
   mysql -u root -p < database/schema.sql
   ```
2. **Configure credentials** — either edit the defaults in `config/config.php`,
   or set environment variables before starting PHP: `MEDILINK_DB_HOST`,
   `MEDILINK_DB_NAME`, `MEDILINK_DB_USER`, `MEDILINK_DB_PASS`.
3. **Seed the admin account**
   ```bash
   php database/seed.php
   ```
   Creates `admin@medilink.com` / `Admin@123`.
4. **Run it** (from the `MediLink/` folder — this is the web root):
   ```bash
   php -S localhost:8000
   ```
   Visit `http://localhost:8000/index.php`.
5. **Sign up** a patient and a doctor from the UI. New doctor accounts sit in
   `verification_status = pending` until the admin approves them from
   **Admin → Verify Doctors** — only then do they appear in patient search and
   can be booked.

The demo payment gateways are simulated (no real bKash/Nagad/Rocket/card
credentials needed) — any 12–19 digit value works as a card number, and any
`01XXXXXXXXX`-shaped value works as a mobile banking number.

## Project layout

```
config/           bootstrap, DB config, autoloader
database/         schema.sql (14 tables), seed.php
src/Models/       User / PatientUser / DoctorUser / AdminUser domain objects
src/Services/     AuthService, DoctorService, AppointmentService,
                  PrescriptionService, AdminService, NotificationService
src/Patterns/     the nine design patterns — see below
templates/        shared header/footer
index.php, login.php, signup.php, search-doctors.php   public pages
patient/, doctor/, admin/                               role dashboards
ajax/             chat.php, signaling.php (AJAX + WebRTC signalling relay)
storage/logs/     simulated email/SMS/audit logs (created at runtime)
```

## Design patterns — what's used where, and why

| # | Pattern | Location | Why it's there |
|---|---------|----------|-----------------|
| 1 | **Singleton** | `src/Patterns/Singleton/Database.php` | One shared `PDO` connection per request instead of a fresh connection wherever a class happens to touch the database. |
| 2 | **Factory** | `src/Patterns/Factory/UserFactory.php` | Turns a `users` row (joined with `patients`/`doctors`) into the right domain object (`PatientUser`/`DoctorUser`/`AdminUser`) in one place, used by both login and the dashboards. |
| 3 | **Adapter** | `src/Patterns/Adapter/*` | Four fake "vendor SDKs" (`VendorSdk/*`) simulate bKash, Nagad, Rocket, and a legacy card processor — each with a genuinely different method signature. `CardAdapter`, `BkashAdapter`, `NagadAdapter`, `RocketAdapter` normalise them behind one `PaymentGatewayInterface::charge()`. |
| 4 | **Strategy** | `src/Patterns/Strategy/*` | `PaymentContext` picks the right `PaymentStrategyInterface` implementation (card/bKash/Nagad/Rocket) at runtime based on the form selection; each strategy validates its own payer-reference format, then delegates to its Adapter. |
| 5 | **Observer** | `src/Patterns/Observer/*` | `NotificationSubject` fans a notification out to `InAppNotificationObserver` (writes to the `notifications` table), `EmailNotificationObserver`, and `SmsNotificationObserver` (both simulated via `storage/logs/`). |
| 6 | **Decorator** | `src/Patterns/Decorator/*` | Wraps a plain `BaseNotification` with `TimestampedNotificationDecorator`, `UrgentNotificationDecorator` (rejections/cancellations), and `LoggingNotificationDecorator` (writes an audit line) — composed in `Services/NotificationService`, which is also where Observer and Decorator meet. |
| 7 | **Builder** | `src/Patterns/Builder/PrescriptionBuilder.php` | A prescription is one header row plus N medicine lines; the doctor's "write prescription" form adds medicines one at a time, so `forAppointment()->withNotes()->addMedicine()...->build()` maps directly onto that UI and commits everything in one transaction. |
| 8 | **Proxy** | `src/Patterns/Proxy/*` | `ConsultationAccessProxy` sits in front of `RealConsultationService` and refuses chat/signalling access unless the requester is a participant on an appointment that's actually `confirmed`/paid — enforced centrally so `ajax/chat.php` and `ajax/signaling.php` can't accidentally bypass it. |
| 9 | **Facade** | `src/Patterns/Facade/BookingFacade.php` | `bookAppointment()` is the one call `patient/book.php` makes; internally it checks doctor availability, creates the appointment, charges via the payment Strategy, opens a consultation room, and dispatches Observer/Decorator notifications. |

## Database — 14 tables

`users`, `specialties`, `patients`, `doctors`, `doctor_verifications`,
`appointments`, `consultations`, `messages`, `prescriptions`,
`prescription_items`, `payments`, `reviews`, `notifications`, `audit_logs`.
See `database/schema.sql` for full column definitions and foreign keys.

## Known scope trims

- **Video (WebRTC)**: `ajax/signaling.php` implements a real offer/answer/ICE
  relay (file-based, access-controlled by the same Proxy as chat), but there's
  no browser-side `RTCPeerConnection` wiring — the consultation page ships the
  text chat channel, which exercises the identical access-control path.
- **Reviews**: the `reviews` table and `doctors.rating_avg` exist and are read
  in doctor search results, but there's no UI to submit a review yet.
