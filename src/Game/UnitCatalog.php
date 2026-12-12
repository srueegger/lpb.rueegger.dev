<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Ships and defenses with their base values from the Void Pioneers wiki
 * (https://voidpioneers.miraheze.org/wiki/Ships and /wiki/Defense).
 *
 * German names follow the in-game tech tree. English names and common short forms
 * are accepted as aliases. "Großer Schildgenerator" is shown in Swiss spelling.
 */
final class UnitCatalog
{
    /** @var array<string, Unit> */
    private array $units = [];

    /** @var array<string, string> lower-case name or alias => key */
    private array $index = [];

    public function __construct()
    {
        foreach (self::definitions() as $unit) {
            $this->units[$unit->key] = $unit;
            foreach ([$unit->name, ...$unit->aliases] as $name) {
                $this->index[mb_strtolower($name)] = $unit->key;
            }
        }
    }

    /** @return list<Unit> */
    private static function definitions(): array
    {
        return [
            // key, name, ship, firepower, shield, structure, speed, capacity, consumption, drive, aliases
            new Unit('cs5', 'Frachtschiff CS-5', true, 60, 120, 4_000, 5_000, 5_000, 2.88, 'drive', ['CS-5', 'Cargo Ship CS-5']),
            new Unit('cs25', 'Frachtschiff CS-25', true, 120, 250, 10_000, 7_500, 25_000, 3.84, 'drive', ['CS-25', 'Cargo Ship CS-25']),
            new Unit('cs250', 'Frachtschiff CS-250', true, 180, 1_500, 60_000, 10_000, 250_000, 3.6, 'impulse', ['CS-250', 'Cargo Ship CS-250']),
            new Unit('corvette', 'Korvette', true, 1_000, 100, 4_000, 12_500, 50, 0.86, 'drive', ['Corvette']),
            new Unit('frigate', 'Fregatte', true, 2_475, 260, 9_000, 10_000, 100, 2.52, 'impulse', ['Frigate']),
            new Unit('destroyer', 'Zerstörer', true, 3_250, 300, 26_000, 15_000, 800, 7.92, 'impulse', ['Destroyer']),
            new Unit('battleship', 'Schlachtschiff', true, 4_400, 900, 60_000, 10_000, 1_500, 9.63, 'hyperspace', ['Battleship', 'Schlachter']),
            new Unit('cruiser', 'Imperialkreuzer', true, 6_200, 1_500, 110_000, 8_000, 2_000, 20.25, 'hyperspace', ['Imperial Cruiser', 'Imperialer Kreuzer', 'Imps']),
            new Unit('mothership', 'Mutterschiff', true, 18_000, 50_000, 5_000_000, 5_000, 1_000_000, 36, 'hyperspace', ['Mothership']),
            new Unit('terror', 'Terrordrohne', true, 1_800, 0, 1_200, 18_000, 50, 0.3, 'hyperspace', ['Terror Drone', 'Terror-Drohne']),
            new Unit('spyprobe', 'Spionagesonde', true, 0, 0, 1_000, 750_000, 5, 0, 'drive', ['Spy Probe']),
            new Unit('longprobe', 'Langstreckensonde', true, 0, 0, 12_000, 50_000, 10, 0.02, 'drive', ['Long-Range Probe']),
            new Unit('colony', 'Siedlungsschiff', true, 150, 300, 30_000, 2_500, 7_500, 216, 'impulse', ['Colony Ship', 'Kolonieschiff']),
            new Unit('voyager', 'Voyager', true, 0, 2_000, 200_000, 5_000, 15_000, 72, 'hyperspace', []),
            new Unit('recycler', 'Recycler', true, 150, 100, 18_000, 7_000, 25_000, 23.6, 'drive', []),
            new Unit('megarecycler', 'Megarecycler', true, 120, 1_000, 150_000, 9_000, 250_000, 18.6, 'impulse', ['Mega Recycler', 'Mega-Recycler']),
            new Unit('solarsat', 'Solarsatellit', true, 0, 0, 2_000, 0, 0, 0, null, ['Solar Satellite']),

            new Unit('laser', 'Lasergeschütz', false, 660, 80, 2_000, aliases: ['Laser Cannon']),
            new Unit('emp', 'EMP', false, 1_700, 800, 27_000, aliases: ['EMP-Geschütz']),
            new Unit('ion', 'Ionengeschütz', false, 365, 350, 6_500, aliases: ['Ion Cannon']),
            new Unit('flak', 'Flak', false, 600, 75, 2_000),
            new Unit('smallshield', 'Kleiner Schildgenerator', false, 0, 5_000, 20_000, aliases: ['Small Shield Generator']),
            new Unit('tesla', 'Teslaspule', false, 3_025, 1_200, 70_000, aliases: ['Tesla Coil', 'Tesla-Spule']),
            new Unit('phalanx', 'Laserphalanx', false, 850, 180, 5_000, aliases: ['Laser Phalanx', 'Laser-Phalanx']),
            new Unit('teslasphere', 'Teslakugelwerfer', false, 4_150, 2_400, 112_000, aliases: ['Tesla Sphere Launcher', 'Tesla-Kugelwerfer']),
            new Unit('largeshield', 'Grosser Schildgenerator', false, 0, 30_000, 100_000, aliases: ['Large Shield Generator', 'Großer Schildgenerator']),
            new Unit('gatling', 'Gattlinggeschütz', false, 600, 150, 4_000, aliases: ['Gatling Cannon']),
        ];
    }

    public function get(string $key): ?Unit
    {
        return $this->units[$key] ?? null;
    }

    public function findByName(string $name): ?Unit
    {
        $key = $this->index[mb_strtolower(trim($name))] ?? null;
        return $key === null ? null : $this->units[$key];
    }

    /** @return list<Unit> */
    public function ships(): array
    {
        return array_values(array_filter($this->units, static fn (Unit $u): bool => $u->isShip));
    }

    /** @return list<Unit> ships that can fight or carry loot (no probes, satellites, colony ships) */
    public function attackShips(): array
    {
        $skip = ['spyprobe', 'longprobe', 'solarsat', 'colony', 'voyager'];
        return array_values(array_filter($this->ships(), static fn (Unit $u): bool => !in_array($u->key, $skip, true)));
    }

    /** @return list<Unit> */
    public function defenses(): array
    {
        return array_values(array_filter($this->units, static fn (Unit $u): bool => !$u->isShip));
    }

    /** @return list<Unit> ships with cargo space that are used for raids */
    public function cargoShips(): array
    {
        return array_values(array_filter(
            $this->ships(),
            static fn (Unit $u): bool => in_array($u->key, ['cs5', 'cs25', 'cs250'], true)
        ));
    }
}
