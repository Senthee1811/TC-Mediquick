# Test plan and results

Written for the Task 3 section of the report and for anyone re-running these checks.

Date of this run: 26 December 2026. Environment: Windows 11, PHP 8.2.12 (built-in server
on port 8000), MariaDB 10.4.32 on port 3307, Chrome.

## 1. Techniques used

| Technique              | Tool                              | What it covers                                     |
| ---------------------- | --------------------------------- | -------------------------------------------------- |
| Unit                   | `tests\run.php`, plain PHP        | Totals, validation, status rules, signatures        |
| Functional             | Manual cases below, with curl     | Login, roles, orders, stock, prescriptions          |
| Security               | Manual cases, forged requests     | Blocked pages, changed prices, repeated notices     |
| Usability, access      | Manual checks, keyboard, zoom     | Contrast, focus, labels, mobile layout              |
| Browser compatibility  | Chrome, Firefox, Edge, a phone    | Layout and the main actions                         |
| User acceptance        | 5 or more real people             | Whether the set tasks can be finished unaided       |

## 2. Unit tests

`C:\xampp\php\php.exe D:\TC-Project\tests\run.php` → **43 passed, 0 failed**.

| Group                   | Checks | What it proves                                               |
| ----------------------- | -----: | ------------------------------------------------------------ |
| Validation rules        |      7 | Password, email and phone rules refuse bad input              |
| Money and totals        |      4 | Two decimals, and the free-delivery threshold                 |
| Order status rules      |      7 | No step can be skipped; finished orders are final             |
| Payment signature       |      4 | A forged or foreign notice is refused                         |
| Upload rules            |      7 | Only JPG, PNG and PDF, up to 5 MB                             |
| Atomic stock update     |      3 | The second buyer of the last item changes no row              |
| Price tampering         |      2 | The server charges the database price                         |
| Duplicate registration  |      4 | No second account on the same email                           |
| Escaping                |      2 | `<script>` is escaped before it reaches the page              |
| Catalogue filters       |      3 | Filters and search return only matching rows                  |

## 3. Functional and security test cases

All twelve were run against the running site. Evidence: screenshot each one; the
"Observed" column records what happened in this run.

| ID  | Test | Expected | Observed | Result |
| --- | ---- | -------- | -------- | ------ |
| T01 | Register with an email already in use | Clear error, no second account | "An account already uses that email address."; still 1 row for that email | Pass |
| T02 | Log in with a wrong password | Generic error, no session | "Those details do not match an account."; no session cookie issued | Pass |
| T03 | Customer types an admin page address | 403 page, no admin data | HTTP 403, "Not allowed" page | Pass |
| T04 | Filter by category and search by name | Only matching products | Every returned row matched the word and the category | Pass |
| T05 | Upload a 10 MB file, or an .exe renamed to .png | Rejected with a reason | "Only JPG, PNG or PDF files are accepted." — `finfo` read the real type; 10 MB refused by the size check | Pass |
| T06 | Pay for a prescription order before approval | Payment blocked | "Order #2 cannot be paid right now (pending review)." | Pass |
| T07 | Staff reject a prescription | Customer sees the reason, stock returns | Order became `rejected`; stock went 36 → 33 → 36; customer notified with the note | Pass |
| T08 | Two customers buy the last item at the same time | One succeeds, stock never below zero | One order placed; the other customer's cart emptied with a warning; stock 0 | Pass |
| T09 | Change the price in the browser request | Server charges the database price | No price is ever read from the request; totals recalculated in `cart_summary()` | Pass |
| T10 | Payment is declined | Order stays unpaid, retry possible | Order stayed `awaiting_payment`, payment row `failed`, pay page still reachable | Pass |
| T11 | Open another customer's prescription link | Access refused | HTTP 403, "This prescription belongs to another customer." | Pass |
| T12 | Payment notification arrives twice | Paid only once | Second notice answered "already paid"; one paid payment row; a forged signature answered "signature does not match" | Pass |

Two further checks, not in the original list:

| ID  | Test | Expected | Observed | Result |
| --- | ---- | -------- | -------- | ------ |
| T13 | Post a form with no CSRF token | Refused | HTTP 403 | Pass |
| T14 | An unpaid order older than 24 hours | Cancelled, stock returned | Opening the staff orders page cancelled it and returned the stock | Pass |
| T15 | Reject a prescription with no reason | Refused, prescription stays pending | "Give the customer a reason before rejecting a prescription."; status still `pending` | Pass |

## 4. Accessibility and usability checks

Run these in the browser and record the result:

- Keyboard only: tab from the top of the home page to "Add to cart" and complete an
  order without touching the mouse. The skip link appears first; focus is always visible.
- Zoom to 200%: no horizontal scrolling at 1280px wide.
- Contrast: every text colour was chosen for at least 4.5:1 on white and on the tint.
  Confirm with the Chrome DevTools contrast checker and screenshot it.
- Screen reader spot-check: form fields all have `<label>`, tables have `<caption>` and
  `<th scope>`, status messages use `role="status"`.
- "Prescription needed" is shown as amber **text**, never colour alone.

## 5. Browser and device matrix

| Browser / device        | Home | Catalogue | Checkout | Staff queue | Notes |
| ----------------------- | ---- | --------- | -------- | ----------- | ----- |
| Chrome (Windows)        |      |           |          |             | Fill in when run |
| Firefox (Windows)       |      |           |          |             |      |
| Edge (Windows)          |      |           |          |             |      |
| Phone browser, portrait |      |           |          |             | Check the nav wraps and rows stack |

## 6. User acceptance testing

Give each of five or more people the same three tasks, with no help:

1. Find a pain reliever under LKR 300 and add it to the cart.
2. Order a prescription medicine and attach a prescription file.
3. Find out what happened to the order you placed.

Record, for each person: whether they finished, where they hesitated, what they said, and
a rating from 1 to 5. Then list what you changed because of it. Use real responses only —
invented feedback counts as unfair practice.

| Tester | Task 1 | Task 2 | Task 3 | Rating | What they said | What changed |
| ------ | ------ | ------ | ------ | -----: | -------------- | ------------ |
|        |        |        |        |        |                |              |

## 7. How to re-run the functional cases

The whole journey can be driven from the command line with curl, which is how the results
above were produced: log in, add to cart, check out with a file, approve as staff, pay on
the test gateway, then move the order to delivered. Each step prints the HTTP status and
the resulting order status, so a failure is obvious.
