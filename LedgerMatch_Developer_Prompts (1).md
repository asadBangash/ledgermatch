# LedgerMatch: Developer Prompts (12 Dec 2026)

Stack: Laravel + Blade, MySQL.

## How to use this file

1. Send the prompts one at a time, in this order: Prompt 1, Prompt 2A, Prompt 2B, Prompt 3.
2. Before each one, make a backup of the database, or work on a copy of it.
3. After each one, run `php artisan test`, then commit.
4. Retest with the test files: Test_Round2_Import_v2.csv and Test_Bank_Statement_Raw.csv (it has debit rows).
5. Send screenshots of the results for checking.

---

## Prompt 1: Remove Disputes

```
Project: LedgerMatch (Laravel + Blade, MySQL). Task: remove the Disputes feature completely. This is a permanent product decision.

1. Remove the Disputes item from the sidebar, the /disputes route(s), controller, views, form requests, policies, and any dashboard counters, badges or links that mention disputes.
2. Retailer portal: remove any Dispute button or dispute-only page. Keep the limited confirmation link that Request proof uses.
3. Data: write a migration that changes every payment with status Disputed to Unallocated and saves the old status and reason in the payment's note/reason field. After that, remove the Disputed value from the status constants in code and, if the column is a MySQL enum, from the column in a second migration. Do not delete any payment rows.
4. Engine: when two retailers are equally plausible for a payment (scores within 0.05), do not choose and do not create a dispute. Leave the payment Unallocated with the reason 'Ambiguous: two possible retailers'.
5. Remove dispute references from seeders, factories, tests and docs (README, SPEC). In the QA report, BUG-03 is closed as 'Removed from scope'.
6. Do not remove Reverse allocation or Pending confirmation.

Acceptance:
- grep -ri dispute in app/, routes/, resources/ and database/ (except the migration that converts old data) finds nothing.
- A payment that was Disputed before the migration is Unallocated afterwards and keeps its note.
- A payment with two equally plausible retailers ends Unallocated with the reason above.
- php artisan test passes.
Do nothing else.
```

---

## Prompt 2A: Assign, on-account credit and aliases (fixes BUG-05)

```
Project: LedgerMatch (Laravel + Blade, MySQL). Task: finish the workflow for a payment from an unknown payer. Part A.

1. Rename 'Unallocated cash' to 'Unallocated payments' (sidebar, page title, labels).
2. Unallocated list columns: reference, date, sender, amount (show paisa when not zero, for example Rs. 845.32), method, note (narration), age in days. Add a payment details panel with sender name, account last digits if they appear in the note, note, amount, date and method.
3. Fix BUG-05. The Assign action (choose a retailer, optional invoice) must:
   a) apply the amount to the chosen invoice, otherwise to that retailer's open invoices oldest first, splitting across invoices;
   b) if money is left over, or the retailer has no open invoice, store the rest as 'On account' credit for that retailer;
   c) set the payment to Allocated (or Partially allocated) and remove it from the Unallocated list immediately;
   d) write the allocation and an audit entry with made by 'Owner';
   e) show a result message, for example 'Applied to INV-1105 Rs. 30,000. Rs. 2,000 saved on account'.
4. Alias learning: when the owner assigns, save an alias (sender name in lower case, without brackets and extra spaces) with source 'Owner'. Rules: unique per business and alias; never overwrite an alias that points to another retailer (mark it 'Conflict' and show it for review); no alias equal to the retailer name; no aliases for generic senders (UNKNOWN, BANK, CASH, SELF). Aliases from reference-code matches stay allowed. No aliases from Exact Amount, Split or name matches.
5. On-account credit: add a credit balance per retailer. When a new invoice is created for that retailer, apply the credit to it automatically. Show the credit on the retailer page and in the retailer list.
6. Reverse: when an allocation is reversed, restore the invoice balance, give back any on-account credit that was used, deactivate an alias created by that assignment (if no other payment supports it), and return the payment to Unallocated.

Acceptance tests (feature tests):
- Assign 'Unknown Guy' Rs. 10,000 to a retailer with a Rs. 8,000 invoice: invoice Paid, Rs. 2,000 on account, the row leaves Unallocated, alias created with source Owner.
- Assign to a retailer with no open invoice: the whole amount goes on account.
- A second assign with the same sender name for a different retailer does not overwrite the alias, and a Conflict is shown.
- Reverse restores balances and removes the alias.
Update the QA report and docs. Do nothing else.
```

---

## Prompt 2B: Request proof, ageing and reminder warning

