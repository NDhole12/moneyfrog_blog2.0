<?php

use MoneyfrogCore\Hardening;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** DISALLOW_FILE_MODS stays on; only WordPress's own background updater is let through. */
final class BackgroundUpdatesTest extends TestCase
{
    public function testBackgroundUpdaterIsAllowedWhenFileModsAreOff(): void
    {
        self::assertTrue(Hardening::allowBackgroundUpdates(false, 'automatic_updater'));
    }

    #[DataProvider('adminContexts')]
    public function testAdminScreensStayBlocked(mixed $context): void
    {
        self::assertFalse(Hardening::allowBackgroundUpdates(false, $context));
    }

    /** @return array<string,array{mixed}> */
    public static function adminContexts(): array
    {
        return [
            'install or update plugins, themes, core' => ['capability_update_core'],
            'edit files' => ['capability_edit_themes'],
            'language packs' => ['can_install_language_pack'],
            'empty' => [''],
            'not a string' => [null],
        ];
    }

    public function testAnAlreadyAllowedContextIsLeftAlone(): void
    {
        self::assertTrue(Hardening::allowBackgroundUpdates(true, 'capability_update_core'));
    }
}
