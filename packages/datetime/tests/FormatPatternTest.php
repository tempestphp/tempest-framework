<?php

declare(strict_types=1);

namespace Tempest\DateTime\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tempest\DateTime\FormatPattern;
use Tempest\DateTime\Timestamp;
use Tempest\DateTime\Timezone;
use Tempest\Intl\Locale;

use function locale_set_default;

final class FormatPatternTest extends TestCase
{
    use DateTimeTestTrait;

    #[Test]
    public function default(): void
    {
        $this->assertSame(FormatPattern::ISO8601, FormatPattern::default());
    }

    public static function provide_machine_readable_patterns(): iterable
    {
        yield [FormatPattern::ISO8601, '2024-02-04T13:00:00.123Z'];
        yield [FormatPattern::ISO8601_WITHOUT_MICROSECONDS, '2024-02-04T13:00:00Z'];
        yield [FormatPattern::SQL_DATE, '2024-02-04'];
        yield [FormatPattern::SQL_DATE_TIME, '2024-02-04 13:00:00'];
        yield [FormatPattern::XML_RPC, '20240204T13:00:00'];
        yield [FormatPattern::ISO_ORDINAL_DATE, '2024-035'];
        yield [FormatPattern::JULIAN_DAY, '2024 035'];
        yield [FormatPattern::RFC3339, '2024-02-04T13:00:00.123Z'];
        yield [FormatPattern::RFC3339_WITHOUT_MICROSECONDS, '2024-02-04T13:00:00Z'];
        yield [FormatPattern::LOG_TIMESTAMP, '2024-02-04 13:00:00,123'];
    }

    #[DataProvider('provide_machine_readable_patterns')]
    #[Test]
    public function machine_readable_patterns_ignore_the_default_locale(FormatPattern $pattern, string $expected): void
    {
        $timestamp = Timestamp::fromParts(1_707_051_600, 123_000_000);

        foreach (['ar_EG', 'fa_IR', 'bn_BD'] as $locale) {
            locale_set_default($locale);

            $this->assertSame($expected, $timestamp->format($pattern, Timezone::UTC));
        }
    }

    #[Test]
    public function machine_readable_patterns_honour_an_explicit_locale(): void
    {
        $timestamp = Timestamp::fromParts(1_707_051_600);

        $this->assertSame('٢٠٢٤-٠٢-٠٤ ١٣:٠٠:٠٠', $timestamp->format(FormatPattern::SQL_DATE_TIME, Timezone::UTC, Locale::ARABIC_EGYPT));
    }

    #[TestWith(['2024-02-04 13:00:00'])]
    #[TestWith(['٢٠٢٤-٠٢-٠٤ ١٣:٠٠:٠٠'])]
    #[Test]
    public function machine_readable_patterns_parse_latin_and_local_digits(string $value): void
    {
        locale_set_default('ar_EG');

        $this->assertSame(1_707_051_600, Timestamp::fromPattern($value, FormatPattern::SQL_DATE_TIME, Timezone::UTC)->getSeconds());
    }

    #[Test]
    public function display_patterns_follow_the_default_locale(): void
    {
        locale_set_default('fr_FR');

        $timestamp = Timestamp::fromParts(1_707_051_600);

        $this->assertSame('dimanche, février 04, 2024 13:00:00', $timestamp->format(FormatPattern::FULL_DATE_TIME, Timezone::UTC));
    }
}
