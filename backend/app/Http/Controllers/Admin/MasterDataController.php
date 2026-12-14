<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    private const MAP = [
        'categories' => [\App\Models\JobCategory::class, 'Job Category'],
        'subcategories' => [\App\Models\JobSubcategory::class, 'Job Subcategory'],
        'industries' => [\App\Models\Industry::class, 'Industry'],
        'skills' => [\App\Models\Skill::class, 'Skill'],
        'job-types' => [\App\Models\JobType::class, 'Job Type'],
        'work-modes' => [\App\Models\WorkMode::class, 'Work Mode'],
        'qualifications' => [\App\Models\Qualification::class, 'Qualification'],
        'experience-levels' => [\App\Models\ExperienceLevel::class, 'Experience Level'],
        'departments' => [\App\Models\Department::class, 'Department'],
        'designations' => [\App\Models\Designation::class, 'Designation'],
        'countries' => [\App\Models\Country::class, 'Country'],
        'states' => [\App\Models\State::class, 'State'],
        'cities' => [\App\Models\City::class, 'City'],
    ];

    public function index(string $type)
    {
        [$model, $label] = $this->resolve($type);
        $items = $model::orderBy('sort_order')->orderBy('name')->paginate(25);

        $meta = [];
        if ($type === 'subcategories') {
            $meta['parents'] = \App\Models\JobCategory::orderBy('name')->get(['id', 'name']);
            $meta['parent_field'] = 'job_category_id';
            $meta['parent_label'] = 'Category';
        }
        if ($type === 'states') {
            $meta['parents'] = \App\Models\Country::orderBy('name')->get(['id', 'name']);
            $meta['parent_field'] = 'country_id';
            $meta['parent_label'] = 'Country';
        }
        if ($type === 'cities') {
            $meta['parents'] = \App\Models\State::orderBy('name')->get(['id', 'name']);
            $meta['parent_field'] = 'state_id';
            $meta['parent_label'] = 'State';
        }
        if ($type === 'designations') {
            $meta['parents'] = \App\Models\Department::orderBy('name')->get(['id', 'name']);
            $meta['parent_field'] = 'department_id';
            $meta['parent_label'] = 'Department';
        }

        return view('admin.master-data.index', [
            'items' => $items, 'type' => $type, 'label' => $label,
            'types' => array_map(fn ($m) => $m[1], self::MAP), 'meta' => $meta,
        ]);
    }

    public function store(Request $request, string $type)
    {
        [$model] = $this->resolve($type);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'parent_id' => 'nullable|integer',
            'sort_order' => 'nullable|integer',
        ]);

        $fields = ['name' => $data['name'], 'slug' => Str::slug($data['name']), 'sort_order' => $data['sort_order'] ?? 0];

        $parentMap = [
            'subcategories' => 'job_category_id',
            'states' => 'country_id',
            'cities' => 'state_id',
            'designations' => 'department_id',
        ];
        if (isset($parentMap[$type]) && $request->filled('parent_id')) {
            $fields[$parentMap[$type]] = $data['parent_id'];
        }

        $model::create($fields);
        return back()->with('success', 'Item added.');
    }

    public function update(Request $request, string $type, int $id)
    {
        [$model] = $this->resolve($type);
        $item = $model::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'sort_order' => 'nullable|integer',
            'parent_id' => 'nullable|integer',
        ]);

        $item->update(['name' => $data['name'], 'slug' => Str::slug($data['name']), 'sort_order' => $data['sort_order'] ?? $item->sort_order]);
        return back()->with('success', 'Item updated.');
    }

    public function toggle(string $type, int $id)
    {
        [$model] = $this->resolve($type);
        $item = $model::findOrFail($id);
        if ($item->isFillable('is_active') || in_array('is_active', $item->getFillable())) {
            $item->update(['is_active' => !$item->is_active]);
        }
        return back()->with('success', 'Status toggled.');
    }

    public function destroy(string $type, int $id)
    {
        [$model] = $this->resolve($type);
        $model::findOrFail($id)->delete();
        return back()->with('success', 'Item deleted.');
    }

    private function resolve(string $type): array
    {
        abort_unless(isset(self::MAP[$type]), 404, 'Unknown master data type.');
        return self::MAP[$type];
    }
}
