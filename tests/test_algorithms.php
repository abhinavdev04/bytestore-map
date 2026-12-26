<?php
/** Algorithm tests. No database needed. Run: php tests/test_algorithms.php */
$inc = dirname(__DIR__) . '/includes';
require $inc . '/recommendation/RecommendationService.php';
require $inc . '/delivery/RoutePlanner.php';
require $inc . '/delivery/location.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
}
function throws(callable $f): bool {
    try { $f(); } catch (InvalidArgumentException $e) { return true; }
    return false;
}
function near(float $a, float $b): bool { return abs($a - $b) < 1e-6; }

// Cosine similarity
check('identical vectors = 1', near(CosineSimilarity::between(['a' => 2, 'b' => 3], ['a' => 2, 'b' => 3]), 1));
check('nothing shared = 0', CosineSimilarity::between(['a' => 1], ['b' => 1]) === 0.0);
check('empty vector = 0', CosineSimilarity::between([], ['a' => 1]) === 0.0);
check('known value 1/sqrt(2)', near(CosineSimilarity::between(['a' => 1, 'b' => 1], ['a' => 1]), 1 / sqrt(2)));

// Interaction weights
$m = InteractionMatrix::build([
    ['customer_id' => 1, 'product_id' => 10, 'signal' => 'view', 'rating' => null],
    ['customer_id' => 1, 'product_id' => 10, 'signal' => 'purchase', 'rating' => null],
    ['customer_id' => 1, 'product_id' => 11, 'signal' => 'purchase', 'rating' => null],
    ['customer_id' => 1, 'product_id' => 11, 'signal' => 'review', 'rating' => 1],
]);
check('strongest signal wins', $m[1][10] === 5);
check('bad review gives weight 0', $m[1][11] === 0);
check('no events = empty matrix', InteractionMatrix::build([]) === []);

// Content-based
function product(int $id, int $cat, ?string $brand, float $price, string $name): array {
    return ['product_id' => $id, 'category_id' => $cat, 'brand' => $brand, 'product_price' => $price,
            'product_name' => $name, 'product_description' => '', 'specs' => ''];
}
$content = new ContentBasedRecommender([
    product(1, 1, 'Dell', 150000, 'Dell gaming laptop'),
    product(2, 1, 'Dell', 160000, 'Dell office laptop'),
    product(3, 2, 'Canon', 20000, 'Canon inkjet printer'),
    product(4, 2, null, 25000, 'Laser printer'),
]);
check('laptop is most similar to laptop', array_key_first($content->similarTo(1)) === 2);
check('product is not similar to itself', !isset($content->similarTo(1)[1]));
check('unknown product = empty', $content->similarTo(999) === []);
check('printer fan gets the other printer', array_key_first($content->recommendFor([3 => 5])) === 4);
check('no history = empty', $content->recommendFor([]) === []);
check('empty catalogue works', (new ContentBasedRecommender([]))->similarTo(1) === []);

// Collaborative: 1 and 2 are liked by the same people, 3 by someone else
$cf = new CollaborativeRecommender([100 => [1 => 5, 2 => 5], 101 => [1 => 5, 2 => 3], 102 => [3 => 5]]);
check('co-liked product found', array_key_first($cf->similarTo(1)) === 2);
check('unrelated product left out', !isset($cf->similarTo(1)[3]));
check('recommends the co-liked item', array_keys($cf->recommendFor([1 => 5])) === [2]);
check('does not repeat known items', $cf->recommendFor([1 => 5, 2 => 5]) === []);
check('new product (cold start) = empty', $cf->similarTo(4) === []);
check('no data at all = empty', (new CollaborativeRecommender([]))->recommendFor([1 => 5]) === []);
check('limit 0 = empty', $cf->similarTo(1, 0) === []);

// Hybrid
check('hybrid still works when CF has nothing', (new HybridRecommender(new CollaborativeRecommender([]), $content))->similarTo(1) !== []);
check('alpha outside 0..1 rejected', throws(fn() => new HybridRecommender($cf, $content, 1.5)));

// TSP: four corners of a square, shop at one corner; the shortest tour is the perimeter
$planner = new RoutePlanner(['lat' => 0, 'lng' => 0]);
$square = ['far' => ['lat' => 1, 'lng' => 1], 'east' => ['lat' => 0, 'lng' => 1], 'north' => ['lat' => 1, 'lng' => 0]];
$r = $planner->plan($square);
check('square: far corner visited in the middle', $r['order'][1] === 'far' && $r['method'] === 'exact');
check('square: exact beats the crossing order', $r['distance'] < $planner->tourLength(['far', 'east', 'north'], $square));
check('no stops = zero distance', $planner->plan([])['distance'] === 0.0);
$one = $planner->plan(['a' => ['lat' => 0, 'lng' => 1]]);
check('one stop = there and back', near($one['distance'], 2 * RoutePlanner::distance(['lat' => 0, 'lng' => 0], ['lat' => 0, 'lng' => 1])));
$many = [];
for ($i = 1; $i <= 12; $i++) { $many["s$i"] = ['lat' => sin($i * 2.4) / 10, 'lng' => cos($i * 1.7) / 10]; }
$h = $planner->plan($many);
check('12 stops use the heuristic', $h['method'] === 'heuristic');
check('heuristic visits every stop once', count(array_unique($h['order'])) === 12);
check('invalid coordinates rejected', throws(fn() => $planner->plan(['x' => ['lat' => 200, 'lng' => 0]])));
check('missing coordinates rejected', throws(fn() => $planner->plan(['x' => []])));
// Road distances: one-way streets make A to B differ from B to A
$two = ['A' => ['lat' => 0, 'lng' => 1], 'B' => ['lat' => 1, 'lng' => 0]];
$roads = [[0, 1, 9], [9, 0, 1], [1, 9, 0]]; // shop->A->B->shop is cheap, the reverse is not
$road = $planner->plan($two, $roads);
check('road matrix decides the order', $road['order'] === ['A', 'B'] && near($road['distance'], 3));
check('wrong-sized matrix rejected', throws(fn() => $planner->plan($two, [[0, 1], [1, 0]])));
$matrix = [];
$all = array_merge([['lat' => 0, 'lng' => 0]], array_values($many));
foreach ($all as $i => $a) foreach ($all as $j => $b) $matrix[$i][$j] = RoutePlanner::distance($a, $b) * ($i > $j ? 1.4 : 1.1);
$one_way = $planner->plan($many, $matrix);
check('heuristic works with one-way distances', count(array_unique($one_way['order'])) === 12);

// Delivery point from checkout
check('shop is inside the Valley', isInValley(SHOP_LOCATION['lat'], SHOP_LOCATION['lng']));
check('valid point accepted', readDeliveryLocation(['delivery_lat' => '27.7154', 'delivery_lng' => '85.3123']) !== null);
check('Pokhara rejected', readDeliveryLocation(['delivery_lat' => '28.2096', 'delivery_lng' => '83.9856']) === null);
check('missing point rejected', readDeliveryLocation([]) === null);
check('text instead of number rejected', readDeliveryLocation(['delivery_lat' => '1; DROP', 'delivery_lng' => '85.3']) === null);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
