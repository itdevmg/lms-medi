<?php

declare(strict_types=1);

namespace App\Core\Crud;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kerangka controller CRUD yang tipis. Subclass menyediakan service, nama halaman, nama rute, dan
 * `store`/`update` bertipe FormRequest masing-masing (yang memanggil `stored()` / `updated()`).
 */
abstract class CrudController extends Controller
{
    /** @return CrudService<*> */
    abstract protected function service(): CrudService;

    /** Awalan komponen Inertia, mis. "Organization/Organization" → /Index, /Create, /Edit. */
    abstract protected function page(): string;

    /** Awalan nama rute, mis. "admin.organization.organizations". */
    abstract protected function routeName(): string;

    /** Kata benda untuk pesan flash, mis. "Organisasi". */
    abstract protected function noun(): string;

    /** @return list<string> */
    protected function filterKeys(): array
    {
        return [];
    }

    /**
     * Props tambahan untuk halaman Index/Create/Edit (mis. opsi dropdown).
     *
     * @return array<string, mixed>
     */
    protected function formProps(): array
    {
        return [];
    }

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'sort', 'direction', 'per_page', ...$this->filterKeys()]);

        return Inertia::render("{$this->page()}/Index", [
            'items' => $this->service()->paginate($filters),
            'filters' => $filters,
            ...$this->formProps(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render("{$this->page()}/Create", $this->formProps());
    }

    public function edit(Request $request, int $id): Response
    {
        return Inertia::render("{$this->page()}/Edit", [
            'item' => $this->service()->show($id, $request->user()),
            ...$this->formProps(),
        ]);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->service()->delete($id, $request->user());

        return to_route("{$this->routeName()}.index")->with('delete', "{$this->noun()} berhasil dihapus.");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function stored(Request $request, array $data): RedirectResponse
    {
        $this->service()->create($data, $request->user());

        return to_route("{$this->routeName()}.index")->with('success', "{$this->noun()} berhasil ditambahkan.");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function updated(Request $request, int $id, array $data): RedirectResponse
    {
        $this->service()->update($id, $data, $request->user());

        return to_route("{$this->routeName()}.index")->with('success', "{$this->noun()} berhasil diperbarui.");
    }
}
