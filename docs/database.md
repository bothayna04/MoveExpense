# Database setup and recovery

The uploaded archive contained two original SQL definitions:
- `database/messages_table.sql`
- `database/notifications_table.sql`

Both depend on the `users` table. The complete original schema was not included. The PHP source also references:

| Table | Purpose |
|---|---|
| `users` | Accounts, roles and reporting relationships |
| `demandes_frais` | Travel expense requests |
| `details_frais` | Individual expense lines |
| `categories_frais` | Expense categories |
| `historique_statuts` | Request status history |
| `messages` | Internal messaging |
| `notifications` | User notifications |

Recover the original schema from a private database backup, using schema-only export (no user records, password hashes, receipts or messages). Import the base schema first, then the supplied tables if needed. Do not publish a full database dump containing real records.
