# Bodhini redesign plan (Phase A inventory)

**Date:** 2026-12-14  
**Product:** Multi-tenant academy SaaS (preschool as one programme type + daycare + enrichment + tuition).  
**Related:** [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md), [`preschool-fork-plan.md`](preschool-fork-plan.md).

## Decisions (locked)

- Hard-delete true K–12-only modules; do not drop MySQL tables in Phase A.
- **Keep** gradebooks, exams, timetable (later: weekly/monthly batch schedule).
- **Keep** student + guardian portal; strip only K–12 portal areas.
- Pre-removal git tag: `pre-k12-removal` (after commit approval).

## KEEP

| Area | Notes |
|------|--------|
| Org / operating entity / campus (`School`) / subscription | SaaS tenancy |
| Invitations, notices, staff profiles, leave | Ops |
| Academic year / calendar / events | Scheduling shell |
| Students / enrollments / parents | People (pickups in Phase C) |
| Programmes + participations + sessions | Enrichment; expand in Phase B |
| Subjects / course offerings | Tuition subjects for now |
| Gradebooks, exams, timetable | Academy assessment + schedule |
| Fees / invoices / payments / ledger (legacy) | Until Phase D rewrite |
| Attendance (legacy register + event log / QR / scanner) | Programme attendance shipped |
| ID cards / credentials / print | Shipped |
| Health / incidents | Rename language in Phase C |
| Portal: overview, results, attendance, timetable, calendar, notices, invoices, documents shell, requests, programmes | Student + parent |
| Imports, roles, audit, feature settings | Platform |

## ADAPT

| Area | Direction |
|------|-----------|
| Timetable | Weekly/monthly batch schedules, not period bells |
| Gradebooks / exams | Levels / competitions for enrichment & tuition |
| Portal documents | No report-card/transcript downloads |
| Discipline feature label | Incidents / observations |
| `school_id` | Rename to campus in Phase J |

## REMOVE (Phase A hard delete)

| Module | Portal impact |
|--------|----------------|
| Boarding / dormitories / overnight leave | Remove `PortalArea::Boarding` |
| Library | Remove `PortalArea::Library` |
| Promotions | — |
| Graduation plans + graduate UI | Remove `PortalArea::Graduation` |
| Rankings | — |
| Report cards / transcripts | Strip portal downloads |
| Syllabus / curriculum library / lesson notes | Remove `PortalArea::Syllabi` |
| Feature flags | `Boarding`, `Library`, `GraduationPlans`, `Ranking` |
| Demo seeders for removed modules | As applicable |

## BUILD NEW (later phases A–J)

See [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md): programmes/batches, guardians/pickups, fee ledger, attendance settings, staff PWA, admissions, parent `/v1`, Autom8, campuses rename.

## Tenancy today

Organization → Operating entity → School (campus). Most ops tables use `school_id`; QR/attendance also use `organization_id`. Gaps: franchise roles, org-scoped bindings, entity-keyed fees — Phase J / D.

## Open questions

1. When to drop unused MySQL tables for removed modules?
2. Timetable reshape timing relative to Phase B batches?
