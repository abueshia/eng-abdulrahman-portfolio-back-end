<?php

/**
 * ProjectListingOrderTest
 *
 * Verifies public GET /api/v1/projects ordering rules, resource fields,
 * pagination & filter stability, cache invalidation on project updates/toggles,
 * and updated_at preservation during admin reordering.
 *
 * Runs against the dedicated test database configured in phpunit.xml.
 */

declare(strict_types=1);

namespace Tests\Feature\API;

use App\DTOs\ProjectData;
use App\Enums\ProjectStatusEnum;
use App\Enums\ProjectTypeEnum;
use App\Models\Category;
use App\Models\Project;
use App\Models\Technology;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\Support\PortfolioCache;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectListingOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * Featured projects appear first ordered by updated_at ASC (earliest updated first),
     * followed by non-featured projects newest-first via COALESCE(completed_at, created_at) DESC, then id DESC.
     * Both list and detail ProjectResource payloads include boolean is_featured and ISO-8601 updated_at.
     */
    public function test_featured_projects_appear_first_ordered_by_updated_at_ascending_then_non_featured_newest_first(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        // 3 featured projects: earliest updated_at must appear first even if sort_order/completed_at are newer on others.
        $featuredMiddle = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => true,
            'sort_order' => 2,
            'completed_at' => '2025-05-01',
        ]);
        $featuredLatest = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => true,
            'sort_order' => 1,
            'completed_at' => '2026-02-01',
        ]);
        $featuredEarliest = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => true,
            'sort_order' => 99,
            'completed_at' => '2023-01-01',
        ]);

        DB::table('projects')->where('id', $featuredEarliest->id)->update(['updated_at' => '2026-11-26 10:00:00']);
        DB::table('projects')->where('id', $featuredMiddle->id)->update(['updated_at' => '2026-11-26 11:00:00']);
        DB::table('projects')->where('id', $featuredLatest->id)->update(['updated_at' => '2026-11-26 12:00:00']);

        // 5 non-featured projects testing COALESCE(completed_at, created_at) DESC and id DESC tie-breaker.
        $nonFeaturedOldest = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
            'sort_order' => 1, // Must be ignored in public list ordering
            'completed_at' => '2024-01-01',
        ]);
        $nonFeaturedTieOlderId = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
            'sort_order' => 10,
            'completed_at' => '2025-06-15',
        ]);
        $nonFeaturedTieNewerId = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
            'sort_order' => 20,
            'completed_at' => '2025-06-15',
        ]);
        $nonFeaturedMid = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
            'sort_order' => 30,
            'completed_at' => '2025-03-01',
        ]);
        $nonFeaturedNullCompleted = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
            'sort_order' => 40,
            'completed_at' => null,
        ]);

        DB::table('projects')->where('id', $nonFeaturedOldest->id)->update(['created_at' => '2026-01-01 00:00:00']);
        DB::table('projects')->where('id', $nonFeaturedNullCompleted->id)->update(['created_at' => '2026-10-01 15:00:00']);

        $response = $this->getJson('/api/v1/projects?lang=en&per_page=50')->assertOk();
        $items = $response->json('data');

        $expectedOrder = [
            $featuredEarliest->id,
            $featuredMiddle->id,
            $featuredLatest->id,
            $nonFeaturedNullCompleted->id,
            $nonFeaturedTieNewerId->id,
            $nonFeaturedTieOlderId->id,
            $nonFeaturedMid->id,
            $nonFeaturedOldest->id,
        ];

        $this->assertSame($expectedOrder, array_column($items, 'id'));

        $expectedIso = Project::query()
            ->whereIn('id', $expectedOrder)
            ->get()
            ->keyBy('id')
            ->map(static fn (Project $project): ?string => $project->updated_at?->toIso8601String());

        foreach ($items as $item) {
            $this->assertArrayHasKey('is_featured', $item);
            $this->assertIsBool($item['is_featured']);
            $this->assertArrayHasKey('updated_at', $item);
            $this->assertSame($expectedIso[$item['id']], $item['updated_at']);
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/', (string) $item['updated_at']);
        }

        // Verify detail endpoint (GET /api/v1/projects/{slug}) and related_projects also expose is_featured & ISO-8601 updated_at.
        $detail = $this->getJson("/api/v1/projects/{$featuredEarliest->slug}?lang=en")
            ->assertOk()
            ->json('data');

        $this->assertTrue($detail['is_featured']);
        $this->assertSame($expectedIso[$featuredEarliest->id], $detail['updated_at']);
        $this->assertNotEmpty($detail['related_projects']);

        foreach ($detail['related_projects'] as $related) {
            $this->assertArrayHasKey('is_featured', $related);
            $this->assertIsBool($related['is_featured']);
            $this->assertArrayHasKey('updated_at', $related);
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/', (string) $related['updated_at']);
        }
    }

    /**
     * The ?featured=1 filter continues returning only featured projects in updated_at ASC order.
     */
    public function test_featured_filter_returns_only_featured_projects_in_updated_at_ascending_order(): void
    {
        $fSecond = Project::factory()->create(['is_featured' => true, 'sort_order' => 1]);
        $fFirst = Project::factory()->create(['is_featured' => true, 'sort_order' => 5]);
        $fThird = Project::factory()->create(['is_featured' => true, 'sort_order' => 2]);
        Project::factory()->create(['is_featured' => false, 'completed_at' => '2026-11-01']);

        DB::table('projects')->where('id', $fFirst->id)->update(['updated_at' => '2026-11-20 08:00:00']);
        DB::table('projects')->where('id', $fSecond->id)->update(['updated_at' => '2026-11-21 08:00:00']);
        DB::table('projects')->where('id', $fThird->id)->update(['updated_at' => '2026-11-22 08:00:00']);

        $response = $this->getJson('/api/v1/projects?featured=1&lang=en')->assertOk();

        $this->assertSame(3, $response->json('pagination.total_items'));
        $this->assertSame([$fFirst->id, $fSecond->id, $fThird->id], array_column($response->json('data'), 'id'));
    }

    /**
     * Ordering remains deterministic across pages and under type, category, and technology filters.
     */
    public function test_ordering_is_consistent_across_pages_and_with_type_category_and_technology_filters(): void
    {
        $saasCat = Category::factory()->create(['slug' => 'saas-platforms', 'is_active' => true]);
        $webCat = Category::factory()->create(['slug' => 'web-platforms', 'is_active' => true]);
        $laravel = Technology::factory()->create(['slug' => 'laravel-framework', 'is_active' => true]);
        $react = Technology::factory()->create(['slug' => 'react-ui', 'is_active' => true]);

        $fOldest = Project::factory()->create([
            'category_id' => $saasCat->id,
            'project_type' => ProjectTypeEnum::Saas,
            'is_featured' => true,
            'completed_at' => '2024-01-01',
        ]);
        $fNewer = Project::factory()->create([
            'category_id' => $saasCat->id,
            'project_type' => ProjectTypeEnum::Saas,
            'is_featured' => true,
            'completed_at' => '2025-01-01',
        ]);
        $nfLatestSaas = Project::factory()->create([
            'category_id' => $saasCat->id,
            'project_type' => ProjectTypeEnum::Saas,
            'is_featured' => false,
            'completed_at' => '2026-05-01',
        ]);
        $nfOlderSaas = Project::factory()->create([
            'category_id' => $webCat->id,
            'project_type' => ProjectTypeEnum::Saas,
            'is_featured' => false,
            'completed_at' => '2025-04-01',
        ]);
        $nfWebOnly = Project::factory()->create([
            'category_id' => $webCat->id,
            'project_type' => ProjectTypeEnum::WebApp,
            'is_featured' => false,
            'completed_at' => '2026-08-01',
        ]);

        DB::table('projects')->where('id', $fOldest->id)->update(['updated_at' => '2026-11-10 09:00:00']);
        DB::table('projects')->where('id', $fNewer->id)->update(['updated_at' => '2026-11-15 09:00:00']);

        foreach ([$fOldest, $fNewer, $nfLatestSaas] as $project) {
            $project->technologies()->sync([$laravel->id]);
        }
        $nfOlderSaas->technologies()->sync([$react->id]);
        $nfWebOnly->technologies()->sync([$laravel->id, $react->id]);

        // Unfiltered per_page=2 pagination must match full list IDs exactly.
        $allIds = array_column($this->getJson('/api/v1/projects?lang=en&per_page=50')->assertOk()->json('data'), 'id');
        $this->assertSame([$fOldest->id, $fNewer->id, $nfWebOnly->id, $nfLatestSaas->id, $nfOlderSaas->id], $allIds);

        $paginatedIds = $this->collectAllPaginatedIds('/api/v1/projects?lang=en&per_page=2');
        $this->assertSame($allIds, $paginatedIds);

        // ?type=saas across pages
        $this->assertSame(
            [$fOldest->id, $fNewer->id, $nfLatestSaas->id, $nfOlderSaas->id],
            $this->collectAllPaginatedIds('/api/v1/projects?lang=en&type=saas&per_page=2')
        );

        // ?category=saas-platforms across pages
        $this->assertSame(
            [$fOldest->id, $fNewer->id, $nfLatestSaas->id],
            $this->collectAllPaginatedIds('/api/v1/projects?lang=en&category=saas-platforms&per_page=2')
        );

        // ?technology=laravel-framework across pages
        $this->assertSame(
            [$fOldest->id, $fNewer->id, $nfWebOnly->id, $nfLatestSaas->id],
            $this->collectAllPaginatedIds('/api/v1/projects?lang=en&technology=laravel-framework&per_page=2')
        );
    }

    /**
     * Updating a featured project or toggling featured bumps cache and reflects immediately in public ordering.
     */
    public function test_updating_or_toggling_project_flushes_cache_and_updates_public_order_immediately(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        $featuredFirst = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => true,
            'title' => ['ar' => 'أول مميز', 'en' => 'First Featured'],
            'completed_at' => '2025-01-01',
        ]);
        $featuredSecond = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => true,
            'title' => ['ar' => 'ثاني مميز', 'en' => 'Second Featured'],
            'completed_at' => '2025-02-01',
        ]);
        $standardProject = Project::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
            'completed_at' => '2026-01-01',
        ]);

        DB::table('projects')->where('id', $featuredFirst->id)->update(['updated_at' => '2026-11-01 10:00:00']);
        DB::table('projects')->where('id', $featuredSecond->id)->update(['updated_at' => '2026-11-02 10:00:00']);

        $cache = app(PortfolioCache::class);
        $projectService = app(ProjectService::class);

        // Warm list + detail cache & capture initial ETag.
        $initialList = $this->getJson('/api/v1/projects?lang=en&per_page=10')->assertOk();
        $this->assertSame([$featuredFirst->id, $featuredSecond->id, $standardProject->id], array_column($initialList->json('data'), 'id'));

        $initialDetail = $this->getJson("/api/v1/projects/{$featuredFirst->slug}?lang=en")->assertOk();
        $initialEtag = $initialDetail->headers->get('ETag');
        $versionBeforeUpdate = $cache->version(ProjectService::CACHE_MODULE);

        // Updating featuredFirst moves it AFTER featuredSecond (its updated_at becomes newest among featured).
        $this->travel(5)->seconds();

        $projectService->update($featuredFirst->fresh(), ProjectData::fromArray([
            'category_id' => $category->id,
            'slug' => $featuredFirst->slug,
            'title' => ['ar' => 'أول مميز محدث', 'en' => 'First Featured Updated'],
            'short_description' => ['ar' => 'ملخص محدث', 'en' => 'Updated short description'],
            'description' => ['ar' => 'وصف محدث', 'en' => 'Updated full description'],
            'project_type' => ProjectTypeEnum::FullStack->value,
            'status' => ProjectStatusEnum::Published->value,
            'completed_at' => '2025-01-01',
            'is_featured' => true,
            'is_active' => true,
        ]));

        $versionAfterUpdate = $cache->version(ProjectService::CACHE_MODULE);
        $this->assertGreaterThan($versionBeforeUpdate, $versionAfterUpdate);

        $afterUpdateList = $this->getJson('/api/v1/projects?lang=en&per_page=10')->assertOk();
        $this->assertSame([$featuredSecond->id, $featuredFirst->id, $standardProject->id], array_column($afterUpdateList->json('data'), 'id'));

        $afterUpdateDetail = $this->getJson("/api/v1/projects/{$featuredFirst->slug}?lang=en")->assertOk();
        $this->assertSame('First Featured Updated', $afterUpdateDetail->json('data.title'));
        $this->assertNotSame($initialEtag, $afterUpdateDetail->headers->get('ETag'));

        // Toggling standardProject to featured bumps cache again and puts it at the end of featured projects.
        $this->travel(5)->seconds();
        $projectService->toggleFeatured($standardProject->fresh());

        $this->assertGreaterThan($versionAfterUpdate, $cache->version(ProjectService::CACHE_MODULE));

        $afterToggleList = $this->getJson('/api/v1/projects?lang=en&per_page=10')->assertOk();
        $this->assertSame([$featuredSecond->id, $featuredFirst->id, $standardProject->id], array_column($afterToggleList->json('data'), 'id'));
    }

    /**
     * Admin drag-and-drop reorder must update sort_order without modifying updated_at or public featured order.
     */
    public function test_admin_reorder_does_not_change_updated_at_or_public_featured_order(): void
    {
        $this->refreshApplicationWithLocale('en');
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->seed(RoleSeeder::class);
        $superAdmin = User::factory()->create(['is_admin' => true]);
        $superAdmin->assignRole('Super admin');

        $p1 = Project::factory()->create(['is_featured' => true, 'sort_order' => 1]);
        $p2 = Project::factory()->create(['is_featured' => true, 'sort_order' => 2]);

        DB::table('projects')->where('id', $p1->id)->update(['updated_at' => '2026-01-01 08:00:00']);
        DB::table('projects')->where('id', $p2->id)->update(['updated_at' => '2026-01-05 08:00:00']);

        $p1TimestampBefore = $p1->fresh()->updated_at?->toIso8601String();
        $p2TimestampBefore = $p2->fresh()->updated_at?->toIso8601String();

        $this->actingAs($superAdmin, 'admin')
            ->postJson('/en/admin/project/reorder/save', [
                'items' => [$p2->id, $p1->id],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame(1, $p2->fresh()->sort_order);
        $this->assertSame(2, $p1->fresh()->sort_order);
        $this->assertSame($p1TimestampBefore, $p1->fresh()->updated_at?->toIso8601String());
        $this->assertSame($p2TimestampBefore, $p2->fresh()->updated_at?->toIso8601String());

        // Direct ProjectService::reorder() must preserve updated_at too.
        app(ProjectService::class)->reorder([$p1->id, $p2->id]);

        $this->assertSame(1, $p1->fresh()->sort_order);
        $this->assertSame(2, $p2->fresh()->sort_order);
        $this->assertSame($p1TimestampBefore, $p1->fresh()->updated_at?->toIso8601String());
        $this->assertSame($p2TimestampBefore, $p2->fresh()->updated_at?->toIso8601String());

        // Public listing order stays anchored to updated_at ASC regardless of sort_order changes.
        $publicIds = array_column($this->getJson('/api/v1/projects?lang=en&per_page=10')->assertOk()->json('data'), 'id');
        $this->assertSame([$p1->id, $p2->id], $publicIds);
    }

    /**
     * Follow pagination.next_page_url across every page and return concatenated project IDs.
     *
     * @return array<int, int>
     */
    private function collectAllPaginatedIds(string $initialUrl): array
    {
        $ids = [];
        $nextUrl = $initialUrl;
        $guard = 0;

        while ($nextUrl !== '' && $guard < 20) {
            $guard++;
            $response = $this->getJson($nextUrl)->assertOk();
            foreach ($response->json('data') as $item) {
                $ids[] = (int) $item['id'];
            }
            $nextUrl = (string) $response->json('pagination.next_page_url');
        }

        return $ids;
    }
}
