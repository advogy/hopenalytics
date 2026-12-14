<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImpersonateController extends Controller
{
    public function start(Request $request, User $target): RedirectResponse
    {
        abort_unless($request->user()->can('impersonate', $target), 403);

        $request->session()->put([
            'impersonating_user_id' => $target->id,
            'impersonator_id' => $request->user()->id,
        ]);

        $destination = $target->role === null ? route('akun-saya') : route('churches.index');

        return redirect($destination)->with('status', __('users.impersonating_started', ['name' => $target->name]));
    }

    public function stop(Request $request): RedirectResponse
    {
        $request->session()->forget(['impersonating_user_id', 'impersonator_id']);

        return redirect()->route('admin.users.index')->with('status', __('users.impersonating_stopped'));
    }
}
