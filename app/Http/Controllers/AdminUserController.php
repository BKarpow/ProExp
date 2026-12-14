<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Services\CacheHandleTrait;


class AdminUserController extends Controller
{

    use CacheHandleTrait;

    public function index(Request $request)
    {
        return view('admin.user.index', [
            'data' => User::paginate(50)
        ]);
    }

    public function clearCache(Request $request)
    {
        $request->validate([
            'user' => 'required|numeric'
        ]);
        $this->clearAllCacheUser($request->user);
        return redirect()->route('admin.user.index')->withStatus("Кеш очищено");
    }

    public function changeRoleUserSetManager(Request $request) {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $u = User::findOrFail($request->user_id);
        $u->role = User::ROLE_MANAGER;
        $u->save();
        return redirect()
        ->back()
        ->withStatus('Права менеджера встановлено для користувача '.$u->name);
    }

    /**
         * Заблокувати користувача.
         * Якщо передано blocked_until — тимчасове блокування, інакше — безстрокове.
         */
        public function block(Request $request, User $user)
        {
            // Захист від блокування самого себе
            if (Auth::id() === $user->id) {
                return back()->withErrors(['error' => 'Ви не можете заблокувати самого себе.']);
            }

            $validated = $request->validate([
                // Необов'язкове поле: дата, до якої діятиме блокування
                'blocked_until' => ['nullable', 'date', 'after:now'],
                'reason'        => ['nullable', 'string', 'max:500'],
            ]);

            $user->update([
                // Якщо blocked_until не передано — ставимо поточний час (безстроково)
                'blocked_at' => $validated['blocked_until'] ?? now(),
            ]);

            // Якщо потрібно зберігати причину — додайте поле reason у міграцію
            // $user->update(['block_reason' => $validated['reason'] ?? null]);

            // Опційно: завершити всі активні сесії користувача
            // \Illuminate\Support\Facades\DB::table('sessions')
            //     ->where('user_id', $user->id)->delete();

            return back()->with('status', "Користувача {$user->name} заблоковано.");
        }

        /**
         * Розблокувати користувача.
         */
        public function unblock(User $user)
        {
            if (is_null($user->blocked_at)) {
                return back()->withErrors(['error' => 'Користувач не заблокований.']);
            }

            $user->update(['blocked_at' => null]);

            return back()->with('status', "Користувача {$user->name} розблоковано.");
        }
}
