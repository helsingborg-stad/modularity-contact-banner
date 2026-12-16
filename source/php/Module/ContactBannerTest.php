<?php

declare(strict_types=1);

namespace Modularity {
    class Module
    {
        public int $ID = 1;
        public array $fields = [];

        protected function getFields(): array
        {
            return $this->fields;
        }
    }
}

namespace Modularity\Helper {
    class WpService
    {
        public static \WpService\WpService $service;

        public static function get(): \WpService\WpService
        {
            return self::$service;
        }
    }
}

namespace {
    function sanitize_title(string $title): string
    {
        return $title;
    }

    function __(string $text, string $domain): string
    {
        return $text;
    }
}

namespace ModularityContactBanner\Module {
    use Modularity\Helper\WpService;
    use PHPUnit\Framework\TestCase;
    use WpService\Implementations\FakeWpService;

    class ContactBannerTest extends TestCase
    {
        public function testPreviewReadsModuleFieldsWithoutRequiringCtaRows(): void
        {
            WpService::$service = new FakeWpService(['applyFilters' => 'arrow_forward']);
            $module = new ContactBanner();
            $module->fields = [
                'mod_contactbanner_main_content' => 'Unsaved text',
                'mod_contactbanner_cta_list' => false,
            ];

            $data = $module->data();

            self::assertSame('Unsaved text', $data['mainContent']);
            self::assertSame([], $data['ctaList']);
        }

        public function testCtaIconUsesFilteredValue(): void
        {
            $service = new FakeWpService(['applyFilters' => 'custom_icon']);
            WpService::$service = $service;

            $data = (new ContactBanner())->data();

            self::assertSame('custom_icon', $data['ctaIcon']);
            self::assertSame(
                [['Modularity/ContactBanner/ctaIcon', 'arrow_forward']],
                $service->methodCalls['applyFilters']
            );
        }

        public function testCtaIconUsesDefaultWhenFilterLeavesItUnchanged(): void
        {
            WpService::$service = new FakeWpService([
                'applyFilters' => static fn (string $hook, mixed $value): mixed => $value,
            ]);

            self::assertSame('arrow_forward', (new ContactBanner())->data()['ctaIcon']);
        }
    }
}
