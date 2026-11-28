<?php

namespace App\Http\Controllers;

use App\Support\SchoolSubscription;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;

class SuperAdminController extends Controller
{
    private function checkAuth()
    {
        return Session::get('super_authenticated') === true;
    }

    public function showForm()
    {
        if (!$this->checkAuth()) {
            return view('super.login');
        }

        $databases = DB::table('databases')->orderBy('subdomain')->get();

        return view('super.index', ['databases' => $databases]);
    }

    public function toggleActive($id)
    {
        if (!$this->checkAuth()) {
            return redirect()->route('super');
        }

        $db = DB::table('databases')->find($id);
        if ($db) {
            DB::table('databases')->where('id', $id)->update([
                'is_active' => $db->is_active ? 0 : 1,
            ]);
        }

        return redirect()->route('super');
    }

    /**
     * Save plan / dates / grace period for one school.
     */
    public function updateSubscription(Request $request, $id)
    {
        if (!$this->checkAuth()) {
            return redirect()->route('super');
        }

        $data = $request->validate([
            'plan'                   => 'nullable|string|max:50',
            'subscription_starts_at' => 'nullable|date',
            'subscription_ends_at'   => 'nullable|date|after_or_equal:subscription_starts_at',
            'grace_days'             => 'required|integer|min:0|max:365',
            'subscription_notes'     => 'nullable|string|max:255',
        ]);

        $db = DB::table('databases')->find($id);
        if (!$db) {
            return redirect()->route('super');
        }

        DB::table('databases')->where('id', $id)->update($data + ['updated_at' => now()]);
        Cache::forget("db_details_{$db->subdomain}");

        return redirect()->route('super')->with('status', "Subscription updated for {$db->subdomain}.");
    }

    /**
     * Quick renew: add N months to the current end date, or to today if already expired / not set.
     */
    public function extendSubscription(Request $request, $id)
    {
        if (!$this->checkAuth()) {
            return redirect()->route('super');
        }

        $months = (int) $request->validate(['months' => 'required|integer|min:1|max:60'])['months'];

        $db = DB::table('databases')->find($id);
        if (!$db) {
            return redirect()->route('super');
        }

        $today = Carbon::today();
        $currentEnd = $db->subscription_ends_at ? Carbon::parse($db->subscription_ends_at) : null;
        $base = ($currentEnd && $currentEnd->gte($today)) ? $currentEnd : $today;
        $newEnd = $base->copy()->addMonthsNoOverflow($months);

        DB::table('databases')->where('id', $id)->update([
            'subscription_starts_at' => $db->subscription_starts_at ?? $today->toDateString(),
            'subscription_ends_at'   => $newEnd->toDateString(),
            'updated_at'             => now(),
        ]);
        Cache::forget("db_details_{$db->subdomain}");

        return redirect()->route('super')
            ->with('status', "{$db->subdomain} extended to {$newEnd->format('d M Y')}.");
    }

    public function login(Request $request)
    {
        $request->validate(['password' => 'required|string']);

        if ($request->password === config('app.super_password')) {
            Session::put('super_authenticated', true);
            return redirect()->route('super');
        }

        return back()->withErrors(['password' => 'Invalid password.']);
    }

    public function logout()
    {
        Session::forget('super_authenticated');
        return redirect()->route('super');
    }

    public function runQuery(Request $request)
    {
        if (!$this->checkAuth()) {
            return redirect()->route('super');
        }

        // The form sends the SQL base64-encoded (query_b64) so server firewalls (ModSecurity etc.)
        // don't block a POST body full of SQL. Plain `query` still works as a fallback.
        $sql = $request->filled('query_b64')
            ? (string) base64_decode($request->input('query_b64'), true)
            : (string) $request->input('query', '');

        $dryRun = $request->boolean('dry_run');
        $view = fn (array $extra) => view('super.index', $extra + [
            'databases' => DB::table('databases')->orderBy('subdomain')->get(),
            'query'     => $sql,
            'dryRun'    => $dryRun,
            'tab'       => 'sql',
        ]);

        if (trim($sql) === '') {
            return $view(['sqlError' => 'Please enter a SQL query.']);
        }

        $statements = $this->parseStatements($sql);
        if (empty($statements)) {
            return $view(['sqlError' => 'No SQL statement found. Each statement must start with a SQL keyword (ALTER, UPDATE, SELECT, ...) and end with a semicolon.']);
        }

        @set_time_limit(0);

        $results = [];
        foreach (DB::table('databases')->orderBy('subdomain')->get() as $db) {
            $results[] = $this->runOnDatabase($db, $statements, $dryRun);
        }

        return $view(['results' => $results, 'statementCount' => count($statements)]);
    }

