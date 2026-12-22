<?php declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vesper\UnitConversion\Dimension;
use Vesper\UnitConversion\FactorUnitPart;
use Vesper\UnitConversion\Registry;
use Vesper\UnitConversion\RegistryBuilder;
use Vesper\UnitConversion\Unit;
use Vesper\UnitConversion\UnitPart;

final class RegistryBuilderTest extends TestCase
{

    protected Registry $registry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry = new Registry();

        RegistryBuilder::registerSiUnit(
            $this->registry,
            'gram',
            ['g', 'gr'],
            new Unit(new UnitPart(1, Dimension::MASS, 1))
        );
    }

    public function test_register_si_unit_base(): void
    {
        $this->assertTrue($this->registry->has('gram'));
    }

    public function test_register_si_unit_base_aliases(): void
    {
        $gram = $this->registry->get('gram');
        $g = $this->registry->get('g');
        $gr = $this->registry->get('gr');

        $this->assertNotNull($gram);
        $this->assertTrue($gram === $g);
        $this->assertTrue($gram === $gr);
    }

    public function test_register_si_unit_prefixes_base(): void
    {
        foreach (RegistryBuilder::$siPrefixes as $prefix) {
            $name = $prefix['name'] . 'gram';

            $this->assertTrue($this->registry->has($name));

            [$factor, $g] = $this->registry->get($name)->getParts();

            $this->assertInstanceOf(FactorUnitPart::class, $factor);
            $this->assertEquals(10 ** $prefix['factor'], $factor->getRatio());

            $this->assertInstanceOf(UnitPart::class, $g);
            $this->assertEquals(1, $g->getRatio());
        }
    }

    public function test_register_si_unit_prefixes_alias(): void
    {
        foreach (RegistryBuilder::$siPrefixes as $prefix) {
            $gram = $this->registry->get($prefix['name'] . 'gram');
            $g = $this->registry->get($prefix['short_name'] . 'g');
            $gr = $this->registry->get($prefix['short_name'] . 'gr');

            $this->assertNotNull($gram);
            $this->assertTrue($gram === $g);
            $this->assertTrue($gram === $gr);
        }
    }

    public function test_registers_powers_of_units(): void
    {
        $registry = RegistryBuilder::build(new Registry());

        foreach ([2, 3] as $power) {
            $this->assertSame($registry->get("meter^$power"), $registry->get("m$power"));

            foreach (RegistryBuilder::$siPrefixes as $prefix) {
                $unit = $registry->get("{$prefix['name']}meter^$power");

                $this->assertNotNull($unit);
                $this->assertSame($unit, $registry->get("{$prefix['short_name']}m$power"));
                $this->assertEqualsWithDelta(1, $unit->getRatio() / (10 ** $prefix['factor']) ** $power, 1e-9);
            }
        }

        foreach (['inch' => 'in', 'foot' => 'ft', 'yard' => 'yd', 'mile' => 'mi', 'rod' => 'rd', 'chain' => 'ch', 'mil' => 'mil'] as $name => $symbol) {
            $this->assertNotNull($registry->get("$name^2"));
            $this->assertSame($registry->get("$name^2"), $registry->get("{$symbol}2"));
        }
    }

    public function test_registers_area_units(): void
    {
        $registry = RegistryBuilder::build(new Registry());

        $this->assertEqualsWithDelta(4046.8564224, $registry->get('acre')->getRatio(), 1e-9);
        $this->assertEquals(10_000, $registry->get('hectare')->getRatio());
    }

    #[DataProvider('symbols')]
    public function test_registers_symbols(string $symbol, string $name): void
    {
        $registry = RegistryBuilder::build(new Registry());

        $this->assertNotNull($registry->get($name));
        $this->assertSame($registry->get($name), $registry->get($symbol));
    }

    public static function symbols(): array
    {
        return [
            ['s', 'second'],
            ['ms', 'millisecond'],
            ['min', 'minute'],
            ['h', 'hour'],
            ['K', 'kelvin'],
            ['l', 'liter'],
            ['L', 'liter'],
            ['ml', 'milliliter'],
            ['mL', 'milliliter'],
            ['A', 'ampere'],
            ['mA', 'milliampere'],
        ];
    }

    public function test_register_si_unit_raises_prefix_to_power_in_name(): void
    {
        $unit = new Unit(new UnitPart(2, Dimension::LENGTH, 2));

        RegistryBuilder::registerSiUnit($this->registry, 'foo^2', ['foo2'], $unit);
        RegistryBuilder::registerSiUnit($this->registry, 'bar*foo^2', [], $unit);

        $this->assertEquals(4e6, $this->registry->get('kilofoo^2')->getRatio());
        $this->assertEquals(4e3, $this->registry->get('kilobar*foo^2')->getRatio());
    }

    public function test_register_si_unit_can_be_overridden(): void
    {
        $builder = new class extends RegistryBuilder {
            public static array $names = [];

            public static function registerSiUnit(Registry $registry, string $name, array $symbols, Unit $unit): void
            {
                self::$names[] = $name;
                parent::registerSiUnit($registry, $name, $symbols, $unit);
            }
        };

        $registry = $builder::build(new Registry());

        $this->assertContains('meter^2', $builder::$names);
        $this->assertEquals(1e6, $registry->get('km2')->getRatio());
    }
}
