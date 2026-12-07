<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        // Flash dibaca secara lazy (closure) agar nilai yang di-set controller
        // (`->with('success', ...)`) pada request yang sama ikut terbawa,
        // karena share() dieksekusi sebelum controller berjalan.
        $flashToast = function () use ($request): ?array {
            $error = $request->session()->get('error');
            $success = $request->session()->get('success');

            if (is_string($error) && $error !== '') {
                return ['type' => 'error', 'message' => $error];
            }

            if (is_string($success) && $success !== '') {
                return ['type' => 'success', 'message' => $success];
            }

            return null;
        };

        return array_merge(parent::share($request), [
            'flashToast' => $flashToast,
        ]);
    }
}