    /**
     * Run (or, on dry run, validate) the statements on one school database.
     * Never throws: every failure is reported in the returned entry.
     */
    private function runOnDatabase(object $db, array $statements, bool $dryRun): array
    {
        $entry = [
            'domain'  => $db->subdomain,
            'db'      => $db->db,
            'status'  => $dryRun ? 'dry_run' : 'success',
            'message' => '',
            'details' => [],
        ];

        Config::set('database.connections._super_run', [
            'driver'    => 'mysql',
            'host'      => config('tenancy.db_host'),
            'port'      => config('tenancy.db_port'),
            'database'  => $db->db,
            'username'  => $db->username,
            'password'  => $db->password,
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
            // Fail fast on an unreachable database instead of hanging until the gateway times out (504).
            'options'   => [\PDO::ATTR_TIMEOUT => 5],
        ]);
        DB::purge('_super_run');

        $current = 0;
        try {
            $conn = DB::connection('_super_run');
            $conn->getPdo();

            foreach ($statements as $i => $stmt) {
                $current = $i + 1;
                $verb = strtoupper(strtok(ltrim($stmt), " \t\r\n("));

                if ($dryRun) {
                    // EXPLAIN checks syntax, tables and columns of DML without running it. DDL can't be checked safely.
                    if (in_array($verb, ['SELECT', 'UPDATE', 'DELETE', 'INSERT', 'REPLACE', 'WITH'])) {
                        $conn->select('EXPLAIN '.rtrim(trim($stmt), ';'));
                        $entry['details'][] = "#{$current} {$verb}: OK (checked with EXPLAIN, not executed)";
                    } else {
                        $entry['details'][] = "#{$current} {$verb}: can't be checked without running it";
                    }
                    continue;
                }

                if (in_array($verb, ['SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN', 'WITH'])) {
                    $rows = $conn->select($stmt);
                    $preview = array_slice(array_map(fn ($r) => (array) $r, $rows), 0, 5);
                    $entry['details'][] = "#{$current} {$verb}: ".count($rows).' row(s)'
                        .($preview ? ' '.json_encode($preview, JSON_UNESCAPED_UNICODE) : '');
                } else {
                    $affected = $conn->affectingStatement($stmt);
                    $entry['details'][] = "#{$current} {$verb}: OK, {$affected} row(s) affected";
                }
            }

            $entry['message'] = $dryRun
                ? 'Connected. '.count($statements).' statement(s) would run.'
                : count($statements).' statement(s) executed successfully.';
        } catch (\Throwable $e) {
            $entry['status'] = 'error';
            $error = $e instanceof \Illuminate\Database\QueryException
                ? ($e->getPrevious()?->getMessage() ?? $e->getMessage())
                : $e->getMessage();

            $entry['message'] = $current === 0
                ? 'Could not connect: '.$error
                : "Statement #{$current} failed: ".$error
                    .($dryRun || $current === 1 ? '' : ' (statements before it were already executed)');
            if ($current > 0) {
                $entry['details'][] = "#{$current}: ".mb_strimwidth(trim($statements[$current - 1]), 0, 300, '...');
            }
        } finally {
            DB::purge('_super_run');
        }

        return $entry;
    }

    private function parseStatements(string $sql): array
    {
        $sqlVerbs = ['ALTER', 'CREATE', 'DROP', 'SELECT', 'INSERT', 'UPDATE', 'DELETE',
            'TRUNCATE', 'RENAME', 'SET', 'SHOW', 'DESCRIBE', 'EXPLAIN', 'GRANT', 'REVOKE',
            'FLUSH', 'OPTIMIZE', 'REPAIR', 'LOCK', 'UNLOCK', 'BEGIN', 'COMMIT', 'ROLLBACK',
            'REPLACE', 'WITH', 'LOAD', 'CALL', 'DO', 'HANDLER', 'USE', 'KILL', 'RESET',
            'PURGE', 'CHANGE', 'PREPARE', 'EXECUTE', 'DEALLOCATE', 'XA', 'CACHE', 'CHECK',
            'ANALYZE', 'INSTALL', 'UNINSTALL'];

        $statements = [];
        $current = '';
        $inStatement = false;
        $lines = explode("\n", $sql);

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Skip empty lines and comment lines
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                continue;
            }

            // Check if this line starts a SQL statement
            if (!$inStatement) {
                $firstWord = strtoupper(explode(' ', $trimmed)[0]);
                if (!in_array($firstWord, $sqlVerbs)) {
                    continue; // Skip non-SQL lines
                }
                $inStatement = true;
            }

            $current .= $line . "\n";

            if (str_ends_with(rtrim($line), ';')) {
                $stmt = trim($current);
                if ($stmt !== '' && $stmt !== ';') {
                    $statements[] = $stmt;
                }
                $current = '';
                $inStatement = false;
            }
        }

        // Catch any trailing statement without semicolon
        $remainder = trim($current);
        if ($remainder !== '' && $remainder !== ';' && $inStatement) {
            $statements[] = $remainder;
        }

        return $statements;
    }
}
