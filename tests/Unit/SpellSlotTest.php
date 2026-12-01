<?php

namespace Tests\Unit;

use App\Models\CharacterSpellSlot;
use PHPUnit\Framework\TestCase;

class SpellSlotTest extends TestCase
{
    public function test_new_slot_starts_full(): void
    {
        $slot = new CharacterSpellSlot();
        $slot->adjustCapacity(3);

        $this->assertSame(3, $slot->maximum);
        $this->assertSame(3, $slot->current);
    }

    public function test_capacity_changes_preserve_available_slots(): void
    {
        $slot = new CharacterSpellSlot(['maximum' => 3, 'current' => 1]);
        $slot->exists = true;

        $slot->adjustCapacity(4);
        $this->assertSame(4, $slot->maximum);
        $this->assertSame(2, $slot->current);

        $slot->adjustCapacity(4);
        $this->assertSame(2, $slot->current);

        $slot->adjustCapacity(1);
        $this->assertSame(1, $slot->maximum);
        $this->assertSame(1, $slot->current);
    }
}