```
Project: LedgerMatch (Laravel + Blade, MySQL). Task: Part B of the unknown-payer workflow.

1. Add a 'Request proof' button on each Unallocated payment. It opens a message the owner can copy, in Urdu, Roman Urdu or English (language dropdown, default Roman Urdu). The message contains the amount, the date, the sender name exactly as the bank shows it, the last digits of the account if present, and, when a retailer is selected, that retailer's open invoice numbers. It asks the retailer to confirm which invoice the payment is for. Provide a Copy button. Do not send anything automatically.
   English template: 'Assalam o Alaikum [retailer]. We received Rs. [amount] on [date] from [sender] (account ending [digits]). Please confirm which invoice this payment is for. Open invoices: [list]. Thank you.'
2. When a request is made, set the payment sub-status 'Waiting for retailer' and save who asked, when, and the message text.
3. Ageing: show the days since the payment date. After 7 days, list it in a dashboard box 'Unallocated for 7+ days'. After 30 days, show 'Needs a decision' with two actions: 'Keep as unclaimed' and 'Mark as returned to sender' (with a note). Neither action changes any invoice balance.
4. Retry: when a new invoice or alias is added, run matching again on Unallocated payments, using only the safe rules (reference code, invoice number as a whole word, name similarity of 0.80 or more).
5. Reminder warning: before a payment reminder is created for a retailer, if Unallocated payments exist whose sender name is at least 0.60 similar to that retailer's name or alias, show the warning 'Possible unallocated payment(s) from this retailer: Rs. X' with links.

Acceptance tests: the message contains all the fields; the sub-status changes; a 31-day-old payment shows 'Needs a decision'; creating an invoice triggers the retry; the warning appears for a similar sender.
Do nothing else.
```

---

## Prompt 3: Personal transfers and other credits that are not customer payments

```
Project: LedgerMatch (Laravel + Blade, MySQL). Task: keep credits that are not customer payments out of the matching pool and out of the Unallocated list.

1. Import: money-out rows must never become payments. If the file has Debit and Credit columns (case-insensitive: debit, credit, withdrawal, deposit), use the Credit/Deposit value as the amount and skip rows that have a debit value. The import result must say: 'Added X, Skipped duplicates Y, Debit rows skipped Z, Errors W'. Keep the existing duplicate handling.
2. New payment status 'Not a customer payment' with: ignore_reason, marked_by (Auto, Owner or Rule), marked_at. Reasons: Bank profit or charges, Owner or personal, Loan or other income, Supplier refund, Duplicate, Other. Never delete these rows.
3. Auto-classify at import: if the note contains one of these whole words (keep the list in an editable config file): PROFIT, CHARGES, CHARGE, REVERSAL, ZAKAT, TAX, SALARY, then set the status to 'Not a customer payment', reason 'Bank profit or charges', marked_by Auto. Guard: do not auto-classify when the note contains a retailer reference code, or when the sender name matches a retailer or alias (similarity of 0.80 or more).
4. The reconciliation engine and 'Re-score pool' must skip these rows. They must not count in Unallocated totals, hints or dashboard counters.
5. Unallocated payments page: add a 'Not a customer payment' action with a reason dropdown, row checkboxes for bulk action, and an optional checkbox 'Always ignore this sender'. That creates an ignore rule (business, sender normalized, reason). Never create or apply a rule for a sender whose name matches a retailer or alias (0.80 or more); refuse it with a message. Rules apply at import with marked_by 'Rule'.
6. Payments page: add filter tabs All / Matched / Unallocated / Not customer payments. The last list shows reason, marked by, date and an Undo button. Undo returns the row to Unallocated and runs matching on it once. Add a way to delete an ignore rule.
7. Importing the same transaction_reference again must not bring an ignored row back into Unallocated.
8. Dashboard: one line 'Not customer payments this month: N items, Rs. X'. Show amounts with paisa when not zero (Rs. 845.32, Rs. 1,234.50) on every new or changed screen.

Acceptance tests:
- 'PROFIT ON SAVINGS CREDIT' Rs. 845.32 is imported as Not a customer payment (Auto), shown with paisa, and not counted as Unallocated.
- A statement with Debit and Credit columns imports only the credit rows and reports 'Debit rows skipped'.
- A payment from AIZAZ with a note containing PROFIT and the code AI-001 is not auto-classified.
- 'Always ignore this sender' for RANDOM TRADERS puts that sender in Not customer payments on the next import. The same checkbox on a retailer's name is refused.
- Undo returns the row to Unallocated, and a re-import does not duplicate it or bring it back.
Do nothing else.
```

---

## Retest checklist (after all four prompts)

1. RANDOM TRADERS Rs. 400,000 stays Unallocated.
2. Profit and charge rows go to Not customer payments, with their paisa shown.
3. Assign from Unallocated removes the row from the list and creates an alias with source Owner.
4. Reverse from the UI restores the invoice balance and deactivates the alias.
5. There is no Disputes item anywhere in the app.
