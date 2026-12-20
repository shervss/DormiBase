# PDF user manuals

Makes the four PDF manuals in `docs/manuals/` from the **Help & User Manual** of the website. The words come from `includes/help/`, so the website and the PDFs always match. The website does not need this folder to run.

| File | For |
|---|---|
| `DormiBase_Administrator_User_Manual.pdf` | Administrators (Download PDF button) |
| `DormiBase_Caretaker_User_Manual.pdf` | Caretakers (Download PDF button) |
| `DormiBase_Tenant_User_Manual.pdf` | Tenants (Download PDF button) |
| `DormiBase_Complete_User_Manual.pdf` | Academic submission. Not downloadable from the website. |

## Make them again

Do this after you change the manual. Start MySQL in XAMPP, then open Command Prompt in the `tools` folder:

```
cd help-screenshots
npm install
node capture.js
node capture.js --print
node check.js
cd ..\help-manuals
node make-pdf.js
```

If only words changed, the last command is enough. It reports a problem if anything goes outside the page margins.

## Files

- `manual.php` writes the manual as one print page.
- `print.css` has the paper size, margins, fonts, and colors.
- `layout.js` puts the steps on A4 pages and fills in the page numbers.
- `make-pdf.js` saves the PDFs with Playwright.

`capture.js --print` takes the wide screenshots again in a narrower window, so their words are large enough on paper. They are in `docs/manuals/images/`. Small windows use the same pictures as the website.
