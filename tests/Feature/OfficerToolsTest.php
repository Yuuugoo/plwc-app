<?php

namespace Tests\Feature;

use App\Models\BudgetYear;
use App\Models\MeetingMinute;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficerToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $secretary;
    private User $treasurer;
    private User $president;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->secretary = User::factory()->create()->assignRole(Access::SECRETARY);
        $this->treasurer = User::factory()->create()->assignRole(Access::TREASURER);
        $this->president = User::factory()->create(['name' => 'Pres Cruz'])->assignRole(Access::PRESIDENT);
        $this->member = User::factory()->create()->assignRole(Access::MEMBER);
    }

    private function minutesPayload(array $overrides = []): array
    {
        return [
            'meeting_date' => '2026-12-06',
            'title' => 'Officers meeting',
            'discussion' => "Christmas program\nBudget",
            'decisions' => 'Approve the program',
            'action_items' => [['task' => 'Book the venue', 'owner' => 'Ana', 'due_date' => '2026-12-10', 'evil' => 'x']],
            ...$overrides,
        ];
    }

    // ---- Meeting minutes ----

    public function test_secretary_writes_minutes_that_need_review(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.minutes.store'), $this->minutesPayload())
            ->assertRedirect(route('admin.minutes.show', 1));

        $minute = MeetingMinute::firstOrFail();
        $this->assertSame('needs_review', $minute->status);
        $this->assertSame($this->secretary->id, $minute->created_by);
        $this->assertSame([['task' => 'Book the venue', 'owner' => 'Ana', 'due_date' => '2026-12-10', 'done' => false]], $minute->action_items);
    }

    public function test_president_approves_and_editing_sends_minutes_back_for_review(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.minutes.store'), $this->minutesPayload());
        $minute = MeetingMinute::firstOrFail();

        $this->actingAs($this->president)->post(route('admin.minutes.approve', $minute))->assertRedirect();
        $minute->refresh();
        $this->assertTrue($minute->isApproved());
        $this->assertSame($this->president->id, $minute->approved_by);
        $this->assertNotNull($minute->approved_at);

        // Ticking an action item is follow-up, not an edit: stays approved.
        $this->actingAs($this->president)->patch(route('admin.minutes.actions.toggle', [$minute, 0]));
        $minute->refresh();
        $this->assertTrue($minute->action_items[0]['done']);
        $this->assertTrue($minute->isApproved());

        // Saving with no changes keeps the approval.
        $this->actingAs($this->secretary)->put(route('admin.minutes.update', $minute), [...$this->minutesPayload(), 'action_items' => $minute->action_items]);
        $this->assertTrue($minute->fresh()->isApproved());

        // A real change resets it.
        $this->actingAs($this->secretary)->put(route('admin.minutes.update', $minute), $this->minutesPayload(['decisions' => 'Changed']))
            ->assertSessionHas('success', 'Minutes updated and sent back for review.');
        $minute->refresh();
        $this->assertSame('needs_review', $minute->status);
        $this->assertNull($minute->approved_by);
        $this->assertNull($minute->approved_at);
    }

    public function test_minutes_permissions(): void
    {
        $minute = MeetingMinute::create(['meeting_date' => '2026-12-06', 'title' => 'X']);

        // Secretary cannot approve; president cannot write; treasurer / member see nothing.
        $this->actingAs($this->secretary)->post(route('admin.minutes.approve', $minute))->assertForbidden();
        $this->actingAs($this->president)->get(route('admin.minutes.show', $minute))->assertOk();
        $this->actingAs($this->president)->get(route('admin.minutes.create'))->assertForbidden();
        $this->actingAs($this->president)->put(route('admin.minutes.update', $minute), $this->minutesPayload())->assertForbidden();
        $this->actingAs($this->president)->delete(route('admin.minutes.destroy', $minute))->assertForbidden();
        foreach ([$this->treasurer, $this->member] as $user) {
            $this->actingAs($user)->get(route('admin.minutes.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.minutes.show', $minute))->assertForbidden();
        }
    }

    public function test_minutes_search_and_status_filter(): void
    {
        MeetingMinute::create(['meeting_date' => '2026-11-01', 'title' => 'November', 'discussion' => 'Youth camp plans']);
        MeetingMinute::create(['meeting_date' => '2026-12-01', 'title' => 'December', 'discussion' => 'Christmas'])->approve($this->president);

        $this->actingAs($this->president)->get(route('admin.minutes.index', ['search' => 'camp']))
            ->assertInertia(fn ($p) => $p->has('minutes.data', 1)->where('minutes.data.0.title', 'November')->where('needsReviewCount', 1));
        $this->actingAs($this->president)->get(route('admin.minutes.index', ['status' => 'approved']))
            ->assertInertia(fn ($p) => $p->has('minutes.data', 1)->where('minutes.data.0.approved_by', 'Pres Cruz'));
    }

    // ---- Budget ----

    private function linesPayload(): array
    {
        return [
            ['kind' => 'income', 'category' => 'Offerings', 'name' => 'Sunday offerings', 'budgeted' => '120000', 'actuals' => [10000, '9500.50', ...array_fill(0, 10, null)]],
            ['kind' => 'expense', 'category' => 'Facilities', 'name' => 'Rent', 'budgeted' => 60000, 'actuals' => [5000, 5000, ...array_fill(0, 10, 0)]],
        ];
    }

    public function test_treasurer_creates_a_year_with_starter_lines_or_a_copy(): void
    {
        $this->actingAs($this->treasurer)->post(route('admin.budget.store'), ['year' => 2026])
            ->assertRedirect(route('admin.budget.show', 2026));
        $budget = BudgetYear::where('year', 2026)->firstOrFail();
        $this->assertGreaterThan(5, $budget->lines()->count());
        $this->assertSame('needs_review', $budget->status);

        $budget->lines()->first()->update(['budgeted' => 5000, 'actuals' => array_fill(0, 12, 100)]);
        $this->actingAs($this->treasurer)->post(route('admin.budget.store'), ['year' => 2027, 'copy_from' => 2026]);
        $copy = BudgetYear::where('year', 2027)->firstOrFail()->lines()->first();
        $this->assertEquals(5000, $copy->budgeted);
        $this->assertSame(array_fill(0, 12, 0), $copy->actuals);

        $this->actingAs($this->treasurer)->post(route('admin.budget.store'), ['year' => 2026])->assertSessionHasErrors('year');
    }

    public function test_budget_save_totals_and_approval_reset(): void
    {
        $budget = BudgetYear::create(['year' => 2026]);

        $this->actingAs($this->treasurer)->put(route('admin.budget.update', 2026), ['notes' => 'Draft', 'lines' => $this->linesPayload()])
            ->assertSessionHasNoErrors();
        $budget->refresh();
        $this->assertCount(2, $budget->lines);
        $this->assertSame(19500.5, $budget->lines[0]->actualTotal());
        $this->assertEquals(['income' => ['budgeted' => 120000.0, 'actual' => 19500.5], 'expense' => ['budgeted' => 60000.0, 'actual' => 10000.0]], $budget->totals());

        $this->actingAs($this->president)->post(route('admin.budget.approve', 2026));
        $this->assertTrue($budget->fresh()->isApproved());

        // Same data again: no change, stays approved.
        $this->actingAs($this->treasurer)->put(route('admin.budget.update', 2026), ['notes' => 'Draft', 'lines' => $this->linesPayload()])
            ->assertSessionHas('success', 'No changes to save.');
        $this->assertTrue($budget->fresh()->isApproved());

        // One amount changed: back to review.
        $lines = $this->linesPayload();
        $lines[1]['actuals'][2] = 5000;
        $this->actingAs($this->treasurer)->put(route('admin.budget.update', 2026), ['notes' => 'Draft', 'lines' => $lines])
            ->assertSessionHas('success', 'Budget saved and sent back for review.');
        $this->assertSame('needs_review', $budget->fresh()->status);
    }

    public function test_budget_validation(): void
    {
        BudgetYear::create(['year' => 2026]);
        $this->actingAs($this->treasurer)->put(route('admin.budget.update', 2026), ['lines' => [
            ['kind' => 'gift', 'name' => '', 'budgeted' => 'abc', 'actuals' => [1, 2]],
        ]])->assertSessionHasErrors(['lines.0.kind', 'lines.0.name', 'lines.0.budgeted', 'lines.0.actuals']);
    }

    public function test_budget_permissions(): void
    {
        BudgetYear::create(['year' => 2026]);

        $this->actingAs($this->treasurer)->post(route('admin.budget.approve', 2026))->assertForbidden();
        $this->actingAs($this->president)->get(route('admin.budget.show', 2026))->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Budget/Show')->where('budget.year', 2026));
        $this->actingAs($this->president)->put(route('admin.budget.update', 2026), ['lines' => []])->assertForbidden();
        $this->actingAs($this->president)->post(route('admin.budget.store'), ['year' => 2030])->assertForbidden();
        foreach ([$this->secretary, $this->member] as $user) {
            $this->actingAs($user)->get(route('admin.budget.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.budget.show', 2026))->assertForbidden();
        }
    }

    public function test_reviewers_see_counts_waiting_for_them(): void
    {
        MeetingMinute::create(['meeting_date' => '2026-12-06', 'title' => 'X']);
        BudgetYear::create(['year' => 2026]);

        $this->actingAs($this->president)->get(route('dashboard'))
            ->assertInertia(fn ($p) => $p
                ->where('auth.toReview.minutes', 1)
                ->where('auth.toReview.budget', 1)
                ->where('stats.minutesToReview', 1));
        $this->actingAs($this->treasurer)->get(route('dashboard'))
            ->assertInertia(fn ($p) => $p->where('auth.toReview.budget', 0)->where('stats.budget.status', 'needs_review'));
    }
}
