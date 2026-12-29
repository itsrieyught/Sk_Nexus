# Architecture and backend

## Request flow

```text
Browser (Blade HTML + CSS + JavaScript)
   |  Authenticated HTTPS request + CSRF token
   v
routes/web.php
   |  auth + active + role middleware
   v
Controller -> validation / application logic
   v
Eloquent model -> MySQL
   |
   +--> private Laravel Storage disk (attachments)
   +--> audit log
   v
JSON response -> refreshed frontend views
```

The frontend does not store records in localStorage. The state endpoint loads authorized records into memory only. Browser requests rely on Laravel's session and CSRF middleware; actual access restrictions are enforced by the backend, not merely by hiding buttons.

## Database relationships

- User uploads many documents. A document optionally belongs to an activity.
- Activity may have documents, compliance requirements, attendance sessions and expenses.
- AttendanceSession has many AttendanceRecords.
- A ComplianceRequirement stores a JSON checklist, a submission date and an optional private proof.
- Activity stores a JSON checklist.
- User records audit actions and has per-requirement notification read records.
- Activity holds allocated budget; actual total expenses and balances are calculated from Expense records.

## Audit log

Each entry stores the user, their role at the time, section, record name, action, timestamp and, for edits, old and new values. Entries are append-only in the application: the `AuditLog` model refuses updates and deletes, and no route offers either. Anyone with direct database access can still change the table.

- Entries written before the detail migration keep their original text. Their section, record and role are empty, and they do not appear in document histories.
- Passwords are never stored; a password change is noted as "Changed" only.
- Document previews, failed sign-ins and expired sessions are not recorded.
- Browser-built CSV reports are recorded when the download is requested through the interface.

## Preliminary role matrix

All active authorized users can view workspace documents, activities, compliance, attendance, budget and general reports. Only the Chairperson can see account email addresses and the full audit log. Every active user can see the history of a document. The client should approve or refine this matrix before use with real data.

| Mutation | Chairperson | Secretary | Treasurer | Kagawad | Budget monitoring |
| --- | --- | --- | --- | --- | --- |
| Upload/edit document | Yes | Yes | Yes | Yes | Yes |
| Archive/restore document | Yes | Yes | No | No | No |
| Create/edit activities and activity budget | Yes | Yes | No | Yes | No |
| Edit compliance checklist | Yes | Yes | Yes | Yes | No |
| Record compliance submission | Yes | Yes | Yes | No | No |
| Manage attendance | Yes | Yes | No | Yes | No |
| Record expenses | Yes | No | Yes | No | Yes |
| Manage accounts | Yes | No | No | No | No |
| Update own profile | Yes | Yes | Yes | Yes | Yes |

## Endpoints

All paths below are prefixed with `/workspace`. POST endpoints accept form data or JSON as appropriate. File endpoints use multipart form data. Every non-GET request includes the session CSRF token.

| Method | Path | Controller |
| --- | --- | --- |
| GET | /state | WorkspaceController |
| GET | /audit-logs (Chairperson) | AuditLogController |
| GET | /audit-logs/export (Chairperson) | AuditLogController |
| POST | /exports | AuditLogController |
| GET | /documents/{document}/history | DocumentController |
| POST | /documents | DocumentController |
| POST | /documents/{document} | DocumentController |
| POST | /documents/{document}/archive | DocumentController |
| GET | /documents/{document}/download | DocumentController |
| GET | /documents/{document}/preview | DocumentController |
| POST | /activities | ActivityController |
| POST | /activities/{activity} | ActivityController |
| POST | /activities/{activity}/checklist | ActivityController |
| POST | /requirements | ComplianceController |
| POST | /requirements/{requirement} | ComplianceController |
| POST | /requirements/{requirement}/checklist | ComplianceController |
| POST | /requirements/{requirement}/submit | ComplianceController |
| GET | /requirements/{requirement}/proof | ComplianceController |
| POST | /attendance | AttendanceController |
| POST | /attendance/{session}/records | AttendanceController |
| POST | /attendance/{session}/records/{record} | AttendanceController |
| DELETE | /attendance/{session}/records/{record} | AttendanceController |
| POST | /expenses | BudgetController |
| POST | /expenses/{expense} | BudgetController |
| GET | /expenses/{expense}/receipt | BudgetController |
| POST | /users | AdminController |
| POST | /users/{user} | AdminController |
| POST | /profile | AdminController |
| POST | /notifications/{requirement}/read | AdminController |
| POST | /notifications/read-all | AdminController |

## Document viewer

`public/js/viewer.js` shows PDF, image, TXT, DOCX, XLSX and XLS files read-only, using files from the private preview endpoint. The libraries in `public/js/lib` are stored locally and loaded only when needed, so documents are never sent to an outside service. DOCX content is cleaned with DOMPurify and shown in a frame that cannot run scripts. Spreadsheets show up to 500 rows and 50 columns per sheet.

## HCI design choices

- Consistent emerald navigation and shared components.
- Responsive layouts with mobile navigation.
- Search, category/status filters and clear record metadata.
- Color plus text for statuses; not color alone.
- Validation feedback and confirmation dialogs.
- Archive and restore rather than permanent document deletion.
- User roles limit visible controls and the server enforces authorization.
