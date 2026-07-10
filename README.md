# SaaS LMS

A comprehensive Learning Management System (LMS) built with a multi-tenant SaaS architecture. This project provides a robust backend for managing live classes and educational resources efficiently.

## Features
* **User Authentication:** Secure login using Laravel Sanctum for API token-based authentication.
* **Live Class Management:** Ability to create, manage, and track live class schedules.
* **SaaS Ready:** Designed to handle multiple entities seamlessly.
* **RESTful API:** Clean and structured API endpoints for frontend integration.

##  Technologies
* **Framework:** Laravel 13.8
* **Authentication:** Laravel Sanctum
* **Database:** MySQL
* **Development Environment:** Docker-based setup
* **API Documentation:** RESTful standards

##  Installation Steps

Follow these steps to set up the project on your local machine:

1. **Clone the Repository:**
   ```bash
   git clone [https://github.com/parthokar90/saas-lms.git](https://github.com/parthokar90/saas-lms.git)
   cd saas-lms

2. Configure Environment:

```bash
cp .env.example .env

3. Install Dependencies:

```bash
composer install

4. Generate Application Key:
```bash
php artisan key:generate

5. Run Migrations:
```bash
php artisan migrate

6. Start the Application:
```bash
php artisan serve