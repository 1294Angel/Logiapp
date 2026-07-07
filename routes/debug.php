<?php

use App\Models\User;
use App\Support\BlindIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::middleware(\App\Http\Middleware\EnsureDiagnosticsEnabled::class)->prefix('debug')->group(function () {

    Route::get('/', function () {
        $routes = collect(Route::getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'debug'))
            ->map(fn ($r) => [
                'method' => implode('|', array_diff($r->methods(), ['HEAD'])),
                'uri'    => '/' . $r->uri(),
            ])
            ->sortBy('uri')
            ->values();

        return response()->json([
            'note'   => 'Diagnostic endpoints. Toggle via Admin → Settings (diagnostics_enabled).',
            'routes' => $routes,
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.index');

    Route::get('/env', function () {
        $key = (string) config('app.key');

        return response()->json([
            'app_env'         => app()->environment(),
            'app_debug'       => config('app.debug'),
            'app_url'         => config('app.url'),
            'app_key_present' => $key !== '',
            'app_key_fingerprint' => $key !== '' ? substr(hash('sha256', $key), 0, 12) : null,
            'config_cached'   => app()->configurationIsCached(),
            'routes_cached'   => app()->routesAreCached(),
            'php_version'     => PHP_VERSION,
            'laravel_version' => app()->version(),
            'db' => [
                'default'    => config('database.default'),
                'database'   => config('database.connections.' . config('database.default') . '.database'),
                'host'       => config('database.connections.' . config('database.default') . '.host'),
            ],
            'cache_driver'    => config('cache.default'),
            'session_driver'  => config('session.driver'),
            'queue_driver'    => config('queue.default'),
            'mail_mailer'     => config('mail.default'),
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.env');

    Route::get('/session', function () {
        $user = Auth::user();

        return response()->json([
            'authenticated' => Auth::check(),
            'guard'         => config('auth.defaults.guard'),
            'provider'      => config('auth.guards.' . config('auth.defaults.guard') . '.provider'),
            'provider_driver' => config('auth.providers.' . config('auth.guards.web.provider') . '.driver'),
            'user' => $user ? [
                'id'                   => $user->id,
                'email'                => $user->email,
                'username'             => $user->username,
                'roles'                => $user->getRoleNames(),
                'must_change_password' => $user->must_change_password,
            ] : null,
            'session_id'    => session()->getId(),
            'intended_url'  => session()->get('url.intended'),
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.session');

    Route::get('/auth', function () {
        $login    = (string) request()->query('login', 'superadmin@localhost.test');
        $password = (string) request()->query('password', 'password');
        $field    = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $hashCol  = $field . '_hash';

        $row = DB::table('users')->where($hashCol, BlindIndex::make($login))->first();

        return response()->json([
            'input'            => ['login' => $login, 'detected_field' => $field],
            'blind_index'      => BlindIndex::make($login),
            'user_found'       => (bool) $row,
            'user_id'          => $row->id ?? null,
            'is_active'        => $row->is_active ?? null,
            'soft_deleted'     => isset($row->deleted_at) ? (bool) $row->deleted_at : null,
            'must_change_pw'   => $row->must_change_password ?? null,
            'password_matches' => $row ? Hash::check($password, $row->password) : false,
            'auth_attempt'     => Auth::attempt([$field => $login, 'password' => $password]),
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.auth');

    Route::get('/users', function () {
        $users = User::withTrashed()->with('roles')->orderBy('id')->get()
            ->map(fn (User $u) => [
                'id'                   => $u->id,
                'name'                 => $u->name,
                'email'                => $u->email,
                'username'             => $u->username,
                'roles'                => $u->getRoleNames(),
                'group_id'             => $u->group_id,
                'region_id'            => $u->region_id,
                'is_active'            => $u->is_active,
                'must_change_password' => $u->must_change_password,
                'soft_deleted'         => $u->trashed(),
            ]);

        return response()->json([
            'count' => $users->count(),
            'users' => $users,
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.users');

    Route::get('/user/{id}', function (int $id) {
        $user = User::withTrashed()->with(['roles', 'group', 'region'])->find($id);
        abort_unless($user, 404, 'User not found');

        return response()->json([
            'id'                   => $user->id,
            'name'                 => $user->name,
            'email'                => $user->email,
            'username'             => $user->username,
            'roles'                => $user->getRoleNames(),
            'permissions'          => $user->getAllPermissions()->pluck('name')->values(),
            'group'                => $user->group?->name,
            'region'               => $user->region?->name,
            'is_active'            => $user->is_active,
            'must_change_password' => $user->must_change_password,
            'soft_deleted'         => $user->trashed(),
            'blind_index_ok'       => $user->email
                ? $user->email_hash === BlindIndex::make($user->email)
                : null,
        ], 200, [], JSON_PRETTY_PRINT);
    })->whereNumber('id')->name('debug.user');

    Route::get('/permissions', function () {
        $roles = \Spatie\Permission\Models\Role::with('permissions')->get()
            ->mapWithKeys(fn ($role) => [
                $role->name => $role->permissions->pluck('name')->sort()->values(),
            ]);

        return response()->json([
            'permissions' => \Spatie\Permission\Models\Permission::pluck('name')->sort()->values(),
            'roles'       => $roles,
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.permissions');

    Route::get('/routes', function () {
        $routes = collect(Route::getRoutes())
            ->map(fn ($r) => [
                'method'     => implode('|', array_diff($r->methods(), ['HEAD'])),
                'uri'        => '/' . ltrim($r->uri(), '/'),
                'name'       => $r->getName(),
                'middleware' => $r->gatherMiddleware(),
            ])
            ->sortBy('uri')
            ->values();

        return response()->json([
            'count'  => $routes->count(),
            'routes' => $routes,
        ], 200, [], JSON_PRETTY_PRINT);
    })->name('debug.routes');
});
