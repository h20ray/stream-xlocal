<?php

namespace Tests\Unit\Radio;

use Modules\Radio\Services\Analytics\ContentClassifier;
use Tests\TestCase;

class ContentClassifierTest extends TestCase
{
    protected ContentClassifier $classifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classifier = new ContentClassifier;
    }

    public function test_classifies_station_branding_and_taglines(): void
    {
        $type = $this->classifier->classify(
            'Indonesia No.1 Hit Music Station',
            'PRAMBORS',
            'Prambors FM'
        );

        $this->assertSame('station_id', $type);
    }

    public function test_classifies_spot_ads(): void
    {
        $type = $this->classifier->classify(
            'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026',
            'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026'
        );

        $this->assertSame('ad_spot', $type);
    }

    public function test_classifies_station_promos(): void
    {
        $type = $this->classifier->classify(
            'PC PROMO CAPT EDA',
            'PC PROMO CAPT EDA'
        );

        $this->assertSame('promo', $type);
    }

    public function test_classifies_automation_cue_codes(): void
    {
        $type = $this->classifier->classify(
            'MUDE',
            '001'
        );

        $this->assertSame('cue_code', $type);
    }

    public function test_classifies_sweepers_and_jingles(): void
    {
        $type = $this->classifier->classify(
            'FEMAL - SWEEPER TAGLINE VS MID MALE-FEMALE',
            'SWEEPER TAGLINE VS MID MALE'
        );

        $this->assertSame('sweeper', $type);
    }

    public function test_classifies_standard_music_tracks(): void
    {
        $type = $this->classifier->classify(
            'DIE FOR YOU (REMIX)',
            'THE WEEKND'
        );

        $this->assertSame('song', $type);
    }
}
