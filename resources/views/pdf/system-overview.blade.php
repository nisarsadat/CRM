@php
    $pdfLocale = 'en';
    include resource_path('views/pdf/typeface.php');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CRM system brief</title>
    <style>
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfRegular }}') format('truetype'); font-weight: 400; }
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfBold }}') format('truetype'); font-weight: 700; }
        @page { margin: 22mm 18mm 20mm; }
        html, body { background: #fff; color: #18181b; color-scheme: light; font-family: '{{ $pdfFamily }}', DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.45; }
        h1 { font-size: 22px; margin: 0 0 4px; letter-spacing: -0.3px; }
        h2 { font-size: 13px; margin: 16px 0 6px; padding-top: 8px; border-top: 1px solid #e4e4e7; page-break-after: avoid; }
        p { margin: 0 0 8px; }
        .kicker { font-size: 10px; letter-spacing: 0.12em; text-transform: uppercase; color: #71717a; margin-bottom: 8px; }
        .meta { color: #52525b; font-size: 10px; margin-bottom: 14px; }
        ol { margin: 0 0 8px; padding-left: 18px; }
        li { margin: 0 0 5px; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0 8px; }
        th, td { border-bottom: 1px solid #e4e4e7; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { font-size: 10px; color: #3f3f46; background: #fafafa; }
        .note { background: #fafafa; border: 1px solid #e4e4e7; padding: 8px 10px; margin: 8px 0; }
        .footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 9px; color: #71717a; }
    </style>
</head>
<body>
    <div class="footer">CRM and subscription management · leadership brief · 30 November 2026</div>

    <p class="kicker">Leadership brief</p>
    <h1>What the CRM does, and how it does it</h1>
    <p class="meta">Prepared 30 November 2026 · For review of the customer and subscription system</p>

    <p>This system is the office record for customers, their subscription plans, invoices, and payments. Staff use it in a web browser. The records stay in the organization’s private database. Amounts are kept in US dollars.</p>
    <p>It is built for two kinds of customer: an individual person, and a company. A subscription can be monthly, quarterly, or yearly. When a period ends, the history remains. The system does not switch off external software by itself.</p>

    <h2>1. Who uses it</h2>
    <p>Every person signs in with their own account. An inactive account cannot sign in. Each account has a role, and the role decides which screens and actions are available.</p>
    <p>The administrator can do everything: customers, billing, reports, staff accounts, company settings, and backups. The standard employee role is for daily work: register and update customers, open subscriptions, renew or change a plan, create invoices, record payments, and read reports and reminders. Actions that change the books after the fact — voiding a receipt, cancelling an invoice, issuing a credit, changing roles, changing company settings, or restoring a backup — are separate permissions and are not part of that standard employee role.</p>
    <p>The administrator can create more roles and turn individual permissions on or off. The screen a person sees always matches the permissions on their account.</p>

    <h2>2. How a customer moves through the system</h2>
    <ol>
        <li><strong>Register the customer.</strong> Staff enter the name, whether the customer is an individual or a company, phone, email, city, and address. The system assigns a customer number such as CUS-2026-000001. A photo and supporting documents can be stored on the customer file. Archiving a customer removes them from the working lists and keeps their history.</li>
        <li><strong>Choose a plan and open a subscription.</strong> The catalog has three plans: Normal, Business, and Enterprise. Each plan has a monthly, quarterly, and yearly price. Staff pick the customer, the plan, the duration, and the start date. The end date is the day before the same date in the following period, so a monthly subscription that starts on 19 November ends on 18 December. A discount can be applied. The price used on that subscription is stored with it.</li>
        <li><strong>Issue the invoice.</strong> Opening a subscription can create the invoice at the same time. Staff can also write an invoice by hand. A draft can still be edited. Once the invoice is issued, its lines stay as issued. The invoice receives a number such as INV-2026-000001, a due date, and the customer’s name and address as they were at that moment. It can be printed or downloaded as an A4 PDF.</li>
        <li><strong>Record the money received.</strong> A payment creates a receipt such as RCPT-2026-000001. The method is cash, bank transfer, card, or another method the office has added. The amount is applied to the invoice. The invoice then shows paid, partially paid, or still outstanding. The same reference number cannot be entered twice on the same invoice.</li>
        <li><strong>Renew, upgrade, downgrade, or cancel.</strong> A renewal or plan change keeps the earlier subscription and opens the next one. If the new period starts before the old one ends, the old end date is shortened so the two periods do not overlap, and the original end date is kept. A cancellation stores the reason and the person who cancelled it. The earlier plan, the price at that time, and the dates remain available on the customer report.</li>
    </ol>

    <h2>3. How the money is counted</h2>
    <p>The system keeps three different figures, and reports do not mix them:</p>
    <table>
        <thead>
            <tr><th style="width: 28%">Figure</th><th>What it means</th></tr>
        </thead>
        <tbody>
            <tr><td>Invoiced</td><td>The total of issued invoices. This is what the office billed.</td></tr>
            <tr><td>Collected</td><td>Completed payments only. This is money actually received. A voided receipt is not collected.</td></tr>
            <tr><td>Outstanding</td><td>The unpaid balance on open invoices. A partial payment reduces this balance and does not mark the invoice paid.</td></tr>
        </tbody>
    </table>
    <p>Every amount is stored to the cent. Totals are summed from those stored amounts, so a report does not round itself into a different figure than the invoices.</p>
    <p>If an issued invoice must be reduced, staff record a credit with a reason. The original invoice lines stay. The credit lowers the balance. If a receipt was entered in error, staff void it with a reason. The receipt stays on file, the money is removed from the invoice, and the invoice balance is calculated again.</p>
    <p>An invoice can be split into installments. Each installment has its own due date and its own paid amount. The installment list shows what is coming due in the next 14 days and what is already late.</p>

    <div class="note">
        <strong>Expiry and access.</strong> When a subscription or an invoice passes its date, the status becomes expired or overdue and the staff are reminded. The customer’s software access flag is left as it is. Access changes only when a person with permission turns it on or off. An overdue invoice does not, by itself, suspend that access.
    </div>

    <h2>4. Plans and the price that applied at the time</h2>
    <p>The installed starting prices, in US dollars, are:</p>
    <table>
        <thead>
            <tr><th>Plan</th><th>Monthly</th><th>Quarterly</th><th>Yearly</th><th>Intended for</th></tr>
        </thead>
        <tbody>
            <tr><td>Normal</td><td>$29.00</td><td>$79.00</td><td>$290.00</td><td>Individuals and small offices</td></tr>
            <tr><td>Business</td><td>$99.00</td><td>$269.00</td><td>$990.00</td><td>Growing teams</td></tr>
            <tr><td>Enterprise</td><td>$199.00</td><td>$549.00</td><td>$1,990.00</td><td>Organizations that need the full package</td></tr>
        </tbody>
    </table>
    <p>These prices can be changed on the Plans screen. A change does not rewrite old subscriptions. Each subscription keeps the list price, the discounted price, and the total that were agreed when it was opened. On the customer report, clicking a customer opens that history, including the earlier plan and the price at that time.</p>
    <p>A subscription’s status is calculated from its dates: pending before the start date, active during the period, expiring soon during the last 30 days (this window can be changed in settings), expired after the end date, or cancelled when staff cancel it. “Active” on the dashboard means the customer has a subscription covering today, including those already inside the expiring window. The expiring card is the stricter count: covering today, and ending inside that window, with no longer subscription beside it.</p>

    <h2>5. What each area of the system is for</h2>
    <table>
        <thead>
            <tr><th style="width: 28%">Area</th><th>What a reviewer will find</th></tr>
        </thead>
        <tbody>
            <tr><td>Dashboard</td><td>Customer counts, collected revenue in total, this month, and this year, outstanding balance, paid, unpaid, and partial invoices, and installments due within 14 days. Charts show collected revenue, customers by plan, and new customers. Each statistic opens the matching list with the same filter already applied.</td></tr>
            <tr><td>Customers</td><td>The register of people and companies, their current subscription, documents, and balance.</td></tr>
            <tr><td>Plans</td><td>The three plans, their features, and the current price for each duration. Older prices remain on record.</td></tr>
            <tr><td>Subscriptions</td><td>Every period, with start, end, remaining days, status, and price. A calendar shows when subscriptions end. Renewals, upgrades, downgrades, and cancellations are recorded here.</td></tr>
            <tr><td>Invoices</td><td>Drafts, issued invoices, credits, cancellations, print, and PDF. Issued invoices are not edited in place.</td></tr>
            <tr><td>Payments</td><td>Receipts, the method, the invoice they paid, and voids.</td></tr>
            <tr><td>Installments</td><td>The schedule of future and overdue parts of an invoice.</td></tr>
            <tr><td>Reports</td><td>Filtered lists and exports. See the next section.</td></tr>
            <tr><td>Notifications</td><td>Reminders for the signed-in user. Each reminder is created once for the same situation, so the list does not fill with duplicates.</td></tr>
            <tr><td>Users and roles</td><td>Staff accounts and the permissions on each role.</td></tr>
            <tr><td>Activity</td><td>A log of business actions, and a separate history of sign-ins.</td></tr>
            <tr><td>Settings</td><td>Company name, logo, signature, address, invoice wording, due days, number prefixes, the expiring window, reminder days, payment methods, and whether a nightly backup runs.</td></tr>
            <tr><td>Backups</td><td>A copy of the database. Restoring a copy replaces the current database and asks for the database name as confirmation.</td></tr>
        </tbody>
    </table>
    <p>A search box finds customers, invoices, and receipts by name or number.</p>

    <h2>6. Reports a reviewer can open</h2>
    <p>Reports can be limited by date, plan, customer, status, or employee, and can be downloaded as CSV, Excel, or PDF. The customer report lists every current customer with phone, city, plan, duration, start, expiration, remaining days, status, and outstanding balance. Clicking the row shows every plan that customer has had, the kind of change, and the price charged at the time.</p>
    <p>The other reports are: active customers, expired customers, subscriptions expiring soon, new customers, customers by plan, individual and corporate customers, collected revenue, revenue by plan, revenue by customer, invoices, partial payments, outstanding balances, installments, overdue payments, subscription renewals, customer retention, and employee activity.</p>

    <h2>7. What the system does by itself</h2>
    <p>Three jobs run on a schedule once the server is set to run the scheduler every minute:</p>
    <ol>
        <li><strong>00:10 — billing status.</strong> Subscription, invoice, and installment statuses are brought in line with today’s date. This updates the label. It does not delete a record and it does not turn software access off.</li>
        <li><strong>00:20 — reminders.</strong> Staff who are allowed to see them receive a notice when a subscription is 30, 15, 7, 3, or 1 day from ending, when it has expired, when an invoice is overdue, and when an installment is coming due. The day counts can be changed in settings.</li>
        <li><strong>Backup time — database copy.</strong> This runs only if backups are switched on in settings. The default time is 02:00. The file is a private SQL copy of the database, not a public download.</li>
    </ol>

    <h2>8. Languages and printed documents</h2>
    <p>The screens are available in English, Dari, and Pashto. Dari and Pashto use a right-to-left layout and an Arabic-script typeface that includes Pashto letters. Each person can keep their own language. Invoices, receipts, and report PDFs follow that language as well, so a Dari user prints a Dari invoice and an English user prints an English one. Phone numbers stay in left-to-right order inside the right-to-left layout.</p>

    <h2>9. How a reviewer can check that it is doing this</h2>
    <ol>
        <li>Open the dashboard and compare a card with the list it opens. The customer, invoice, payment, or installment count on the card is the same filter as that list.</li>
        <li>Open one customer who has been renewed or upgraded. The customer report row shows remaining days. Clicking the row shows the older plan and the price stored at that time, separate from today’s catalog price.</li>
        <li>Open an issued invoice. Confirm the total, the amount paid, and the balance. A completed payment increases collected revenue and reduces outstanding. A void does the reverse and leaves the receipt visible with a reason.</li>
        <li>Open Activity and the login history to see who changed a record and who signed in.</li>
        <li>Sign in as an employee and confirm that settings, backups, user management, and void or cancel actions are absent unless that person was given those permissions.</li>
    </ol>

    <h2>10. What this brief does not include</h2>
    <p>This document describes the working system. It does not include passwords, server addresses, or the contents of the live customer database. Account details are issued by the administrator and are not printed here.</p>
</body>
</html>
