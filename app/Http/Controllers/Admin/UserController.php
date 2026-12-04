<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users/Index', [
            'users' => User::query()
                ->with('branch:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'phone' => $user->phone,
                    'is_active' => $user->is_active,
                    'desktop_driver_id' => $user->desktop_driver_id,
                    'role' => $user->role,
                    'branch' => $user->branch?->only(['id', 'name']),
                ]),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name', 'asc')->get(['id', 'name']),
            'roles' => Role::options(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::query()->create($request->validated());

        app(ActivityLogger::class)->log(
            action: 'user.created',
            description: "Staff member created: {$user->name}",
            subject: $user,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم إضافة الموظف بنجاح.',
        ]);

        return redirect()->route('admin.users.index');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        app(ActivityLogger::class)->log(
            action: 'user.updated',
            description: "Staff member updated: {$user->name}",
            subject: $user,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث بيانات الموظف بنجاح.',
        ]);

        return redirect()->route('admin.users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, 'You cannot delete your own account.');

        $name = $user->name;

        $user->createdOrders()->update(['created_by_id' => null]);
        $user->deleteOrFail();

        app(ActivityLogger::class)->log(
            action: 'user.deleted',
            description: "Staff member deleted: {$name}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف الموظف بنجاح.',
        ]);

        return redirect()->route('admin.users.index');
    }
}
