<?php

namespace Database\Seeders;

use App\Enums\BugEnvironment;
use App\Enums\BugSeverity;
use App\Enums\Criticality;
use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Enums\SprintStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Models\WorkItem;
use App\Services\BoardTransitionService;
use App\Services\BugRoutingService;
use App\Services\ItemKeyGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $keyGen = app(ItemKeyGenerator::class);
        $transitions = app(BoardTransitionService::class);
        $bugRouter = app(BugRoutingService::class);

        // One demo user per role (password: "password")
        $admin = User::create([
            'name' => 'Alice Admin',
            'email' => 'admin@trackflow.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
        ]);

        $pm = User::create([
            'name' => 'Priya Manager',
            'email' => 'pm@trackflow.test',
            'password' => Hash::make('password'),
            'role' => UserRole::ProjectManager,
        ]);

        $po = User::create([
            'name' => 'Omar Owner',
            'email' => 'po@trackflow.test',
            'password' => Hash::make('password'),
            'role' => UserRole::ProductOwner,
        ]);

        $dev = User::create([
            'name' => 'Devon Coder',
            'email' => 'dev@trackflow.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Developer,
        ]);

        $qa = User::create([
            'name' => 'Quinn Tester',
            'email' => 'qa@trackflow.test',
            'password' => Hash::make('password'),
            'role' => UserRole::QA,
        ]);

        // 1. Formal Active Project (visible to all 5 demo users)
        $portal = Project::create([
            'key' => 'TMP',
            'name' => 'TrackFlow Customer Portal',
            'objective' => 'Deliver client-facing ordering, billing, and support tracking with SLA compliance.',
            'team_size' => 6,
            'duration_weeks' => 16,
            'has_external_customer' => true,
            'has_contract' => true,
            'criticality' => Criticality::High,
            'suggested_profile' => ProjectProfile::Formal,
            'profile' => ProjectProfile::Formal,
            'status' => ProjectStatus::Active,
            'created_by' => $pm->id,
        ]);

        $portal->members()->sync([$admin->id, $pm->id, $po->id, $dev->id, $qa->id]);

        foreach (ItemStatus::ordered() as $status) {
            $portal->boardColumns()->create([
                'status' => $status,
                'wip_limit' => match ($status) {
                    ItemStatus::InProgress => 2,
                    ItemStatus::Review => 3,
                    default => null,
                },
                'position' => $status->position(),
            ]);
        }

        $sprint1 = Sprint::create([
            'project_id' => $portal->id,
            'name' => 'Sprint 1 — Foundation',
            'goal' => 'Set up auth, role policies, and project workspace.',
            'start_date' => now()->subDays(28)->toDateString(),
            'end_date' => now()->subDays(15)->toDateString(),
            'status' => SprintStatus::Completed,
            'capacity_points' => 18,
            'started_at' => now()->subDays(28),
            'completed_at' => now()->subDays(15),
        ]);

        $sprint2 = Sprint::create([
            'project_id' => $portal->id,
            'name' => 'Sprint 2 — Checkout & Board',
            'goal' => 'Ship invoice checkout flow and complete QA regression.',
            'start_date' => now()->subDays(6)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => SprintStatus::Active,
            'capacity_points' => 18,
            'over_capacity_note' => 'Extra 2 pts approved for urgent payment retry fix.',
            'started_at' => now()->subDays(6),
        ]);

        $sprint3 = Sprint::create([
            'project_id' => $portal->id,
            'name' => 'Sprint 3 — Reporting',
            'goal' => 'Add downloadable monthly customer PDF reports.',
            'start_date' => now()->addDays(8)->toDateString(),
            'end_date' => now()->addDays(21)->toDateString(),
            'status' => SprintStatus::Planned,
        ]);

        $epicAuth = WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'type' => ItemType::Epic,
            'title' => 'Customer Checkout & Billing',
            'description' => 'End-to-end payment, invoice, and receipt experience.',
            'priority' => ItemPriority::High,
            'reporter_id' => $po->id,
            'status' => ItemStatus::InProgress,
            'backlog_order' => 1,
            'status_changed_at' => now()->subDays(10),
        ]);

        $doneItem = WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'epic_id' => $epicAuth->id,
            'sprint_id' => $sprint1->id,
            'type' => ItemType::Story,
            'title' => 'Role-based login & session security',
            'acceptance_criteria' => 'Users redirect to dashboard based on role; logout invalidates session.',
            'story_points' => 5,
            'priority' => ItemPriority::High,
            'assignee_id' => $dev->id,
            'reporter_id' => $po->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 2,
            'status_changed_at' => now()->subDays(25),
        ]);
        $transitions->move($doneItem, ItemStatus::InProgress, $dev, now()->subDays(24));
        $transitions->move($doneItem, ItemStatus::Done, $qa, now()->subDays(18));

        // Sprint 2 active items (3 in_progress => intentionally over WIP limit of 2!)
        $paymentStory = WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'epic_id' => $epicAuth->id,
            'sprint_id' => $sprint2->id,
            'type' => ItemType::Story,
            'title' => 'Apply discount promo code on checkout',
            'acceptance_criteria' => 'Valid codes reduce total; expired codes show clear error.',
            'story_points' => 5,
            'priority' => ItemPriority::High,
            'assignee_id' => $dev->id,
            'reporter_id' => $po->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 3,
            'status_changed_at' => now()->subDays(6),
        ]);
        $transitions->move($paymentStory, ItemStatus::InProgress, $dev, now()->subDays(5));

        $webhookTask = WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'epic_id' => $epicAuth->id,
            'sprint_id' => $sprint2->id,
            'type' => ItemType::Task,
            'title' => 'Verify Stripe webhook signature retry queue',
            'story_points' => 5,
            'priority' => ItemPriority::High,
            'assignee_id' => $dev->id,
            'reporter_id' => $pm->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 4,
            'status_changed_at' => now()->subDays(6),
        ]);
        $transitions->move($webhookTask, ItemStatus::InProgress, $dev, now()->subDays(6));
        // Blocked > 3 working days (9 calendar days guarantees >= 5 working days!)
        $transitions->block($webhookTask, 'Waiting for staging webhook secret from client IT', $pm, now()->subDays(9));

        $reopenedItem = WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'epic_id' => $epicAuth->id,
            'sprint_id' => $sprint2->id,
            'type' => ItemType::Story,
            'title' => 'Email invoice PDF receipt after payment',
            'story_points' => 3,
            'priority' => ItemPriority::Medium,
            'assignee_id' => $qa->id,
            'reporter_id' => $po->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 5,
            'status_changed_at' => now()->subDays(5),
        ]);
        $transitions->move($reopenedItem, ItemStatus::InProgress, $dev, now()->subDays(4));
        $transitions->move($reopenedItem, ItemStatus::Done, $qa, now()->subDays(3));
        $transitions->move($reopenedItem, ItemStatus::InProgress, $qa, now()->subDays(2));

        $reviewItem = WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'epic_id' => $epicAuth->id,
            'sprint_id' => $sprint2->id,
            'type' => ItemType::Task,
            'title' => 'Add audit log for billing address edits',
            'story_points' => 2,
            'priority' => ItemPriority::Medium,
            'assignee_id' => $dev->id,
            'reporter_id' => $po->id,
            'status' => ItemStatus::Review,
            'backlog_order' => 6,
            'status_changed_at' => now()->subDay(),
        ]);

        // Sprint 3 planned item
        WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'sprint_id' => $sprint3->id,
            'type' => ItemType::Story,
            'title' => 'Export monthly usage summary CSV',
            'story_points' => 5,
            'priority' => ItemPriority::Medium,
            'assignee_id' => null,
            'reporter_id' => $po->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 7,
            'status_changed_at' => now(),
        ]);

        // Backlog items
        WorkItem::create([
            'project_id' => $portal->id,
            'key' => $keyGen->nextForProject($portal),
            'type' => ItemType::Story,
            'title' => 'Self-service VAT ID validation',
            'story_points' => 3,
            'priority' => ItemPriority::Low,
            'reporter_id' => $po->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 8,
            'status_changed_at' => now(),
        ]);

        // Seed realistic Bug Reports using BugRoutingService so routing + notifications are genuine!
        $bugRouter->report($portal, [
            'title' => 'Expired promo code returns HTTP 500 at checkout',
            'severity' => BugSeverity::S1,
            'environment' => BugEnvironment::Production->value,
            'steps' => "1. Add item to cart\n2. Enter EXPIRED2026\n3. Click Apply",
            'expected_result' => 'Shows validation message that promo code has expired.',
            'actual_result' => 'Checkout page throws HTTP 500 server error.',
            'related_item_id' => $paymentStory->id,
        ], $qa);

        $bugRouter->report($portal, [
            'title' => 'Invoice table truncates tax column on narrow laptop screens',
            'severity' => BugSeverity::S2,
            'environment' => BugEnvironment::UserTesting->value,
            'steps' => "1. Open Invoices\n2. Resize browser to 1024px wide",
            'expected_result' => 'All columns remain legible with horizontal scroll.',
            'actual_result' => 'Tax column clips silently.',
            'related_item_id' => $reviewItem->id,
        ], $qa);

        $bugRouter->report($portal, [
            'title' => 'Footer copyright year alignment slightly off on Safari',
            'severity' => BugSeverity::S3,
            'environment' => BugEnvironment::Staging->value,
            'steps' => "1. Open portal in Safari\n2. Scroll to footer",
            'expected_result' => 'Centered copyright text.',
            'actual_result' => 'Shifted 4px right.',
            'related_item_id' => null,
        ], $qa);

        // 2. Standard Active Project (NOT assigned to Quinn QA to demonstrate policy visibility)
        $ops = Project::create([
            'key' => 'OPS',
            'name' => 'Internal Ops Automation',
            'objective' => 'Automate weekly warehouse reconciliation reports.',
            'team_size' => 5,
            'duration_weeks' => 10,
            'has_external_customer' => false,
            'has_contract' => false,
            'criticality' => Criticality::Medium,
            'suggested_profile' => ProjectProfile::Standard,
            'profile' => ProjectProfile::Standard,
            'status' => ProjectStatus::Active,
            'created_by' => $pm->id,
        ]);
        $ops->members()->sync([$admin->id, $pm->id, $po->id, $dev->id]);

        foreach (ItemStatus::ordered() as $status) {
            $ops->boardColumns()->create([
                'status' => $status,
                'wip_limit' => $status === ItemStatus::InProgress ? 3 : null,
                'position' => $status->position(),
            ]);
        }

        WorkItem::create([
            'project_id' => $ops->id,
            'key' => $keyGen->nextForProject($ops),
            'type' => ItemType::Story,
            'title' => 'Schedule nightly CSV import job',
            'story_points' => 3,
            'priority' => ItemPriority::Medium,
            'assignee_id' => $dev->id,
            'reporter_id' => $pm->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 1,
            'status_changed_at' => now(),
        ]);

        // 3. Lite Draft Project (hides Sprints page; NOT assigned to Dev or QA)
        $lite = Project::create([
            'key' => 'FIX',
            'name' => 'Docs Landing Refresh',
            'objective' => 'Quick copy and screenshot refresh for onboarding docs.',
            'team_size' => 2,
            'duration_weeks' => 4,
            'has_external_customer' => false,
            'has_contract' => false,
            'criticality' => Criticality::Low,
            'suggested_profile' => ProjectProfile::Lite,
            'profile' => ProjectProfile::Lite,
            'status' => ProjectStatus::Draft,
            'created_by' => $pm->id,
        ]);
        $lite->members()->sync([$admin->id, $pm->id, $po->id]);

        foreach (ItemStatus::ordered() as $status) {
            $lite->boardColumns()->create([
                'status' => $status,
                'wip_limit' => null,
                'position' => $status->position(),
            ]);
        }

        WorkItem::create([
            'project_id' => $lite->id,
            'key' => $keyGen->nextForProject($lite),
            'type' => ItemType::Task,
            'title' => 'Update quickstart install commands',
            'story_points' => 1,
            'priority' => ItemPriority::Low,
            'assignee_id' => $po->id,
            'reporter_id' => $pm->id,
            'status' => ItemStatus::Todo,
            'backlog_order' => 1,
            'status_changed_at' => now(),
        ]);
    }
}
