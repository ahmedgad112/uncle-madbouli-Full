<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBranchRequest;
use App\Http\Requests\Admin\UpdateBranchRequest;
use App\Models\Branch;
use App\Models\Governorate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Branches/Index', [
            'branches' => Branch::query()
                ->with('governorate:id,name')
                ->withCount('orders')
                ->orderBy('name')
                ->get()
                ->map(fn (Branch $branch): array => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'phone' => $branch->phone,
                    'address' => $branch->address,
                    'map_url' => $branch->map_url,
                    'governorate_id' => $branch->governorate_id,
                    'governorate' => $branch->governorate?->name,
                    'is_active' => $branch->is_active,
                    'orders_count' => $branch->orders_count,
                ]),
            'governorates' => Governorate::toOptions(activeOnly: false),
        ]);
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $branch = Branch::query()->create($request->validated());

        app(ActivityLogger::class)->log(
            action: 'branch.created',
            description: "Branch created: {$branch->name}",
            subject: $branch,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Branch created successfully.',
        ]);

        return redirect()->route('admin.branches.index');
    }

    public function update(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $branch->update($request->validated());

        app(ActivityLogger::class)->log(
            action: 'branch.updated',
            description: "Branch updated: {$branch->name}",
            subject: $branch,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Branch updated successfully.',
        ]);

        return redirect()->route('admin.branches.index');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $name = $branch->name;

        $branch->delete();

        app(ActivityLogger::class)->log(
            action: 'branch.deleted',
            description: "Branch deleted: {$name}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Branch deleted successfully.',
        ]);

        return redirect()->route('admin.branches.index');
    }
}
