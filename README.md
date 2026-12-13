![MoveExpense — Travel Expense Management](assets/images/banner.svg)

# MoveExpense

A responsive web application for managing professional travel expenses, designed and developed by **Bothayna Akhdar-Idrissi**.

The application centralizes expense requests, approvals and reimbursement tracking through three role-based workspaces: employee, manager and administrator.

## Features

| Employee | Manager | Administrator |
|---|---|---|
| Submit and edit expense requests | Review team requests | Manage all requests and users |
| Attach supporting receipts | Approve or reject expenses | Configure expense categories |
| Track request history | Consult team history | Monitor activity and reimbursement |
| Internal messages and notifications | Internal messages and notifications | Audit, exports and internal messaging |

- Mileage estimation and expense calculations.
- Responsive dashboards and statistics.
- Status tracking from draft and submission through manager/admin validation to reimbursement.
- CSV and Excel-compatible reporting, plus printable output.
- Authentication, role-specific access checks and password hashing.
- Accessibility features and theme switching.

## Technology stack

PHP • MySQL • PDO • Bootstrap 5 • JavaScript • HTML5 • CSS3

The application also includes OpenStreetMap Nominatim address lookup and optional external QR-code generation.

## Architecture

```mermaid
flowchart TD
    E[Employee] --> A[PHP application]
    M[Manager] --> A
    D[Administrator] --> A
    A --> R[Role-based requests and approvals]
    A --> N[Notifications and messaging]
    A --> X[Dashboards and exports]
    R --> DB[(MySQL)]
    N --> DB
    X --> DB
```

## Repository structure

```text
admin/       Administrator interface
employe/     Employee interface
manager/     Manager interface
auth/        Login and logout
config/      Application and database configuration
includes/    Shared components and APIs
assets/      CSS, JavaScript and images
database/    Recovered SQL definitions
docs/        Database recovery notes
```

## Local setup

1. Install a PHP-capable local server (e.g. Apache with PHP and PDO MySQL) and MySQL.
2. Place the project in your local web root as `php-app`, or configure `MOVEEXPENSE_APP_URL` accordingly.
3. Recover the original database schema; only messaging and notification table definitions were supplied. See [database setup](docs/database.md).
4. Set the PHP process environment variables listed in `.env.example`. This is a reference file; PHP does not automatically load it. Use a dedicated MySQL user and a private password.
5. Configure writable receipt storage for test data as required by the application.
6. Open `http://localhost/php-app/` using a local test account created in the restored synthetic database.

## Portfolio snapshot

This is the recovered academic/personal application source, prepared for code review. The full database and live deployment were not provided. Fixed local connection settings were replaced with environment configuration, the default-password bulk-reset utility and diagnostic pages were excluded, external QR requests are disabled by default, and the standalone HTML documentation was omitted. A small entry point was added. The source has not undergone a full runtime or security audit; do not deploy it publicly with real employee data.

## Author

**Bothayna Akhdar-Idrissi** — Information Systems and Communication Engineering student, ENSA El Jadida.

[GitHub](https://github.com/bothayna04) · [LinkedIn](https://www.linkedin.com/in/bothayna-akhdar-idrissi-55992328a/)
