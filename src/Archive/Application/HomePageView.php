<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class HomePageView
{
    /**
     * @param  list<CareerStatView>  $careerStats
     * @param  list<HomeHubCardView>  $hubCards
     */
    public function __construct(
        public ?AuthorProfileView $authorProfile,
        public int $artworksCount,
        public int $writingsCount,
        public array $careerStats,
        public array $hubCards,
    ) {}
}
