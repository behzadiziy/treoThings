<?php

namespace Tests\Feature;

use App\Enums\BoardVisibility;
use App\Livewire\Modals\EditCard;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocalizationAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_switching_persists_renders_rtl_persian_ui_and_switches_back_to_english(): void
    {
        $user = User::factory()->create();
        $board = Board::factory()->create([
            'owner_id' => $user->id,
            'title' => 'SpinLead',
            'visibility' => BoardVisibility::PUBLIC->value,
            'public_token' => 'persian-public-token-1234',
        ]);
        $column = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $user->id,
            'title' => 'To Do',
        ]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $user->id,
            'title' => 'راه اندازی سیستم',
        ]);

        // Reject unsupported locales
        $this->actingAs($user)
            ->post(route('locale.switch', 'fr'))
            ->assertNotFound();

        // Switch to Persian
        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('locale.switch', 'fa'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('locale', 'fa')
            ->assertCookie('locale', 'fa');

        $this->assertSame('fa', $user->fresh()->locale);

        // Dashboard renders RTL HTML, Vazirmatn font, and Persian strings
        $dashboardResponse = $this->actingAs($user)->get(route('dashboard'));
        $dashboardResponse->assertOk()
            ->assertSee('<html lang="fa" dir="rtl">', false)
            ->assertSee('vazirmatn', false)
            ->assertSee('پیشخوان')
            ->assertSee('بورد جدید')
            ->assertSee('فضاهای کاری');

        // Workspaces and Friends pages render Persian strings
        $this->actingAs($user)->get(route('workspaces.index'))
            ->assertOk()
            ->assertSee('ایجاد فضای کاری')
            ->assertSee('فضاهای کاری شما');

        $this->actingAs($user)->get(route('friends.index'))
            ->assertOk()
            ->assertSee('دوستان و همکاران')
            ->assertSee('افزودن دوست جدید');

        // Board page & Public read-only page render Persian strings
        $this->actingAs($user)->get(route('boards.show', $board))
            ->assertOk()
            ->assertSee('منوی بورد')
            ->assertSee('افزودن ستون')
            ->assertSee('راه اندازی سیستم');

        $this->get(route('boards.public.show', $board->public_token))
            ->assertOk()
            ->assertSee('<html lang="fa" dir="rtl">', false)
            ->assertSee('عمومی (فقط خواندنی)');

        // EditCard modal renders localized labels when app locale is fa
        Livewire::actingAs($user)
            ->test(EditCard::class, ['card' => $card])
            ->assertSee('ویرایش کارت')
            ->assertSee('جزئیات')
            ->assertSee('اولویت')
            ->assertSee('ذخیره تغییرات');

        // Switch back to English
        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('locale.switch', 'en'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('locale', 'en');

        $this->assertSame('en', $user->fresh()->locale);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Dashboard')
            ->assertSee('New Board');
    }

    public function test_board_layout_prevents_overflow_uses_fixed_column_dropdowns_and_scrollable_modal(): void
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $user->id]);
        $column = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $user->id,
            'title' => 'Done',
        ]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $user->id,
            'title' => 'Check UI alignment',
        ]);

        $boardHtml = $this->actingAs($user)->get(route('boards.show', $board))
            ->assertOk()
            ->getContent();

        // Outer app container constrains viewport width cleanly
        $this->assertStringContainsString('w-full max-w-full overflow-x-hidden', $boardHtml);
        // Column container no longer clips fixed dropdown menus with overflow-hidden
        $this->assertStringNotContainsString('w-[295px] overflow-hidden', $boardHtml);
        // Column dropdown activates fixed viewport positioning
        $this->assertStringContainsString('fixedMode: true', $boardHtml);
        // Board Menu stays non-wrapping inside header
        $this->assertStringContainsString('shrink-0 whitespace-nowrap', $boardHtml);

        // Modal wrapper caps height and provides internal scrolling + aligned title checkbox
        Livewire::actingAs($user)
            ->test(EditCard::class, ['card' => $card])
            ->assertSeeHtml('max-h-[86vh]')
            ->assertSeeHtml('overflow-y-auto kanban-scroll')
            ->assertSeeHtml('mt-1 flex items-center gap-3');
    }
}
