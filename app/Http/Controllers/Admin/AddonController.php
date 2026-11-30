<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAddonRequest;
use App\Http\Requests\Admin\UpdateAddonRequest;
use App\Models\Addon;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AddonController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Addons/Index', [
            'addons' => Addon::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (Addon $addon): array => $this->formatAddon($addon))
                ->values()
                ->all(),
        ]);
    }

    public function store(StoreAddonRequest $request): RedirectResponse
    {
        $addon = Addon::query()->create($request->validated());

        app(ActivityLogger::class)->log(
            action: 'addon.created',
            description: "Addon created: {$addon->name}",
            subject: $addon,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Addon created successfully.',
        ]);

        return redirect()->route('admin.addons.index');
    }

    public function update(UpdateAddonRequest $request, Addon $addon): RedirectResponse
    {
        $addon->update($request->validated());

        app(ActivityLogger::class)->log(
            action: 'addon.updated',
            description: "Addon updated: {$addon->name}",
            subject: $addon,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Addon updated successfully.',
        ]);

        return redirect()->route('admin.addons.index');
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        $name = $addon->name;

        $addon->delete();

        app(ActivityLogger::class)->log(
            action: 'addon.deleted',
            description: "Addon deleted: {$name}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Addon deleted successfully.',
        ]);

        return redirect()->route('admin.addons.index');
    }

    /**
     * @return array{id: int, name: string, price: float, sort_order: int, is_active: bool}
     */
    private function formatAddon(Addon $addon): array
    {
        return [
            'id' => $addon->id,
            'name' => $addon->name,
            'price' => (float) $addon->price,
            'sort_order' => $addon->sort_order,
            'is_active' => $addon->is_active,
        ];
    }
}
