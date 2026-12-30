<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScholarshipRequest;
use App\Http\Requests\UpdateScholarshipRequest;
use App\Models\Scholarship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $funding = (string) $request->query('funding', '');

        $scholarships = Scholarship::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = "%{$search}%";
                $query->where(function ($q) use ($like): void {
                    $q->where('name', 'like', $like)
                        ->orWhere('provider', 'like', $like)
                        ->orWhere('slug', 'like', $like);
                });
            })
            ->when(in_array($funding, StoreScholarshipRequest::FUNDING_TYPES, true), function ($query) use ($funding): void {
                $query->where('funding_type', $funding);
            })
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.scholarships.index', [
            'scholarships' => $scholarships,
            'fundingTypes' => StoreScholarshipRequest::FUNDING_TYPES,
            'filters' => [
                'q' => $search,
                'funding' => in_array($funding, StoreScholarshipRequest::FUNDING_TYPES, true) ? $funding : '',
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.scholarships.create', $this->formOptions());
    }

    public function store(StoreScholarshipRequest $request): RedirectResponse
    {
        Scholarship::create($request->validated());

        return redirect()
            ->route('admin.scholarships.index')
            ->with('status', 'Beasiswa baru berhasil ditambahkan.');
    }

    public function edit(Scholarship $scholarship): View
    {
        return view('admin.scholarships.edit', array_merge(
            ['scholarship' => $scholarship],
            $this->formOptions()
        ));
    }

    public function update(UpdateScholarshipRequest $request, Scholarship $scholarship): RedirectResponse
    {
        $scholarship->update($request->validated());

        return redirect()
            ->route('admin.scholarships.index')
            ->with('status', 'Data beasiswa berhasil diperbarui.');
    }

    public function destroy(Scholarship $scholarship): RedirectResponse
    {
        $name = $scholarship->name;
        $scholarship->delete();

        return redirect()
            ->route('admin.scholarships.index')
            ->with('status', "Beasiswa \"{$name}\" berhasil dihapus.");
    }

    private function formOptions(): array
    {
        return [
            'fundingTypes' => StoreScholarshipRequest::FUNDING_TYPES,
            'degrees' => StoreScholarshipRequest::DEGREES,
            'countries' => StoreScholarshipRequest::COUNTRIES,
        ];
    }
}
