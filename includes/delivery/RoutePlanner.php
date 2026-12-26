<?php
/**
 * Travelling Salesperson Problem: start at the shop, visit every stop once, return.
 * Up to EXACT_LIMIT stops: brute force (always the shortest tour for these distances).
 * More stops: nearest neighbour + 2-opt (fast and usually good, NOT guaranteed shortest).
 * A point is ['lat' => float, 'lng' => float].
 * Distances: road km from a matrix (OSRM) if given, otherwise straight lines.
 */
class RoutePlanner
{
    public const EXACT_LIMIT = 8; // 8 stops = 40,320 orders to try

    private array $depot;
    private ?array $road = null; // km[from name][to name]; '' means the shop

    public function __construct(array $depot)
    {
        $this->check($depot);
        $this->depot = $depot;
    }

    /**
     * @param array $stops name => point
     * @param array|null $matrix km[from][to], index 0 = shop, then the stops in the order given
     * @return array ['order' => stop names, 'distance' => km, 'method' => 'exact'|'heuristic']
     */
    public function plan(array $stops, ?array $matrix = null): array
    {
        foreach ($stops as $point) {
            $this->check($point);
        }
        $names = array_keys($stops);

        $this->road = null;
        if ($matrix !== null) {
            $labels = array_merge([''], $names);
            foreach ($labels as $i => $from) {
                foreach ($labels as $j => $to) {
                    if (!isset($matrix[$i][$j])) {
                        throw new InvalidArgumentException('Distance matrix does not match the stops');
                    }
                    $this->road[$from][$to] = $matrix[$i][$j];
                }
            }
        }

        if (count($names) <= self::EXACT_LIMIT) {
            $order = $this->bruteForce($names, $stops);
            $method = 'exact';
        } else {
            $order = $this->twoOpt($this->nearestNeighbour($names, $stops), $stops);
            $method = 'heuristic';
        }

        return ['order' => $order, 'distance' => $this->tourLength($order, $stops), 'method' => $method];
    }

    /** Total km of shop -> stops in this order -> shop. */
    public function tourLength(array $order, array $stops): float
    {
        $total = 0.0;
        $current = '';
        foreach ($order as $name) {
            $total += $this->leg($current, $name, $stops);
            $current = $name;
        }
        return $total + $this->leg($current, '', $stops);
    }

    /** Length of one leg. Road distance A to B can differ from B to A (one-way streets). */
    private function leg(string $from, string $to, array $stops): float
    {
        if ($this->road !== null) {
            return $this->road[$from][$to];
        }
        return self::distance($from === '' ? $this->depot : $stops[$from], $to === '' ? $this->depot : $stops[$to]);
    }

    /** Straight-line (haversine) distance in km. Road distance is longer. */
    public static function distance(array $a, array $b): float
    {
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;
        return 2 * 6371 * asin(min(1.0, sqrt($h)));
    }

    private function bruteForce(array $names, array $stops): array
    {
        $best = $names;
        $bestLength = $this->tourLength($names, $stops);

        $try = function (array $chosen, array $left) use (&$try, &$best, &$bestLength, $stops) {
            if (!$left) {
                $length = $this->tourLength($chosen, $stops);
                if ($length < $bestLength) {
                    $best = $chosen;
                    $bestLength = $length;
                }
                return;
            }
            foreach ($left as $i => $name) {
                $rest = $left;
                unset($rest[$i]);
                $try([...$chosen, $name], $rest);
            }
        };
        $try([], $names);

        return $best;
    }

    /** Always drive to the closest stop not yet visited. */
    private function nearestNeighbour(array $names, array $stops): array
    {
        $order = [];
        $current = '';
        while ($names) {
            $nearest = null;
            foreach ($names as $i => $name) {
                if ($nearest === null
                    || $this->leg($current, $name, $stops) < $this->leg($current, $names[$nearest], $stops)) {
                    $nearest = $i;
                }
            }
            $order[] = $names[$nearest];
            $current = $names[$nearest];
            unset($names[$nearest]);
        }
        return $order;
    }

    /** Reverse parts of the tour while doing so makes it shorter. */
    private function twoOpt(array $order, array $stops): array
    {
        $n = count($order);
        do {
            $improved = false;
            for ($i = 0; $i < $n - 1; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $candidate = $order;
                    array_splice($candidate, $i, $j - $i + 1, array_reverse(array_slice($order, $i, $j - $i + 1)));
                    if ($this->tourLength($candidate, $stops) < $this->tourLength($order, $stops) - 1e-9) {
                        $order = $candidate;
                        $improved = true;
                    }
                }
            }
        } while ($improved);
        return $order;
    }

    private function check(array $point): void
    {
        if (!isset($point['lat'], $point['lng']) || !is_numeric($point['lat']) || !is_numeric($point['lng'])
            || abs($point['lat']) > 90 || abs($point['lng']) > 180) {
            throw new InvalidArgumentException('Each point needs a valid lat and lng');
        }
    }
}
