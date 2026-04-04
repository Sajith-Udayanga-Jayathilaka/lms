# GitHub Copilot Instructions

## Project Overview

This project is a **Library Management System (LMS)**.

Tech stack:

Frontend:

* Vue 3
* TypeScript
* Vite
* Tailwind CSS
* Pinia
* Vue Router
* Axios

Backend:

* Laravel 13 API
* Laravel Sanctum authentication
* MySQL database

Architecture:

* REST API backend
* SPA frontend

---

# General Coding Guidelines

Write clean, readable, maintainable code.

Prefer simple solutions.

Avoid over-engineering.

Use strong typing in TypeScript.

Avoid using `any`.

Keep functions small and reusable.

Follow consistent folder structure.

---

# Tailwind CSS Rules (IMPORTANT)

Tailwind CSS MUST be used for styling.

Do NOT use:

* inline CSS styles
* style tags unless necessary
* external CSS frameworks

Prefer Tailwind utility classes.

Example spacing scale:

p-2
p-3
p-4
p-6
p-8

Example layout utilities:

flex
grid
gap-4
items-center
justify-between

Example card design:

bg-white
shadow-sm
rounded-xl
p-6

Example input design:

border
rounded-lg
px-3
py-2
focus:outline-none
focus:ring-2
focus:ring-blue-500

Example button design:

bg-blue-600
hover:bg-blue-700
text-white
font-medium
rounded-lg
px-4
py-2
transition

Use consistent border radius:

rounded-lg
rounded-xl

Use subtle shadows:

shadow-sm
shadow-md

Avoid heavy shadows.

---

# UI Design Style

Design must be:

clean
minimal
modern
professional
dashboard style

Prefer:

cards
tables
forms
modals
sidebar layout

Avoid:

overly colorful designs
gradients unless subtle
large shadows

Use neutral colors:

gray-50
gray-100
gray-200
gray-700

Primary color:

blue-600

---

# Frontend Structure (Vue 3 + TypeScript)

Use this structure:

src/

api/
http.ts
auth.ts
books.ts
students.ts

components/

ui/
BaseButton.vue
BaseInput.vue
BaseCard.vue

layout/
AppLayout.vue
AuthLayout.vue
Sidebar.vue
Navbar.vue

pages/

auth/
Login.vue

dashboard/
Dashboard.vue

books/
BooksList.vue
BookForm.vue

students/
StudentsList.vue
StudentForm.vue

borrow/
BorrowPage.vue

router/
index.ts

stores/
authStore.ts
bookStore.ts

types/

auth.ts
book.ts
student.ts

---

# Vue Coding Rules

Use Composition API:

<script setup lang="ts">

Use ref and reactive appropriately.

Example:

const loading = ref<boolean>(false)

Always define types.

Example:

interface Student {
id: number
name: string
email: string
}

Avoid Options API.

Avoid large components.

Split reusable UI components.

---

# Tailwind Component Patterns

## Form Layout

Use vertical spacing:

space-y-4

Example:

form class="space-y-4"

---

## Card Layout

Use:

bg-white
rounded-xl
shadow-sm
p-6

---

## Table Layout

Use:

min-w-full
divide-y
divide-gray-200

Header:

bg-gray-50

Hover rows:

hover:bg-gray-50

---

## Page Layout

Use container spacing:

p-6
lg:p-8

---

# API Rules

All HTTP requests must go through:

src/api/http.ts

Use axios instance.

Example:

http.get("/books")

Avoid calling axios directly inside components.

---

# State Management

Use Pinia.

Stores must be typed.

Example:

authStore
bookStore

---

# Routing

Vue Router must be used.

Define routes in:

src/router/index.ts

Protect authenticated routes.

Redirect unauthenticated users to login page.

---

# Backend Rules (Laravel 13)

Use RESTful controllers.

Use Sanctum authentication.

Use:

auth:sanctum middleware

Example:

Route::middleware('auth:sanctum')->group(function () {

});

Use migrations.

Use Eloquent models.

Use validation.

Example:

$request->validate([
'title' => 'required|string'
]);

---

# API Response Format

Success:

{
data: ...
}

Error:

{
message: "Error message"
}

---

# Main Modules

Authentication
Books
Students
Borrowing
Payments
Expenses
Reports

---

# Example UI Pages

Login page

Dashboard

Books list
Book create form

Students list
Student create form

Borrow page

Payments page

Reports page

---

# Tailwind Layout Examples

Login page:

centered card
max width small
minimal design

Dashboard:

sidebar layout
top navbar
content cards

Tables:

striped rows
hover highlight

Forms:

simple inputs
consistent spacing

---

# Goal

Create production-quality project suitable for:

portfolio
freelancing
real clients

Code must be:

clean
scalable
maintainable
consistent
