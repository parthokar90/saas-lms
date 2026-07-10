---

## 4. Layer-by-Layer Design

### 4.1 Rate Limiting (first line of defense)
Before anything hits business logic, apply per-user and per-class rate limits:

```php
RateLimiter::for('enroll', function (Request $request) {
    return Limit::perMinute(5)->by($request->user()->id . ':' . $request->route('classId'));
});
```

This stops button-mashing and bot traffic from overwhelming downstream systems.

### 4.2 Idempotency Layer
Every enroll request must carry an `Idempotency-Key` (client-generated UUID). Check Redis first:

```php
$key = "idem:enroll:{$idempotencyKey}";
if (!Redis::set($key, 1, 'EX', 120, 'NX')) {
    return response()->json(['message' => 'Duplicate request'], 409);
}
```

Prevents double-submits from network retries or double-clicks — critical at scale where a small % of duplicate traffic still means thousands of requests.

### 4.3 Redis Seat Counter (fast path — this is what makes it scale)
Instead of hitting MySQL for every seat check, maintain a Redis counter per class:

```php
$seatsLeft = Redis::eval(<<<LUA
    local current = tonumber(redis.call('GET', KEYS[1]))
    if current > 0 then
        redis.call('DECR', KEYS[1])
        return current
    else
        return -1
    end
LUA, 1, "class:{$classId}:seats");

if ($seatsLeft <= 0) {
    // route to waitlist
} else {
    // route to confirmed enrollment queue
}
```

**Why Lua script:** Redis executes it atomically as one operation — no race condition even with 100k simultaneous requests, since Redis is single-threaded per command execution.

Seat counter is initialized when class opens: `Redis::set("class:{$classId}:seats", $maxSeats)`.

### 4.4 Queue-Based Processing (ordered, safe DB writes)
Redis decides "yes/no" instantly, but actual DB write (source of truth) happens through a queue — this decouples user-facing latency from DB write throughput.

```php
class ConfirmEnrollmentJob implements ShouldQueue
{
    public $tries = 3;
    public $backoff = [2, 5, 10];

    public function handle()
    {
        DB::transaction(function () {
            $class = LiveClass::where('id', $this->classId)->lockForUpdate()->first();

            Enrollment::create([
                'class_id' => $this->classId,
                'student_id' => $this->studentId,
                'idempotency_key' => $this->idempotencyKey,
                'status' => 'confirmed',
            ]);

            $class->increment('current_enrollment_count');
        });

        broadcast(new EnrollmentConfirmed($this->studentId, $this->classId));
    }

    public function failed(Throwable $e)
    {
        // rollback Redis counter, notify user, log
        Redis::incr("class:{$this->classId}:seats");
    }
}
```

**Dedicated queue** (`enrollments`) with limited concurrency workers (e.g. 5-10 workers per class-heavy period) prevents DB connection pool exhaustion.

### 4.5 Waitlist + Auto-Promotion
When a confirmed student cancels, promote from waitlist automatically:

```php
class PromoteFromWaitlistJob implements ShouldQueue
{
    public function handle()
    {
        $next = Waitlist::where('class_id', $this->classId)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->lockForUpdate()
            ->first();

        if ($next) {
            $next->update(['status' => 'promoted']);
            Redis::incr("class:{$this->classId}:seats");
            ConfirmEnrollmentJob::dispatch($this->classId, $next->student_id);
        }
    }
}
```

### 4.6 Real-time Feedback (WebSocket / Broadcasting)
Since enrollment is async (202 Accepted first, confirmation later), use Laravel Broadcasting (Pusher/Soketi/Reverb) so frontend gets instant "confirmed" or "waitlisted" push instead of polling.

---

## 5. Scaling Considerations for Millions of Users

### 5.1 Database
- **Read replicas** for all read-heavy queries (class listings, dashboards) — writes only go to primary.
- **Connection pooling** (e.g. ProxySQL or PgBouncer equivalent) to avoid exhausting DB connections under queue worker load.
- **Partitioning `enrollments`** table by `class_id` range or by month (`created_at`) once table grows beyond tens of millions of rows.
- Avoid `SELECT *` — always select needed columns, keep indexes tight.

### 5.2 Redis
- Use **Redis Cluster** (not single instance) once traffic outgrows one node — shard by `class_id` hash.
- Set **TTL on seat counters** for classes that are cancelled/expired to avoid stale keys.

### 5.3 Queue
- Horizontal scale workers behind a supervisor (Laravel Horizon) with **auto-scaling based on queue depth**.
- Separate queue names per priority: `enrollments-high` (popular classes), `enrollments-default`.

### 5.4 Multi-Tenancy Isolation
- Every query scoped by `tenant_id` — use a global scope on models to prevent cross-tenant data leaks.
- Consider **separate Redis key prefixes per tenant** (`tenant:{id}:class:{id}:seats`) to avoid collision and allow per-tenant rate limits.

### 5.5 Monitoring & Alerting
- Track queue depth, job failure rate, Redis vs DB seat count drift (reconciliation job runs periodically to detect mismatches).
- Alert if `current_enrollment_count` (DB) and Redis counter diverge beyond a threshold — indicates a bug or dropped job.

### 5.6 Reconciliation Job (safety net)
Run every few minutes to catch drift between Redis and DB (e.g. from failed jobs):

```php
class ReconcileSeatCountJob implements ShouldQueue
{
    public function handle()
    {
        $class = LiveClass::find($this->classId);
        $actualCount = Enrollment::where('class_id', $this->classId)
            ->where('status', 'confirmed')
            ->count();

        $class->update(['current_enrollment_count' => $actualCount]);
        Redis::set("class:{$this->classId}:seats", $class->max_seats - $actualCount);
    }
}
```

---

## 6. Summary — Why This Scales

| Layer | Problem Solved | Scale Handled |
|---|---|---|
| Rate Limiter | Bot/spam traffic | Millions of requests filtered early |
| Idempotency (Redis) | Duplicate clicks/retries | No double processing |
| Redis Lua counter | Race condition on seat count | 100k+ concurrent checks, atomic |
| Queue (Horizon) | DB write bottleneck | Controlled, ordered DB writes |
| DB unique constraint | Final safety net | Guarantees no double enrollment even if above layers fail |
| Read replicas | Read-heavy dashboard/listing load | Millions of read requests |
| Reconciliation job | Data drift from failures | Self-healing consistency |

This design ensures **no overselling**, **no duplicate enrollment**, **instant user feedback**, and **horizontal scalability** — each layer is independently scalable without becoming a single point of failure.