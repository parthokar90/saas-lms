# Enrollment System Design

## Core Strategy
To prevent overselling (race conditions) under high concurrency, we use **Atomic Database Updates**.

1. **Constraint:** A unique index on `(class_id, student_id)` in the `enrollments` table prevents double enrollment.
2. **Atomic Logic:** We perform an atomic increment:
   - `UPDATE live_classes SET current_enrollment_count = current_enrollment_count + 1 WHERE id = :id AND current_enrollment_count < max_seats`
   - Only if this query affects 1 row do we proceed to insert the enrollment record.
3. **Waitlist:** If the update query affects 0 rows, the class is full; the student is then routed to the `waitlist` table.

## Database Schema
- **live_classes**: Stores course details including `id`, `tenant_id` (creator ID), `title`, `start_time`, `duration`, `max_seats`, `price`, and `current_enrollment_count`.
- **enrollments**: Stores `id`, `class_id`, `student_id`, and `status` .
- **waitlist**: Stores `id`, `class_id`, `student_id`, and `position` .
--**Role** : Stores `id`, `name`,


