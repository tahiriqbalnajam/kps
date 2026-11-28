<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #e2e8f0; padding: 2rem; }
        .container { max-width: 1100px; margin: 0 auto; }
        h1 { font-size: 1.5rem; color: #38bdf8; margin-bottom: 0.25rem; }
        .subtitle { color: #64748b; font-size: 0.85rem; margin-bottom: 2rem; }
        .header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .logout { color: #f87171; font-size: 0.85rem; text-decoration: none; padding: 0.4rem 1rem; border: 1px solid #7f1d1d; border-radius: 6px; }
        .logout:hover { background: #7f1d1d22; }
        .card { background: #1e293b; border-radius: 12px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.25); }
        .card h2 { font-size: 1.1rem; color: #94a3b8; margin-bottom: 1rem; }
        textarea { width: 100%; padding: 1rem; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #e2e8f0; font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.9rem; resize: vertical; min-height: 100px; }
        textarea:focus { outline: none; border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56,189,248,0.15); }
        .btn-row { display: flex; gap: 1rem; margin-top: 1rem; }
        .btn { padding: 0.65rem 1.5rem; border-radius: 8px; border: none; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
        .btn-execute { background: #dc2626; color: #fff; }
        .btn-execute:hover { background: #b91c1c; }
        .btn-dryrun { background: transparent; border: 1px solid #334155; color: #94a3b8; }
        .btn-dryrun:hover { background: #1e293b; border-color: #475569; }
        .warning { background: #451a03; color: #fdba74; padding: 0.75rem 1rem; border-radius: 8px; margin-top: 1rem; font-size: 0.85rem; }

        /* Results */
        .results { margin-top: 1.5rem; }
        .results h3 { margin-bottom: 0.75rem; color: #94a3b8; font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.6rem 0.75rem; text-align: left; border-bottom: 1px solid #1e293b; font-size: 0.85rem; }
        th { color: #64748b; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; }
        tr:hover td { background: rgba(30,41,59,0.5); }
        .badge { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; }
        .badge-success { background: #064e3b; color: #6ee7b7; }
        .badge-error { background: #7f1d1d; color: #fca5a5; }
        .badge-dry { background: #1e3a5f; color: #93c5fd; }

        .counts { font-size: 0.85rem; color: #64748b; margin-bottom: 0.5rem; }
        .toggle-btn { padding: 0.3rem 0.8rem; border-radius: 6px; border: none; font-size: 0.75rem; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-activate { background: #065f46; color: #6ee7b7; }
        .btn-activate:hover { background: #047857; }
        .btn-deactivate { background: #7f1d1d; color: #fca5a5; }
        .btn-deactivate:hover { background: #991b1b; }
        .badge-active { background: #064e3b; color: #6ee7b7; }
        .badge-inactive { background: #451a03; color: #fdba74; }
        .badge-unlimited { background: #1e3a5f; color: #93c5fd; }
        .badge-grace { background: #451a03; color: #fdba74; }
        .badge-expired { background: #7f1d1d; color: #fca5a5; }
        .muted { color: #64748b; font-size: 0.75rem; }
        .flash { background: #064e3b; color: #6ee7b7; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.85rem; }
        .flash-error { background: #7f1d1d; color: #fca5a5; }
        .actions { display: flex; gap: 0.35rem; flex-wrap: wrap; align-items: center; }
        .actions form { display: inline; }
        .btn-small { background: #334155; color: #e2e8f0; }
        .btn-small:hover { background: #475569; }
        .sub-edit td { background: #0f172a; }
        .sub-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; align-items: end; padding: 0.5rem 0; }
        .sub-form label { display: block; font-size: 0.7rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem; }
        .sub-form input { width: 100%; padding: 0.45rem 0.6rem; border-radius: 6px; border: 1px solid #334155; background: #1e293b; color: #e2e8f0; font-size: 0.85rem; color-scheme: dark; }
        .filters { display: flex; gap: 0.5rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .filters a { color: #94a3b8; font-size: 0.8rem; text-decoration: none; padding: 0.3rem 0.8rem; border: 1px solid #334155; border-radius: 999px; }
        .filters a.on { background: #38bdf8; color: #0f172a; border-color: #38bdf8; }
        .tabs { display: flex; gap: 0.25rem; border-bottom: 1px solid #334155; margin-bottom: 1.5rem; }
        .tab { background: none; border: none; border-bottom: 2px solid transparent; color: #94a3b8; padding: 0.7rem 1.2rem; font-size: 0.95rem; font-weight: 600; cursor: pointer; margin-bottom: -1px; }
        .tab:hover { color: #e2e8f0; }
        .tab.on { color: #38bdf8; border-bottom-color: #38bdf8; }
        .details { margin-top: 0.35rem; padding-left: 1rem; color: #94a3b8; font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.75rem; }
        .details li { margin-bottom: 0.15rem; word-break: break-all; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-row">
            <div>
                <h1>Super Admin</h1>
                <p class="subtitle">School subscriptions and SQL across all school databases</p>
            </div>
            <a href="{{ route('super.logout') }}" class="logout" onclick="return confirm('Leave super admin?')">Logout</a>
        </div>

        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash flash-error">{{ $errors->first() }}</div>
        @endif

        @php
            $activeTab = $tab ?? (request('tab') === 'sql' ? 'sql' : 'subscriptions');
        @endphp
        <div class="tabs">
            <button type="button" class="tab {{ $activeTab === 'subscriptions' ? 'on' : '' }}" data-tab="subscriptions">Subscriptions</button>
            <button type="button" class="tab {{ $activeTab === 'sql' ? 'on' : '' }}" data-tab="sql">SQL Query</button>
        </div>

        <section id="tab-subscriptions" @if($activeTab !== 'subscriptions') hidden @endif>
        @php
            $subs = $databases->mapWithKeys(fn ($d) => [$d->id => \App\Support\SchoolSubscription::fromRow($d)]);
            $counts = $subs->countBy(fn ($s) => $s->status());
            $filter = request('status');
            $soon = $subs->filter(fn ($s) => $s->status() === 'active' && $s->daysLeft() <= 30)->count();
        @endphp

        <div class="card">
            <h2>Schools &amp; subscriptions ({{ $databases->count() }})</h2>
            <div class="filters">
                <a href="{{ route('super') }}" class="{{ !$filter ? 'on' : '' }}">All</a>
                <a href="{{ route('super', ['status' => 'active']) }}" class="{{ $filter === 'active' ? 'on' : '' }}">Active ({{ $counts['active'] ?? 0 }})</a>
                <a href="{{ route('super', ['status' => 'soon']) }}" class="{{ $filter === 'soon' ? 'on' : '' }}">Expiring in 30 days ({{ $soon }})</a>
                <a href="{{ route('super', ['status' => 'grace']) }}" class="{{ $filter === 'grace' ? 'on' : '' }}">Grace ({{ $counts['grace'] ?? 0 }})</a>
                <a href="{{ route('super', ['status' => 'expired']) }}" class="{{ $filter === 'expired' ? 'on' : '' }}">Expired ({{ $counts['expired'] ?? 0 }})</a>
                <a href="{{ route('super', ['status' => 'unlimited']) }}" class="{{ $filter === 'unlimited' ? 'on' : '' }}">No expiry ({{ $counts['unlimited'] ?? 0 }})</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>School</th>
                        <th>Database</th>
                        <th>Plan</th>
                        <th>Expires</th>
                        <th>Subscription</th>
                        <th>Active flag</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($databases as $db)
                        @php
                            $sub = $subs[$db->id];
                            $st = $sub->status();
                            $days = $sub->daysLeft();
                            $skip = $filter === 'soon' ? !($st === 'active' && $days <= 30) : ($filter && $filter !== $st);
                        @endphp
                        @continue($skip)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $db->subdomain }}</td>
                            <td style="font-family: monospace; font-size: 0.8rem;">{{ $db->db }}</td>
                            <td>{{ $db->plan ?? '—' }}</td>
                            <td>
                                @if ($sub->endsAt)
                                    {{ $sub->endsAt->format('d M Y') }}
                                    <div class="muted">
                                        @if ($days >= 0) {{ $days }} day{{ $days === 1 ? '' : 's' }} left
                                        @else {{ abs($days) }} day{{ $days === -1 ? '' : 's' }} ago @endif
                                    </div>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                @switch($st)
                                    @case('active') <span class="badge badge-active">Active</span> @break
                                    @case('grace') <span class="badge badge-grace">Grace until {{ $sub->lockDate()->format('d M') }}</span> @break
                                    @case('expired') <span class="badge badge-expired">Expired (blocked)</span> @break
                                    @default <span class="badge badge-unlimited">No expiry</span>
                                @endswitch
                            </td>
                            <td>
                                <a href="{{ route('super.toggle', $db->id) }}"
                                   class="toggle-btn {{ $db->is_active ? 'btn-deactivate' : 'btn-activate' }}"
                                   title="Toggles the is_active flag">
                                    {{ $db->is_active ? 'Active' : 'Inactive' }}
                                </a>
                            </td>
                            <td>
                                <div class="actions">
                                    @foreach ([1 => '+1 mo', 12 => '+1 yr'] as $m => $label)
                                        <form method="POST" action="{{ route('super.subscription.extend', $db->id) }}">
                                            @csrf
                                            <input type="hidden" name="months" value="{{ $m }}">
                                            <button type="submit" class="toggle-btn btn-activate">{{ $label }}</button>
                                        </form>
                                    @endforeach
                                    <button type="button" class="toggle-btn btn-small"
                                            onclick="var r = document.getElementById('sub-edit-{{ $db->id }}'); r.hidden = !r.hidden;">Edit</button>
                                </div>
                            </td>
                        </tr>
                        <tr class="sub-edit" id="sub-edit-{{ $db->id }}" hidden>
                            <td colspan="8">
                                <form method="POST" action="{{ route('super.subscription', $db->id) }}" class="sub-form">
                                    @csrf
                                    <div><label>Plan</label><input type="text" name="plan" maxlength="50" value="{{ $db->plan ?? '' }}" placeholder="e.g. Basic, Yearly"></div>
                                    <div><label>Start date</label><input type="date" name="subscription_starts_at" value="{{ $db->subscription_starts_at ?? '' }}"></div>
                                    <div><label>Expiry date (empty = no expiry)</label><input type="date" name="subscription_ends_at" value="{{ $db->subscription_ends_at ?? '' }}"></div>
                                    <div><label>Grace days</label><input type="number" name="grace_days" min="0" max="365" value="{{ $db->grace_days ?? 7 }}"></div>
                                    <div style="grid-column: span 2;"><label>Notes</label><input type="text" name="subscription_notes" maxlength="255" value="{{ $db->subscription_notes ?? '' }}" placeholder="e.g. Paid by bank transfer, invoice #123"></div>
                                    <div><button type="submit" class="btn btn-execute" style="background:#0284c7;">Save</button></div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        </section>

        <section id="tab-sql" @if($activeTab !== 'sql') hidden @endif>
        <div class="card">
            <h2>SQL Query (runs on every school database)</h2>
            @if (!empty($sqlError))
                <div class="flash flash-error">{{ $sqlError }}</div>
            @endif
            <form method="POST" action="{{ route('super.run') }}" id="sql-form">
                @csrf
                <input type="hidden" name="query_b64" id="query_b64">
                <input type="hidden" name="dry_run" id="dry_run" value="0">
                <textarea id="sql-query" placeholder="e.g. ALTER TABLE students ADD COLUMN new_field VARCHAR(191) NULL;" required>{{ $query ?? '' }}</textarea>
                <div class="btn-row">
                    <button type="submit" data-dry="1" class="btn btn-dryrun">Dry Run (check only)</button>
                    <button type="submit" data-dry="0" class="btn btn-execute">Execute on All Databases</button>
                </div>
            </form>
            <div class="warning">
                <strong>Dry run</strong> connects to every school database and checks SELECT/UPDATE/DELETE/INSERT statements with EXPLAIN without changing anything. ALTER/CREATE/DROP can only be checked by running them.
                <strong>Execute</strong> runs the statements in order on each database and stops at the first error for that database.
            </div>
        </div>

        @if (isset($results))
            <div class="card">
                <div class="results">
                    <h3>Results @if($dryRun ?? false) (Dry Run) @endif</h3>

                    @php
                        $success = collect($results)->where('status', 'success')->count();
                        $failed  = collect($results)->where('status', 'error')->count();
                        $dry     = collect($results)->where('status', 'dry_run')->count();
                    @endphp
                    <p class="counts">{{ count($results) }} databases — {{ $success }} success, {{ $failed }} errors @if($dry > 0), {{ $dry }} dry run @endif</p>

                    <table>
                        <thead>
                            <tr>
                                <th>School</th>
                                <th>Database</th>
                                <th>Status</th>
                                <th>Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($results as $r)
                                <tr>
                                    <td>{{ $r['domain'] }}</td>
                                    <td style="font-family: monospace; font-size: 0.8rem;">{{ $r['db'] }}</td>
                                    <td>
                                        @if ($r['status'] === 'success')
                                            <span class="badge badge-success">Success</span>
                                        @elseif ($r['status'] === 'dry_run')
                                            <span class="badge badge-dry">Dry Run</span>
                                        @else
                                            <span class="badge badge-error">Error</span>
                                        @endif
                                    </td>
                                    <td style="max-width: 520px; word-break: break-word; font-size: 0.8rem;">
                                        <span style="{{ $r['status'] === 'error' ? 'color:#fca5a5;' : '' }}">{{ $r['message'] }}</span>
                                        @if (!empty($r['details']))
                                            <ul class="details">
                                                @foreach ($r['details'] as $d)<li>{{ $d }}</li>@endforeach
                                            </ul>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        </section>
    </div>

    <script>
        (function () {
            var tabs = document.querySelectorAll('.tab');
            function show(name) {
                tabs.forEach(function (t) { t.classList.toggle('on', t.dataset.tab === name); });
                document.getElementById('tab-subscriptions').hidden = name !== 'subscriptions';
                document.getElementById('tab-sql').hidden = name !== 'sql';
                history.replaceState(null, '', '#' + name);
            }
            tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); }); });
            @if (!isset($tab))
                if (location.hash === '#sql' || location.hash === '#subscriptions') show(location.hash.slice(1));
            @endif

            var form = document.getElementById('sql-form');
            var clicked = null;
            form.querySelectorAll('button[type=submit]').forEach(function (b) {
                b.addEventListener('click', function () { clicked = b; });
            });
            form.addEventListener('submit', function (e) {
                var dry = clicked && clicked.dataset.dry === '1';
                if (!dry && !confirm('This will execute the query on ALL school databases. Continue?')) {
                    e.preventDefault();
                    return;
                }
                var sql = document.getElementById('sql-query').value;
                // UTF-8 safe base64 so firewalls don't block SQL in the request body.
                document.getElementById('query_b64').value = btoa(unescape(encodeURIComponent(sql)));
                document.getElementById('dry_run').value = dry ? '1' : '0';
            });
        })();
    </script>
</body>
</html>
