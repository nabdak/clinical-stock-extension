# Clinical Stock Management Extension

## Project Overview

A Laravel-based clinical stock management extension designed to support the handling, tracking, reservation, and fulfilment of clinical supply requests across multiple inventory locations.

The extension provides an independent clinical inventory workflow that can operate alongside an existing Hospital Information System (HIS) or Enterprise Resource Planning (ERP) platform. Its architecture separates clinical request processing and stock management from the external system through an inventory integration adapter.

The primary objective is to help ensure that clinical departments receive requested medical items while maintaining accurate stock balances, recording inventory movements, and tracking outstanding quantities when available stock is insufficient.

## 1. Work Accomplished

### 1.1 Clinical Request Management

Implemented an authenticated REST API for managing clinical supply requests.

- Create clinical requests containing one or more requested inventory items.
- Associate requests with a warehouse or inventory location and requesting user.
- Retrieve paginated clinical requests.
- Retrieve individual requests with their associated items and requester information.
- Submit draft requests through a controlled status transition.
- Track request submission and fulfilment timestamps.
- Prevent invalid lifecycle transitions.

### 1.2 Multi-Location Inventory Management

Implemented an inventory data model that supports independent stock balances across multiple inventory locations, including general stores and sub-stores.

The inventory structure includes:

- **Inventories:** Represents individual inventory locations.
- **Inventory Items:** Represents the medical and clinical items being managed.
- **Inventory Stocks:** Maintains stock balances for each item at each location.
- **Inventory Transactions:** Maintains a record of inventory movements.

Stock quantities are tracked separately as:

- `quantity_on_hand`: Physical stock currently recorded at the location.
- `quantity_reserved`: Stock allocated to requests but not yet issued.

Available stock is calculated as:

`Available Quantity = Quantity On Hand - Quantity Reserved`

This separation allows the system to distinguish physical stock from stock already allocated to clinical requests.

### 1.3 Stock Availability and Reservation

Implemented stock availability checking and reservation as part of the clinical request workflow.

- Check stock availability for requested items.
- Reserve available quantities against submitted clinical requests.
- Maintain the physical on-hand balance during reservation.
- Track reserved quantities at both inventory and request-item levels.
- Preserve outstanding quantities when available stock cannot satisfy the full request.

**Insufficient stock does not automatically reject a clinical request.**

When available stock is insufficient, the system reserves the available quantity and exposes the outstanding amount through `shortage_quantity`. This allows the available items to proceed while the remaining quantity can be addressed through external procurement.

### 1.4 Clinical Request Fulfilment

Implemented fulfilment processing for reserved clinical quantities.

- Issue reserved quantities against clinical requests.
- Deduct issued quantities from physical stock.
- Release the corresponding reserved quantities.
- Record stock issue transactions linked to the clinical request.
- Track fulfilled quantities at the request-item level.
- Distinguish fully fulfilled requests from partially fulfilled requests.
- Prevent duplicate fulfilment from deducting stock more than once.

The workflow supports both:

- `fulfilled`: The request has been fulfilled.
- `partially_fulfilled`: Available quantities have been issued, but an outstanding shortage remains.

### 1.5 Inventory Transaction Traceability

Implemented an inventory transaction ledger to record stock movements.

Transactions provide a traceable record of inventory changes and associate fulfilment issues with the relevant clinical requests.

This provides a foundation for reviewing stock movements and reconciling clinical requests with inventory records.

## 2. Implemented API

The clinical request API exposes the following routes:

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/clinical-requests` | Create a clinical request |
| GET | `/api/clinical-requests` | List the authenticated user's requests |
| GET | `/api/clinical-requests/{id}` | Retrieve an individual request |
| POST | `/api/clinical-requests/{id}/submit` | Submit a draft request |
| POST | `/api/clinical-requests/{id}/reserve` | Reserve available stock |
| POST | `/api/clinical-requests/{id}/fulfill` | Fulfil reserved quantities |

All six routes are registered in Laravel's API routing configuration and protected by Laravel Sanctum authentication.

## 3. Validation and Data Integrity

The request validation layer enforces the following rules:

- A valid active warehouse or inventory location is required.
- At least one item must be included in a request.
- Requested inventory items must be active.
- Duplicate inventory item identifiers are not accepted within the same request.
- Requested quantities must be positive.
- Quantities support up to three decimal places.
- Client input is restricted to the permitted request-item fields.

The stock workflow uses database transactions and controlled stock updates to maintain consistency when processing reservations and fulfilments.

Stock records are maintained independently for each inventory location and inventory item.

## 4. Technical Architecture

The implementation follows a layered Laravel architecture:

| Layer | Responsibility |
|---|---|
| API Controllers | Receive and coordinate HTTP requests |
| Form Requests | Validate incoming clinical request data |
| Services | Implement clinical request and inventory business logic |
| Models | Represent clinical requests, request items, inventory locations, items, stock, and transactions |
| API Resources | Structure API responses |
| Integration Adapter | Separate external inventory integration from internal workflow logic |

### Main implementation components

- `ClinicalRequestController`
- `InventoryController`
- `StoreClinicalRequestRequest`
- `ClinicalRequestService`
- `InventoryService`
- `ClinicalRequest`
- `ClinicalRequestItem`
- `Inventory`
- `InventoryItem`
- `InventoryStock`
- `InventoryTransaction`
- `InventoryIntegrationInterface`
- `MockInventoryAdapter`

The integration adapter establishes a separation between the extension's internal inventory workflow and an external inventory system. The included mock adapter provides an integration abstraction; it should not be interpreted as evidence of an active connection to Arab Care's production environment.

## 5. Technology Stack

- **Backend:** PHP 8.5.13
- **Framework:** Laravel 13.45.0
- **Database:** MySQL
- **Authentication:** Laravel Sanctum
- **API Architecture:** REST
- **Frontend Build Tooling:** Vite
- **Dependency Management:** Composer and npm

MySQL is the database platform used for this implementation.

## 6. Verification and Testing

The implementation was verified through application testing, API workflow validation, and PHP syntax checks.

| Verification | Result |
|---|---|
| Focused clinical request workflow tests | 2 tests passed, 15 assertions |
| Complete PHPUnit test suite | 4 tests passed, 17 assertions |
| PHP syntax checks | Passed |
| API route registration | Six clinical request routes registered |
| Sanctum authentication | Verified |
| Insufficient-stock fulfilment scenario | Verified |
| Duplicate fulfilment protection | Verified |

### Insufficient-stock scenario

A manual workflow test confirmed that a request for 74 units could proceed when only 73 units were available.

The system:

- Reserved and issued 73 units.
- Recorded 1 unit as the outstanding shortage.
- Set the request status to `partially_fulfilled`.
- Updated on-hand and reserved quantities to `0.000`.
- Recorded one linked issue transaction.
- Rejected a duplicate fulfilment attempt with HTTP 422.

This demonstrates that insufficient stock does not prevent the available quantity from being provided and that the outstanding quantity remains identifiable.

## 7. Project Scope and Integration Boundary

This project implements an independent clinical stock management extension. It does not attempt to replace or reconstruct the existing Arab Care warehouse or ERP functionality.

The extension provides the clinical request and stock-processing layer, with an integration adapter boundary intended to separate internal business logic from external inventory-system communication.

The implementation delivered includes the clinical request lifecycle, multi-location inventory data model, stock availability, reservation, partial and full fulfilment, shortage tracking, and transaction traceability.

---

**Project:** Clinical Stock Management Extension
**Framework:** Laravel 13.45.0
**Database:** MySQL
**API Authentication