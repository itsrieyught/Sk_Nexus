# Test checklist

## Automated checks

Run these from the project folder after installing dependencies:

```powershell
node tests/frontend-smoke.cjs
vendor\bin\phpunit
```

The frontend smoke test checks the rendering of all 11 workspace screens with mocked records and client-side role visibility. The Laravel feature tests exercise access control, document upload/download, activity creation, duplicate attendance, and checklist validation. `DocumentViewerTest` covers viewable file types, missing files and viewer access. `AuditLogTest` covers audit entries, filtering, pagination, exports, immutability and access rules.

## Manual tests before demonstration

1. Login with your administrator account. Try a wrong password and verify the error.
2. Upload a fictional PDF or sample image. Click its name to open the viewer, then repeat with DOCX, XLSX, TXT and DOC files. Verify search, category filter, download, edit, archive, and restore.
3. Create an activity and assign the relevant officer. Add checklist items and update completion.
4. Create a compliance requirement, check each required item, then record a submission with a sample receipt file. Confirm an incomplete checklist is blocked.
5. Create an attendance session. Add two sample attendees. Try adding the same name again (must be rejected). Edit one attendance status.
6. Record an expense with a sample receipt. Confirm the allocated budget minus total expenses equals remaining funds.
7. Export a CSV report and open it in Excel.
8. Create a Secretary and a Kagawad test account; sign out and sign in as each. Confirm the user management page is not accessible. Try accessing a forbidden endpoint using a test client and verify a 403.
9. Deactivate a fictional account and check that login/access is denied.
10. Sign out. Confirm protected routes do not expose data to guests.
11. Use browser responsive mode to check navigation and forms at phone widths.
12. Restart Laravel and confirm saved database records and private attachments are retained.
