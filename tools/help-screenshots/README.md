# Manual screenshots

Takes the pictures of the **Help & User Manual** from the real DormiBase pages, then adds the numbers and lines. The website does not need this folder to run.

## When to use it

After you change a page that appears in the manual.

## Steps

1. Install [Node.js](https://nodejs.org) and start MySQL in XAMPP.
2. Open Command Prompt in this folder and run:

```
npm install
node capture.js
node check.js
```

`capture.js` takes a few minutes. It prints a list of problems, or "0 problems".

If Google Chrome is not installed, also run `npx playwright install chromium` once.

## Good to know

- **Your real data is safe.** The script makes a temporary copy of the website with the fictional sample data, and deletes it at the end.
- **Only one role:** `node capture.js tenant`
- **Change a marker:** edit `shots-staff.js` or `shots-tenant.js`. The targets are in the same order as the notes in `includes/help/`.
- **Lines never cover words.** `annotate.js` finds an empty path for each line, measures the result, and reports a problem if something touches.
- `check.js` confirms that every picture has as many notes as numbers.
