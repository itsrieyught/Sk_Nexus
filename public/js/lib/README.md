# Document viewer libraries

Saved here so the viewer works offline and no document leaves the system. `viewer.js` loads each one only when it is needed.

| File | Library | Version | Used for |
| --- | --- | --- | --- |
| docx-preview.min.js | docx-preview | 0.4.1 | DOCX |
| jszip.min.js | JSZip | 3.10.2 | Needed by docx-preview |
| purify.min.js | DOMPurify | 3.5.2 | Cleaning converted DOCX content |
| xlsx.full.min.js | SheetJS CE | 0.20.3, from cdn.sheetjs.com (the npm copy is outdated) | XLSX and XLS |
| pdf.min.js, pdf.worker.min.js | PDF.js legacy build | 4.10.38, renamed from .mjs | PDF on phones and tablets |

Licences are in `licenses/`.
