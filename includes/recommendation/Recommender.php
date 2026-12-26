<?php
/** What every recommender in ByteStore must be able to do. */
interface Recommender
{
    /**
     * Products like one product.
     * @return array product_id => score, best first
     */
    public function similarTo(int $productId, int $limit = 4): array;

    /**
     * Products for one customer.
     * @param array $userWeights product_id => interest weight of that customer
     * @return array product_id => score, best first
     */
    public function recommendFor(array $userWeights, int $limit = 4): array;
}
