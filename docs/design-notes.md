# Design notes

Written for the Task 1b section of the report: the site map, the design direction, and
the reason behind each choice.

## Site map

| Area     | Pages |
| -------- | ----- |
| Public   | Home, Products, Product details, Health tips, About, Contact, Login, Register |
| Customer | Cart, Checkout, My orders, Order details, My prescriptions, Inquiries, Inquiry thread, Notifications, Profile |
| Staff    | Overview, Products and stock, Add/Edit product, Prescription queue, Orders, Order details, Inquiries, Inquiry thread |
| Admin    | All staff pages, plus Users, Roles and permissions, Categories |
| System   | 403, 404, 500 |

## The idea: the dispensing label

The memorable element is the printed dispensing label that a pharmacist sticks on a pack:
a bordered panel with the medicine name, what it is for, how to take it, and a warning
line. It appears on every product page and on every order page, and everything around it
stays quiet. It is worth defending in the report because it is **functional**, not
decorative: it puts dosage and safety in the place a customer already expects to find it.

## Colours

| Colour        | Hex       | Used for                           |
| ------------- | --------- | ---------------------------------- |
| Ink blue      | `#16324F` | Text, headings, the label border   |
| Leaf green    | `#1F7A4D` | Main buttons and links             |
| Bottle amber  | `#9A5B00` | Prescription-only products         |
| Alert red     | `#B3261E` | Errors and safety warnings         |
| Counter tint  | `#EEF4F0` | Section backgrounds                |
| White         | `#FFFFFF` | Page and label background          |

Every text colour clears 4.5:1 against both white and the tint. All six are CSS variables
in `public/assets/style.css`, so a change is one line.

## Type and layout

- **Noto Sans** throughout, named first in the stack. It has matching Sinhala and Tamil
  faces, which is what a later version would need. Size and weight carry the hierarchy; no
  second typeface.
- Body text never goes below 16px, buttons are at least 44px tall, and focus is always a
  visible 3px outline.
- Pages are left-aligned, and products are listed as **rows grouped by category**, like
  shelves, rather than a grid of identical cards.
- Movement only where something changes. The whole stylesheet is switched off for
  `prefers-reduced-motion`.

## Choices to justify in the report

| Choice | Reason |
| ------ | ------ |
| The dispensing label panel | Familiar from real packs; puts dosage and warnings in one place rather than scattered down the page |
| Amber "Prescription needed" tag with words | Visible before the customer commits, and it does not rely on colour alone |
| Search first on the home page, beside "Upload a prescription" | Most visitors arrive knowing the medicine name, or holding a prescription |
| Product rows, not a card grid | Names, strengths and prices line up, so they can be compared down the column |
| A status timeline on every order | The customer sees the next step without telephoning the pharmacy |
| 16px body text, large targets, visible focus | Older customers, phone users and keyboard users are a real part of a pharmacy's trade |
| Rejections always carry a written reason | A refusal with no reason generates a phone call and destroys trust |

## What to wireframe in Figma

Desktop and mobile for: Home, Products, Product details, Checkout with upload, Order
details, Prescription queue, Admin users. The built pages follow these layouts, so
screenshots can sit beside the wireframes in the report.

## Still to do for Task 1a and 1b

- Visit Healthnet, Kapruka's pharmacy section and Harcourts Pharmacy, take dated
  screenshots, and score each on the same criteria: navigation, search, prescription
  steps, safety information, trust signals, mobile layout, accessibility, checkout, speed.
- End that comparison with a table of what MediQuick adopts, improves and avoids, so each
  design decision above can point back to something observed.
