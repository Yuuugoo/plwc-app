<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BudgetLine;
use App\Models\BudgetYear;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Yearly budget sheets. Treasurer edits ("edit budget"); president / VP
 * review and approve ("review budget"). Changing an approved sheet sends it
 * back to "Needs review".
 */
class BudgetController extends Controller
{
    public const MAX_LINES = 300;
    public const MAX_AMOUNT = 999999999999.99;

    /** Starter rows for a brand-new sheet. */
    private const STARTER_LINES = [
        ['income', 'Offerings', 'Sunday offerings'],
        ['income', 'Offerings', 'Tithes'],
        ['income', 'Other income', 'Donations'],
        ['expense', 'Ministry', 'Worship & music'],
        ['expense', 'Ministry', 'Youth & students'],
        ['expense', 'Ministry', 'Outreach & missions'],
        ['expense', 'Facilities', 'Rent / venue'],
        ['expense', 'Facilities', 'Utilities'],
        ['expense', 'Administration', 'Supplies'],
        ['expense', 'Events', 'Retreats & fellowship'],
    ];

    public function index(): Response
    {
        $years = BudgetYear::with('lines', 'approver:id,name')->orderByDesc('year')->get()
            ->map(fn (BudgetYear $y) => [
                'year' => $y->year,
                'totals' => $y->totals(),
                'line_count' => $y->lines->count(),
                ...$y->approvalInfo(),
            ]);

        return Inertia::render('Admin/Budget/Index', [
            'years' => $years,
            // The first year without a sheet, starting from this year.
            'suggestedYear' => $years->isEmpty() ? now()->year : max(now()->year, $years->max('year') + 1),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100', Rule::unique('budget_years', 'year')],
            'copy_from' => ['nullable', 'integer', Rule::exists('budget_years', 'year')],
        ], ['year.unique' => 'There is already a budget for that year.']);

        $budget = DB::transaction(function () use ($data, $request) {
            $budget = BudgetYear::create(['year' => $data['year']]);
            $budget->forceFill(['updated_by' => $request->user()->id])->save();

            $source = isset($data['copy_from'])
                ? BudgetYear::where('year', $data['copy_from'])->first()->lines
                    ->map(fn (BudgetLine $l) => [$l->kind, $l->category, $l->name, $l->budgeted])
                : collect(self::STARTER_LINES)->map(fn ($l) => [...$l, 0]);

            foreach ($source->values() as $i => [$kind, $category, $name, $budgeted]) {
                $budget->lines()->create([
                    'kind' => $kind, 'category' => $category, 'name' => $name,
                    'budgeted' => $budgeted, 'actuals' => array_fill(0, 12, 0), 'position' => $i,
                ]);
            }

            return $budget;
        });

        return redirect()->route('admin.budget.show', $budget->year)->with('success', "Budget for {$budget->year} created.");
    }

    public function show(BudgetYear $budget): Response
    {
        $budget->load('lines', 'approver:id,name', 'editor:id,name');

        return Inertia::render('Admin/Budget/Show', [
            'budget' => [
                'year' => $budget->year,
                'notes' => $budget->notes,
                'lines' => $budget->lines->map(fn (BudgetLine $l) => [
                    'id' => $l->id,
                    'kind' => $l->kind,
                    'category' => $l->category,
                    'name' => $l->name,
                    'budgeted' => (float) $l->budgeted,
                    'actuals' => array_map('floatval', array_pad($l->actuals ?? [], 12, 0)),
                ]),
                'editor' => $budget->editor?->name,
                'updated_at' => $budget->updated_at?->toIso8601String(),
                ...$budget->approvalInfo(),
            ],
            'previousYears' => BudgetYear::where('year', '<', $budget->year)->orderByDesc('year')->pluck('year'),
        ]);
    }

    public function update(Request $request, BudgetYear $budget): RedirectResponse
    {
        $max = self::MAX_AMOUNT;
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['present', 'array', 'max:'.self::MAX_LINES],
            'lines.*.kind' => ['required', Rule::in(BudgetLine::KINDS)],
            'lines.*.category' => ['nullable', 'string', 'max:80'],
            'lines.*.name' => ['required', 'string', 'max:120'],
            'lines.*.budgeted' => ['nullable', 'numeric', "between:-{$max},{$max}"],
            'lines.*.actuals' => ['required', 'array', 'size:12'],
            'lines.*.actuals.*' => ['nullable', 'numeric', "between:-{$max},{$max}"],
        ], [
            'lines.*.name.required' => 'Every row needs a name.',
            'lines.*.budgeted.numeric' => 'Amounts must be numbers.',
            'lines.*.actuals.*.numeric' => 'Amounts must be numbers.',
        ]);

        $money = fn ($v) => round((float) ($v ?? 0), 2);
        $newLines = collect($data['lines'])->values()->map(fn ($l, $i) => [
            'kind' => $l['kind'],
            'category' => ($l['category'] ?? null) ?: null,
            'name' => $l['name'],
            'budgeted' => $money($l['budgeted'] ?? 0),
            'actuals' => array_map($money, $l['actuals']),
            'position' => $i,
        ]);

        $budget->load('lines');
        $oldLines = $budget->lines->values()->map(fn (BudgetLine $l, $i) => [
            'kind' => $l->kind,
            'category' => $l->category,
            'name' => $l->name,
            'budgeted' => $money($l->budgeted),
            'actuals' => array_map($money, array_pad($l->actuals ?? [], 12, 0)),
            'position' => $i,
        ]);

        $notes = ($data['notes'] ?? null) ?: null;
        $changed = $oldLines->toArray() != $newLines->toArray() || $budget->notes !== $notes;

        if (! $changed) {
            return back()->with('success', 'No changes to save.');
        }

        $wasApproved = $budget->isApproved();

        DB::transaction(function () use ($budget, $newLines, $notes, $request) {
            $budget->lines()->delete();
            $budget->lines()->createMany($newLines->all());
            $budget->notes = $notes;
            $budget->updated_by = $request->user()->id;
            $budget->markNeedsReview();
            // Logged below as one entry, whether rows, notes or both changed.
            $budget->saveQuietly();
        });

        Activity::log('budget', 'updated', "Edited budget “{$budget->year}”", $budget);

        return back()->with('success', $wasApproved ? 'Budget saved and sent back for review.' : 'Budget saved.');
    }

    public function approve(Request $request, BudgetYear $budget): RedirectResponse
    {
        if (! $budget->isApproved()) {
            $budget->approve($request->user());
        }

        return back()->with('success', "Budget for {$budget->year} approved.");
    }

    public function destroy(BudgetYear $budget): RedirectResponse
    {
        $budget->delete();

        return redirect()->route('admin.budget.index')->with('success', "Budget for {$budget->year} deleted.");
    }
}
