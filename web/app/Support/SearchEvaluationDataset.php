<?php

namespace App\Support;

class SearchEvaluationDataset
{
    /** @var list<array<string, mixed>>|null */
    private static ?array $listingsCache = null;

    /** @var list<array{id: string, text: string, coverage: list<string>, high: list<string>, partial: list<string>}>|null */
    private static ?array $queriesCache = null;

    /**
     * Synthetic, labelled search-evaluation corpus.
     * Labels are independent of system predictions:
     * 2 = highly relevant, 1 = partially relevant or useful alternative, 0 = not relevant.
     *
     * @return array{
     *     listings: list<array<string, mixed>>,
     *     queries: list<array{id: string, text: string, coverage: list<string>, high: list<string>, partial: list<string>}>
     * }
     */
    public static function make(): array
    {
        return [
            'listings' => self::listings(),
            'queries' => self::queries(),
        ];
    }

    /**
     * @return list<string>
     */
    public static function listingKeys(): array
    {
        return array_column(self::listings(), 'key');
    }

    /**
     * @param  array{high: list<string>, partial: list<string>}  $query
     * @return array<string, int>
     */
    public static function labelsFor(array $query): array
    {
        $labels = array_fill_keys(self::listingKeys(), 0);

        foreach ($query['partial'] as $key) {
            $labels[$key] = 1;
        }

        foreach ($query['high'] as $key) {
            $labels[$key] = 2;
        }

        return $labels;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function listings(): array
    {
        if (self::$listingsCache !== null) {
            return self::$listingsCache;
        }

        $listings = self::baseListings();
        $next = 61;

        foreach (self::expansionPlan() as $family => $count) {
            for ($i = 0; $i < $count; $i++) {
                $listings[] = self::generatedListing($next, $family, $i);
                $next++;
            }
        }

        return self::$listingsCache = $listings;
    }

    /**
     * @return list<array{id: string, text: string, coverage: list<string>, high: list<string>, partial: list<string>}>
     */
    private static function queries(): array
    {
        if (self::$queriesCache !== null) {
            return self::$queriesCache;
        }

        $definitions = [
            ['id' => 'Q01', 'text' => 'cotton fabric', 'coverage' => ['synonym-base']],
            ['id' => 'Q02', 'text' => 'coton fabric', 'coverage' => ['spelling']],
            ['id' => 'Q03', 'text' => 'cotton cloth rolls', 'coverage' => ['synonym']],
            ['id' => 'Q04', 'text' => '1000 kg cotton cutting waste', 'coverage' => ['quantity', 'unit']],
            ['id' => 'Q05', 'text' => 'cotton fabric in Lahore', 'coverage' => ['city']],
            ['id' => 'Q06', 'text' => 'cotton fabric under 300 PKR', 'coverage' => ['price']],
            ['id' => 'Q07', 'text' => 'paper rolls', 'coverage' => ['synonym', 'form']],
            ['id' => 'Q08', 'text' => 'kraft paper', 'coverage' => ['material']],
            ['id' => 'Q09', 'text' => 'PET flakes in Karachi', 'coverage' => ['city']],
            ['id' => 'Q10', 'text' => 'HDPE regrind', 'coverage' => ['material']],
            ['id' => 'Q11', 'text' => 'stainless steel offcuts', 'coverage' => ['material']],
            ['id' => 'Q12', 'text' => 'aluminum scrap', 'coverage' => ['spelling']],
            ['id' => 'Q13', 'text' => 'leather offcuts', 'coverage' => ['material']],
            ['id' => 'Q14', 'text' => 'wooden pallets', 'coverage' => ['material']],
            ['id' => 'Q15', 'text' => 'polyester fabric rolls', 'coverage' => ['material']],
            ['id' => 'Q16', 'text' => 'denim remnants', 'coverage' => ['material']],
            ['id' => 'Q17', 'text' => '1000 kg PET flakes under 230 PKR', 'coverage' => ['quantity', 'price']],
            ['id' => 'Q18', 'text' => 'cotton yarn cones', 'coverage' => ['material']],
            ['id' => 'Q19', 'text' => 'corrugated cardboard sheets in Islamabad', 'coverage' => ['city']],
            ['id' => 'Q20', 'text' => 'rubber scrap', 'coverage' => ['material']],
            ['id' => 'Q21', 'text' => 'copper wire scrap', 'coverage' => ['material']],
            ['id' => 'Q22', 'text' => 'timber offcuts', 'coverage' => ['material']],
            ['id' => 'Q23', 'text' => 'surplus fabric rolls', 'coverage' => ['no-location']],
            ['id' => 'Q24', 'text' => 'cheap cotton waste for recycling', 'coverage' => ['price', 'no-location']],
            ['id' => 'Q25', 'text' => 'new cotton greige fabric', 'coverage' => ['condition']],
            ['id' => 'Q26', 'text' => 'packaging paper', 'coverage' => ['synonym']],
            ['id' => 'Q27', 'text' => 'metal sheet offcuts', 'coverage' => ['synonym']],
            ['id' => 'Q28', 'text' => 'plastic regrind', 'coverage' => ['synonym']],
            ['id' => 'Q29', 'text' => '100 kg leather offcuts in Sialkot', 'coverage' => ['quantity', 'city']],
            ['id' => 'Q30', 'text' => '2000 kg cotton cutting waste', 'coverage' => ['quantity', 'attribute-discrepancy']],
        ];

        $listings = self::listings();

        foreach ($definitions as &$query) {
            $labelled = self::labelKeys($query['id'], $listings);
            $query['high'] = $labelled['high'];
            $query['partial'] = $labelled['partial'];
        }

        return self::$queriesCache = $definitions;
    }

    /**
     * Reviewable labelling rules. These use listing fields only, never search scores.
     *
     * @param  list<array<string, mixed>>  $listings
     * @return array{high: list<string>, partial: list<string>}
     */
    private static function labelKeys(string $queryId, array $listings): array
    {
        $high = [];
        $partial = [];
        $cottonFabric = ['cotton_greige', 'cotton_fabric', 'cotton_knit', 'cotton_cloth'];
        $cottonFabricLoose = ['polycotton', 'cotton_canvas'];

        foreach ($listings as $listing) {
            $family = (string) $listing['family'];
            $city = (string) $listing['city'];
            $quantity = (float) $listing['quantity'];
            $price = (float) $listing['price_per_unit'];
            $condition = (string) $listing['condition'];
            $label = 0;

            switch ($queryId) {
                case 'Q01':
                case 'Q02':
                    $label = self::familyLabel($family, $cottonFabric, $cottonFabricLoose);
                    break;
                case 'Q03':
                    $label = self::familyLabel($family, ['cotton_greige', 'cotton_fabric', 'cotton_cloth'], ['cotton_knit', 'polycotton', 'cotton_canvas']);
                    break;
                case 'Q04':
                    if ($family === 'cotton_waste' && $quantity >= 1000) {
                        $label = 2;
                    } elseif ($family === 'cotton_waste' || $family === 'cotton_fibre') {
                        $label = 1;
                    }
                    break;
                case 'Q05':
                    if (in_array($family, $cottonFabric, true) && $city === 'Lahore') {
                        $label = 2;
                    } elseif (in_array($family, $cottonFabric, true) || in_array($family, $cottonFabricLoose, true)) {
                        $label = 1;
                    }
                    break;
                case 'Q06':
                    if (in_array($family, $cottonFabric, true) && $price <= 300) {
                        $label = 2;
                    } elseif (in_array($family, $cottonFabric, true) || in_array($family, $cottonFabricLoose, true)) {
                        $label = 1;
                    }
                    break;
                case 'Q07':
                    $label = self::familyLabel($family, ['kraft_roll'], ['kraft_sheet', 'cardboard_core']);
                    break;
                case 'Q08':
                    $label = self::familyLabel($family, ['kraft_roll', 'kraft_sheet'], ['cardboard_core']);
                    break;
                case 'Q09':
                    if ($family === 'pet_flakes' && $city === 'Karachi') {
                        $label = 2;
                    } elseif ($family === 'pet_flakes' || $family === 'pet_preform') {
                        $label = 1;
                    }
                    break;
                case 'Q10':
                    $label = self::familyLabel($family, ['hdpe_regrind'], ['hdpe_flakes']);
                    break;
                case 'Q11':
                    $label = self::familyLabel($family, ['stainless_offcut', 'stainless_sheet'], ['mild_steel_offcut']);
                    break;
                case 'Q12':
                    $label = self::familyLabel($family, ['aluminium_scrap', 'aluminium_offcut'], []);
                    break;
                case 'Q13':
                    $label = self::familyLabel($family, ['leather_offcut'], ['leather_split']);
                    break;
                case 'Q14':
                    $label = self::familyLabel($family, ['pallet'], ['timber']);
                    break;
                case 'Q15':
                    $label = self::familyLabel($family, ['polyester_fabric'], ['polyester_remnant', 'polycotton']);
                    break;
                case 'Q16':
                    $label = self::familyLabel($family, ['denim_remnant'], ['denim_fabric']);
                    break;
                case 'Q17':
                    if ($family === 'pet_flakes' && $quantity >= 1000 && $price <= 230) {
                        $label = 2;
                    } elseif ($family === 'pet_flakes' || $family === 'pet_preform') {
                        $label = 1;
                    }
                    break;
                case 'Q18':
                    $label = self::familyLabel($family, ['cotton_yarn'], ['cotton_fibre']);
                    break;
                case 'Q19':
                    if ($family === 'corrugated' && $city === 'Islamabad') {
                        $label = 2;
                    } elseif ($family === 'corrugated' || $family === 'duplex') {
                        $label = 1;
                    }
                    break;
                case 'Q20':
                    $label = self::familyLabel($family, ['rubber_scrap', 'rubber_crumb'], []);
                    break;
                case 'Q21':
                    $label = self::familyLabel($family, ['copper_wire'], ['brass']);
                    break;
                case 'Q22':
                    $label = self::familyLabel($family, ['timber'], ['pallet']);
                    break;
                case 'Q23':
                    $label = self::familyLabel(
                        $family,
                        ['cotton_greige', 'cotton_fabric', 'cotton_cloth', 'polyester_fabric', 'denim_fabric'],
                        ['cotton_knit', 'polyester_remnant', 'polycotton', 'viscose', 'cotton_canvas'],
                    );
                    break;
                case 'Q24':
                    $label = self::familyLabel($family, ['cotton_waste'], ['cotton_fibre']);
                    break;
                case 'Q25':
                    if ($family === 'cotton_greige' && $condition === 'New') {
                        $label = 2;
                    } elseif (in_array($family, ['cotton_greige', 'cotton_fabric', 'cotton_cloth'], true)) {
                        $label = 1;
                    }
                    break;
                case 'Q26':
                    $label = self::familyLabel($family, ['kraft_roll', 'kraft_sheet'], ['corrugated', 'cardboard_core', 'office_paper']);
                    break;
                case 'Q27':
                    $label = self::familyLabel($family, ['stainless_offcut', 'stainless_sheet', 'aluminium_offcut', 'mild_steel_offcut'], ['aluminium_scrap']);
                    break;
                case 'Q28':
                    $label = self::familyLabel($family, ['hdpe_regrind', 'pp_regrind'], ['hdpe_flakes', 'pet_flakes']);
                    break;
                case 'Q29':
                    if ($family === 'leather_offcut' && $city === 'Sialkot' && $quantity >= 100) {
                        $label = 2;
                    } elseif ($family === 'leather_offcut' || $family === 'leather_split') {
                        $label = 1;
                    }
                    break;
                case 'Q30':
                    if ($family === 'cotton_waste' && $quantity >= 2000) {
                        $label = 2;
                    } elseif ($family === 'cotton_waste' || $family === 'cotton_fibre') {
                        $label = 1;
                    }
                    break;
            }

            if ($label === 2) {
                $high[] = $listing['key'];
            } elseif ($label === 1) {
                $partial[] = $listing['key'];
            }
        }

        return ['high' => $high, 'partial' => $partial];
    }

    /**
     * @param  list<string>  $highFamilies
     * @param  list<string>  $partialFamilies
     */
    private static function familyLabel(string $family, array $highFamilies, array $partialFamilies): int
    {
        if (in_array($family, $highFamilies, true)) {
            return 2;
        }

        if (in_array($family, $partialFamilies, true)) {
            return 1;
        }

        return 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function baseListings(): array
    {
        return [
            self::listing('L01', 'cotton_greige', 'cotton', 'Cotton greige fabric rolls', 'Cotton greige fabric', 'Unused cotton greige fabric rolls, plain weave, 58 inch width.', 2400, 'm', 'New', 320, 'Lahore'),
            self::listing('L02', 'cotton_greige', 'cotton', 'Cotton greige fabric surplus', 'Cotton greige fabric', 'Surplus cotton greige fabric from a cancelled order.', 800, 'm', 'New', 280, 'Karachi'),
            self::listing('L03', 'cotton_fabric', 'cotton', 'Finished cotton fabric rolls', 'Cotton fabric', 'Finished cotton fabric rolls suitable for garment production.', 1500, 'm', 'Good', 310, 'Faisalabad'),
            self::listing('L04', 'cotton_yarn', 'yarn-and-thread', 'Cotton yarn cones 30s', 'Cotton yarn', 'Unused 30s cotton yarn cones in original cartons.', 400, 'kg', 'New', 480, 'Lahore'),
            self::listing('L05', 'cotton_yarn', 'yarn-and-thread', 'Cotton yarn leftover cones', 'Cotton yarn', 'Leftover cotton yarn cones from a short production lot.', 90, 'kg', 'New', 510, 'Karachi'),
            self::listing('L06', 'cotton_waste', 'cotton', 'Baled cotton cutting waste', 'Cotton cutting waste', 'Sorted cotton cutting waste bales, dry and ready for recycling.', 2600, 'kg', 'Fair', 85, 'Lahore'),
            self::listing('L07', 'cotton_waste', 'cotton', 'Cotton cutting waste bales', 'Cotton cutting waste', 'Cotton cutting waste from garment production.', 900, 'kg', 'Fair', 72, 'Multan'),
            self::listing('L08', 'polyester_fabric', 'polyester', 'Polyester fabric roll surplus', 'Polyester fabric', 'Unused polyester fabric rolls with consistent shade.', 1800, 'm', 'New', 210, 'Karachi'),
            self::listing('L09', 'polyester_remnant', 'polyester', 'Polyester fabric remnants', 'Polyester fabric', 'Polyester fabric remnants from cutting tables.', 600, 'm', 'Good', 195, 'Faisalabad'),
            self::listing('L10', 'denim_remnant', 'denim', 'Indigo denim cutting remnants', 'Denim remnants', 'Sorted indigo denim remnants from garment cutting.', 1200, 'kg', 'Good', 155, 'Lahore'),
            self::listing('L11', 'denim_fabric', 'denim', 'Denim fabric rolls', 'Denim fabric', 'Unused denim fabric rolls, 12 oz indigo.', 700, 'm', 'New', 340, 'Karachi'),
            self::listing('L12', 'sewing_thread', 'yarn-and-thread', 'Polyester sewing thread cones', 'Polyester sewing thread', 'Mill overstock polyester sewing thread cones.', 200, 'kg', 'New', 410, 'Islamabad'),
            self::listing('L13', 'cotton_knit', 'cotton', 'Cotton knitted fabric rolls', 'Cotton knitted fabric', 'Cotton knitted fabric rolls for t-shirt production.', 500, 'm', 'New', 360, 'Lahore'),
            self::listing('L14', 'cotton_cloth', 'cotton', 'Surplus cotton cloth rolls', 'Cotton cloth', 'Surplus cotton cloth rolls, unused mill stock.', 1100, 'm', 'New', 295, 'Faisalabad'),
            self::listing('L15', 'cotton_fibre', 'cotton', 'Recycled cotton fibre bales', 'Cotton fibre', 'Recycled cotton fibre bales for open-end spinning.', 800, 'kg', 'Fair', 110, 'Multan'),
            self::listing('L16', 'polycotton', 'polyester', 'Polycotton fabric rolls', 'Polycotton fabric', 'Polycotton blend fabric rolls, 65/35 polyester cotton.', 900, 'm', 'Good', 240, 'Karachi'),
            self::listing('L17', 'viscose', 'polyester', 'Viscose fabric rolls', 'Viscose fabric', 'Unused viscose fabric rolls for apparel.', 700, 'm', 'New', 260, 'Lahore'),
            self::listing('L18', 'wool_yarn', 'yarn-and-thread', 'Wool yarn cones', 'Wool yarn', 'Unused wool yarn cones.', 150, 'kg', 'New', 620, 'Peshawar'),
            self::listing('L19', 'silk', 'polyester', 'Silk fabric remnants', 'Silk fabric', 'Silk fabric remnants from luxury garment cutting.', 80, 'm', 'Good', 1800, 'Lahore'),
            self::listing('L20', 'cotton_canvas', 'cotton', 'Cotton canvas rolls', 'Cotton canvas', 'Heavy cotton canvas rolls for bags and workwear.', 400, 'm', 'Good', 275, 'Hyderabad'),
            self::listing('L21', 'pet_flakes', 'pet', 'Clear PET bottle flakes', 'PET flakes', 'Hot-washed clear PET flakes from bottle scrap.', 6800, 'kg', 'Good', 210, 'Karachi'),
            self::listing('L22', 'pet_flakes', 'pet', 'PET flakes small lot', 'PET flakes', 'Clear PET flakes, smaller washed lot.', 900, 'kg', 'Good', 225, 'Lahore'),
            self::listing('L23', 'hdpe_regrind', 'hdpe', 'Washed HDPE drum regrind', 'HDPE regrind', 'Clean HDPE regrind from industrial drums.', 4200, 'kg', 'Good', 185, 'Lahore'),
            self::listing('L24', 'hdpe_flakes', 'hdpe', 'HDPE flake scrap', 'HDPE flakes', 'HDPE flakes from crate scrap.', 1500, 'kg', 'Fair', 170, 'Karachi'),
            self::listing('L25', 'pp_woven', 'polypropylene', 'PP woven sack scrap', 'PP woven scrap', 'Baled polypropylene woven sack offcuts.', 3100, 'kg', 'Fair', 95, 'Lahore'),
            self::listing('L26', 'pp_regrind', 'polypropylene', 'PP regrind pellets feedstock', 'PP regrind', 'Polypropylene regrind for extrusion.', 800, 'kg', 'Good', 120, 'Faisalabad'),
            self::listing('L27', 'mixed_plastic', 'polypropylene', 'Mixed plastic production scrap', 'Mixed plastic scrap', 'Unsorted mixed plastic production scrap.', 2000, 'kg', 'Fair', 60, 'Multan'),
            self::listing('L28', 'pet_preform', 'pet', 'PET preform scrap', 'PET preform scrap', 'Clear PET preform scrap from bottling.', 1100, 'kg', 'Good', 190, 'Karachi'),
            self::listing('L29', 'kraft_roll', 'paper', 'Kraft paper roll surplus', 'Kraft paper', 'Surplus kraft paper rolls, 80 gsm unused mill stock.', 36, 'roll', 'New', 4200, 'Islamabad'),
            self::listing('L30', 'kraft_roll', 'paper', 'Kraft paper rolls', 'Kraft paper', 'Kraft paper rolls leftover from wrapping operations.', 12, 'roll', 'New', 3900, 'Lahore'),
            self::listing('L31', 'kraft_sheet', 'paper', 'Kraft paper sheets', 'Kraft paper', 'Cut kraft paper sheets for packing.', 5000, 'sheet', 'New', 18, 'Karachi'),
            self::listing('L32', 'corrugated', 'cardboard', 'Unused corrugated carton sheets', 'Corrugated cardboard sheets', 'Unused 5-ply corrugated sheets, flat packed.', 5200, 'sheet', 'New', 48, 'Islamabad'),
            self::listing('L33', 'cardboard_core', 'cardboard', 'Kraft cardboard cores', 'Cardboard cores', 'Clean kraft cardboard cores from paper rolls.', 640, 'piece', 'Good', 35, 'Karachi'),
            self::listing('L34', 'office_paper', 'paper', 'Office paper waste bales', 'Office paper', 'Sorted office paper waste bales.', 800, 'kg', 'Fair', 40, 'Lahore'),
            self::listing('L35', 'kraft_roll', 'paper', 'Kraft paper rolls premium lot', 'Kraft paper', 'Premium kraft paper rolls, higher priced surplus.', 8, 'roll', 'New', 4500, 'Faisalabad'),
            self::listing('L36', 'duplex', 'cardboard', 'Duplex board sheets', 'Duplex board', 'Duplex board sheets for carton conversion.', 2000, 'sheet', 'New', 55, 'Hyderabad'),
            self::listing('L37', 'stainless_offcut', 'steel', 'Stainless steel sheet offcuts', 'Stainless steel offcuts', '304 stainless steel sheet offcuts, clean and dry.', 1400, 'kg', 'Good', 390, 'Sialkot'),
            self::listing('L38', 'stainless_sheet', 'steel', 'Stainless steel sheet remnants', 'Stainless steel sheet', 'Stainless steel sheet remnants from fabrication.', 400, 'kg', 'Good', 420, 'Lahore'),
            self::listing('L39', 'aluminium_offcut', 'aluminium', 'Aluminium sheet offcuts', 'Aluminium offcuts', 'Clean aluminium sheet offcuts, mixed gauges.', 540, 'kg', 'Good', 410, 'Gujranwala'),
            self::listing('L40', 'aluminium_scrap', 'aluminium', 'Aluminum scrap pieces', 'Aluminum scrap', 'Aluminum scrap pieces from panel cutting.', 900, 'kg', 'Fair', 380, 'Karachi'),
            self::listing('L41', 'copper_wire', 'copper', 'Clean copper wire scrap', 'Copper wire scrap', 'Stripped copper wire scrap, dry millberry grade.', 210, 'kg', 'Good', 1850, 'Lahore'),
            self::listing('L42', 'mild_steel_offcut', 'steel', 'Mild steel sheet offcuts', 'Mild steel offcuts', 'Mild steel sheet offcuts from fabrication.', 2000, 'kg', 'Good', 160, 'Karachi'),
            self::listing('L43', 'steel_beam', 'steel', 'Scrap steel beams', 'Steel beams', 'Heavy steel beams leftover from construction.', 20, 'ton', 'Fair', 180000, 'Islamabad'),
            self::listing('L44', 'brass', 'copper', 'Brass scrap turnings', 'Brass scrap', 'Brass scrap turnings from machining.', 120, 'kg', 'Good', 1400, 'Gujranwala'),
            self::listing('L45', 'leather_offcut', 'leather-offcuts', 'Chrome-tanned leather offcuts', 'Leather offcuts', 'Sorted chrome-tanned cow leather offcuts.', 950, 'kg', 'Good', 260, 'Sialkot'),
            self::listing('L46', 'leather_offcut', 'leather-offcuts', 'Leather offcuts small lot', 'Leather offcuts', 'Small lot of leather offcuts for sampling.', 40, 'kg', 'Good', 280, 'Lahore'),
            self::listing('L47', 'leather_split', 'leather', 'Buffalo leather split remnants', 'Buffalo leather splits', 'Buffalo split leather remnants, dry stored.', 620, 'kg', 'Fair', 175, 'Sialkot'),
            self::listing('L48', 'rubber_scrap', 'rubber-scrap', 'Natural rubber sheet scrap', 'Rubber scrap', 'Natural rubber sheet scrap from gasket cutting.', 330, 'kg', 'Fair', 155, 'Peshawar'),
            self::listing('L49', 'rubber_crumb', 'rubber-scrap', 'Rubber crumb bags', 'Rubber crumb', 'Rubber crumb from recycled sheet scrap.', 500, 'kg', 'Good', 140, 'Karachi'),
            self::listing('L50', 'pallet', 'pallets', 'Used wooden export pallets', 'Wooden pallets', 'Standard 1200x1000 mm wooden pallets for reuse.', 280, 'piece', 'Good', 650, 'Islamabad'),
            self::listing('L51', 'pallet', 'pallets', 'Wooden pallets small lot', 'Wooden pallets', 'Reusable wooden pallets, smaller yard lot.', 40, 'piece', 'Good', 700, 'Lahore'),
            self::listing('L52', 'timber', 'timber-offcuts', 'Kiln-dried timber offcuts', 'Timber offcuts', 'Kiln-dried timber offcuts from crate cutting.', 1400, 'kg', 'Good', 48, 'Quetta'),
            self::listing('L53', 'glass', 'polypropylene', 'Glass cullet aggregate', 'Glass cullet', 'Mixed glass cullet for recycling.', 3000, 'kg', 'Fair', 25, 'Lahore'),
            self::listing('L54', 'ceramic', 'cardboard', 'Ceramic tile waste', 'Ceramic tile waste', 'Broken ceramic tile waste.', 800, 'kg', 'Fair', 15, 'Karachi'),
            self::listing('L55', 'cotton_fabric', 'cotton', 'Cotton fabric short rolls', 'Cotton fabric', 'Short cotton fabric rolls leftover from sampling.', 200, 'm', 'New', 340, 'Lahore'),
            self::listing('L56', 'pet_flakes', 'pet', 'PET flakes higher price lot', 'PET flakes', 'Washed PET flakes offered at a higher unit price.', 2500, 'kg', 'Good', 260, 'Faisalabad'),
            self::listing('L57', 'hdpe_regrind', 'hdpe', 'HDPE drum regrind', 'HDPE regrind', 'HDPE regrind from washed drums.', 600, 'kg', 'Good', 195, 'Multan'),
            self::listing('L58', 'cotton_yarn', 'yarn-and-thread', 'Cotton yarn 30s cones', 'Cotton yarn', 'Cotton yarn 30s cones from mill overstock.', 250, 'kg', 'New', 440, 'Faisalabad'),
            self::listing('L59', 'corrugated', 'cardboard', 'Corrugated sheets Lahore lot', 'Corrugated cardboard sheets', 'Corrugated carton sheets from a cancelled print run.', 1800, 'sheet', 'New', 52, 'Lahore'),
            self::listing('L60', 'stainless_offcut', 'steel', 'Stainless steel offcuts mixed', 'Stainless steel offcuts', 'Mixed stainless steel offcuts, fair condition.', 180, 'kg', 'Fair', 450, 'Karachi'),
        ];
    }

    /**
     * Extra listings so each query has several relevant candidates across categories.
     *
     * @return array<string, int>
     */
    private static function expansionPlan(): array
    {
        return [
            'cotton_greige' => 14,
            'cotton_fabric' => 18,
            'cotton_knit' => 8,
            'cotton_cloth' => 10,
            'cotton_canvas' => 6,
            'polycotton' => 8,
            'cotton_yarn' => 12,
            'cotton_waste' => 20,
            'cotton_fibre' => 8,
            'polyester_fabric' => 12,
            'polyester_remnant' => 8,
            'viscose' => 6,
            'silk' => 4,
            'sewing_thread' => 4,
            'wool_yarn' => 4,
            'denim_remnant' => 10,
            'denim_fabric' => 8,
            'pet_flakes' => 24,
            'pet_preform' => 8,
            'hdpe_regrind' => 12,
            'hdpe_flakes' => 8,
            'pp_regrind' => 10,
            'pp_woven' => 6,
            'mixed_plastic' => 6,
            'kraft_roll' => 16,
            'kraft_sheet' => 10,
            'corrugated' => 14,
            'cardboard_core' => 6,
            'office_paper' => 6,
            'duplex' => 6,
            'stainless_offcut' => 12,
            'stainless_sheet' => 8,
            'mild_steel_offcut' => 10,
            'steel_beam' => 4,
            'aluminium_offcut' => 10,
            'aluminium_scrap' => 10,
            'copper_wire' => 10,
            'brass' => 6,
            'leather_offcut' => 18,
            'leather_split' => 8,
            'rubber_scrap' => 10,
            'rubber_crumb' => 8,
            'pallet' => 10,
            'timber' => 16,
            'glass' => 4,
            'ceramic' => 4,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function generatedListing(int $number, string $family, int $index): array
    {
        $template = self::familyTemplate($family);
        $cities = ['Lahore', 'Karachi', 'Faisalabad', 'Islamabad', 'Multan', 'Sialkot', 'Hyderabad', 'Peshawar', 'Gujranwala', 'Quetta'];
        $conditions = ['New', 'Good', 'Fair'];
        $city = $cities[$index % count($cities)];
        $condition = $conditions[$index % count($conditions)];
        $quantity = $template['quantities'][$index % count($template['quantities'])];
        $price = $template['prices'][$index % count($template['prices'])];

        if ($family === 'pet_flakes' && $index < 8) {
            $city = 'Karachi';
        }

        if ($family === 'corrugated' && $index < 8) {
            $city = 'Islamabad';
        }

        if ($family === 'leather_offcut' && $index < 8) {
            $city = 'Sialkot';
            $quantity = max($quantity, 120);
        }
        $lot = $index + 1;

        return self::listing(
            'L'.$number,
            $family,
            $template['category_slug'],
            $template['title'].' lot '.$lot,
            $template['material_name'],
            $template['description'].' Lot '.$lot.' stored in '.$city.'.',
            $quantity,
            $template['unit'],
            $condition,
            $price,
            $city,
        );
    }

    /**
     * @return array{category_slug: string, title: string, material_name: string, description: string, unit: string, quantities: list<int>, prices: list<int>}
     */
    private static function familyTemplate(string $family): array
    {
        return match ($family) {
            'cotton_greige' => ['category_slug' => 'cotton', 'title' => 'Cotton greige fabric rolls', 'material_name' => 'Cotton greige fabric', 'description' => 'Unused cotton greige fabric rolls from mill surplus.', 'unit' => 'm', 'quantities' => [600, 1200, 2400], 'prices' => [270, 295, 320, 345]],
            'cotton_fabric' => ['category_slug' => 'cotton', 'title' => 'Finished cotton fabric rolls', 'material_name' => 'Cotton fabric', 'description' => 'Finished cotton fabric rolls for garment production.', 'unit' => 'm', 'quantities' => [400, 900, 1500], 'prices' => [280, 310, 340]],
            'cotton_knit' => ['category_slug' => 'cotton', 'title' => 'Cotton knitted fabric rolls', 'material_name' => 'Cotton knitted fabric', 'description' => 'Cotton knitted fabric rolls for t-shirt production.', 'unit' => 'm', 'quantities' => [300, 500, 800], 'prices' => [290, 330, 360]],
            'cotton_cloth' => ['category_slug' => 'cotton', 'title' => 'Surplus cotton cloth rolls', 'material_name' => 'Cotton cloth', 'description' => 'Surplus cotton cloth rolls, unused mill stock.', 'unit' => 'm', 'quantities' => [500, 1100, 1600], 'prices' => [275, 295, 325]],
            'cotton_canvas' => ['category_slug' => 'cotton', 'title' => 'Cotton canvas rolls', 'material_name' => 'Cotton canvas', 'description' => 'Heavy cotton canvas rolls for bags and workwear.', 'unit' => 'm', 'quantities' => [200, 400, 700], 'prices' => [260, 275, 310]],
            'polycotton' => ['category_slug' => 'polyester', 'title' => 'Polycotton fabric rolls', 'material_name' => 'Polycotton fabric', 'description' => 'Polycotton blend fabric rolls, 65/35 polyester cotton.', 'unit' => 'm', 'quantities' => [400, 900, 1300], 'prices' => [220, 240, 270]],
            'cotton_yarn' => ['category_slug' => 'yarn-and-thread', 'title' => 'Cotton yarn cones', 'material_name' => 'Cotton yarn', 'description' => 'Cotton yarn cones from mill overstock.', 'unit' => 'kg', 'quantities' => [80, 250, 400], 'prices' => [430, 480, 520]],
            'cotton_waste' => ['category_slug' => 'cotton', 'title' => 'Cotton cutting waste bales', 'material_name' => 'Cotton cutting waste', 'description' => 'Sorted cotton cutting waste bales for recycling.', 'unit' => 'kg', 'quantities' => [700, 1200, 2200, 2800], 'prices' => [68, 85, 95]],
            'cotton_fibre' => ['category_slug' => 'cotton', 'title' => 'Recycled cotton fibre bales', 'material_name' => 'Cotton fibre', 'description' => 'Recycled cotton fibre bales for open-end spinning.', 'unit' => 'kg', 'quantities' => [500, 800, 1400], 'prices' => [95, 110, 125]],
            'polyester_fabric' => ['category_slug' => 'polyester', 'title' => 'Polyester fabric rolls', 'material_name' => 'Polyester fabric', 'description' => 'Unused polyester fabric rolls with consistent shade.', 'unit' => 'm', 'quantities' => [700, 1200, 1800], 'prices' => [190, 210, 240]],
            'polyester_remnant' => ['category_slug' => 'polyester', 'title' => 'Polyester fabric remnants', 'material_name' => 'Polyester fabric', 'description' => 'Polyester fabric remnants from cutting tables.', 'unit' => 'm', 'quantities' => [250, 600, 900], 'prices' => [175, 195, 220]],
            'viscose' => ['category_slug' => 'polyester', 'title' => 'Viscose fabric rolls', 'material_name' => 'Viscose fabric', 'description' => 'Unused viscose fabric rolls for apparel.', 'unit' => 'm', 'quantities' => [300, 700, 1000], 'prices' => [240, 260, 290]],
            'silk' => ['category_slug' => 'polyester', 'title' => 'Silk fabric remnants', 'material_name' => 'Silk fabric', 'description' => 'Silk fabric remnants from garment cutting.', 'unit' => 'm', 'quantities' => [40, 80, 120], 'prices' => [1600, 1800, 2100]],
            'sewing_thread' => ['category_slug' => 'yarn-and-thread', 'title' => 'Polyester sewing thread cones', 'material_name' => 'Polyester sewing thread', 'description' => 'Mill overstock polyester sewing thread cones.', 'unit' => 'kg', 'quantities' => [80, 200, 300], 'prices' => [380, 410, 450]],
            'wool_yarn' => ['category_slug' => 'yarn-and-thread', 'title' => 'Wool yarn cones', 'material_name' => 'Wool yarn', 'description' => 'Unused wool yarn cones.', 'unit' => 'kg', 'quantities' => [60, 150, 220], 'prices' => [580, 620, 680]],
            'denim_remnant' => ['category_slug' => 'denim', 'title' => 'Indigo denim cutting remnants', 'material_name' => 'Denim remnants', 'description' => 'Sorted indigo denim remnants from garment cutting.', 'unit' => 'kg', 'quantities' => [400, 800, 1200], 'prices' => [140, 155, 175]],
            'denim_fabric' => ['category_slug' => 'denim', 'title' => 'Denim fabric rolls', 'material_name' => 'Denim fabric', 'description' => 'Unused denim fabric rolls, 12 oz indigo.', 'unit' => 'm', 'quantities' => [300, 700, 1100], 'prices' => [310, 340, 370]],
            'pet_flakes' => ['category_slug' => 'pet', 'title' => 'Clear PET bottle flakes', 'material_name' => 'PET flakes', 'description' => 'Hot-washed clear PET flakes from bottle scrap.', 'unit' => 'kg', 'quantities' => [800, 1500, 2800, 4500], 'prices' => [195, 210, 225, 255]],
            'pet_preform' => ['category_slug' => 'pet', 'title' => 'PET preform scrap', 'material_name' => 'PET preform scrap', 'description' => 'Clear PET preform scrap from bottling.', 'unit' => 'kg', 'quantities' => [400, 1100, 1800], 'prices' => [170, 190, 215]],
            'hdpe_regrind' => ['category_slug' => 'hdpe', 'title' => 'HDPE drum regrind', 'material_name' => 'HDPE regrind', 'description' => 'Clean HDPE regrind from industrial drums.', 'unit' => 'kg', 'quantities' => [600, 1800, 4200], 'prices' => [175, 185, 205]],
            'hdpe_flakes' => ['category_slug' => 'hdpe', 'title' => 'HDPE flake scrap', 'material_name' => 'HDPE flakes', 'description' => 'HDPE flakes from crate scrap.', 'unit' => 'kg', 'quantities' => [700, 1500, 2400], 'prices' => [155, 170, 190]],
            'pp_regrind' => ['category_slug' => 'polypropylene', 'title' => 'PP regrind feedstock', 'material_name' => 'PP regrind', 'description' => 'Polypropylene regrind for extrusion.', 'unit' => 'kg', 'quantities' => [500, 800, 1600], 'prices' => [110, 120, 140]],
            'pp_woven' => ['category_slug' => 'polypropylene', 'title' => 'PP woven sack scrap', 'material_name' => 'PP woven scrap', 'description' => 'Baled polypropylene woven sack offcuts.', 'unit' => 'kg', 'quantities' => [900, 1800, 3100], 'prices' => [85, 95, 110]],
            'mixed_plastic' => ['category_slug' => 'polypropylene', 'title' => 'Mixed plastic production scrap', 'material_name' => 'Mixed plastic scrap', 'description' => 'Unsorted mixed plastic production scrap.', 'unit' => 'kg', 'quantities' => [800, 2000, 3000], 'prices' => [50, 60, 75]],
            'kraft_roll' => ['category_slug' => 'paper', 'title' => 'Kraft paper rolls', 'material_name' => 'Kraft paper', 'description' => 'Kraft paper rolls leftover from wrapping operations.', 'unit' => 'roll', 'quantities' => [8, 16, 36], 'prices' => [3800, 4200, 4500]],
            'kraft_sheet' => ['category_slug' => 'paper', 'title' => 'Kraft paper sheets', 'material_name' => 'Kraft paper', 'description' => 'Cut kraft paper sheets for packing.', 'unit' => 'sheet', 'quantities' => [2000, 5000, 8000], 'prices' => [16, 18, 22]],
            'corrugated' => ['category_slug' => 'cardboard', 'title' => 'Corrugated cardboard sheets', 'material_name' => 'Corrugated cardboard sheets', 'description' => 'Unused corrugated carton sheets, flat packed.', 'unit' => 'sheet', 'quantities' => [1800, 3200, 5200], 'prices' => [45, 48, 55]],
            'cardboard_core' => ['category_slug' => 'cardboard', 'title' => 'Kraft cardboard cores', 'material_name' => 'Cardboard cores', 'description' => 'Clean kraft cardboard cores from paper rolls.', 'unit' => 'piece', 'quantities' => [200, 640, 900], 'prices' => [30, 35, 42]],
            'office_paper' => ['category_slug' => 'paper', 'title' => 'Office paper waste bales', 'material_name' => 'Office paper', 'description' => 'Sorted office paper waste bales.', 'unit' => 'kg', 'quantities' => [400, 800, 1400], 'prices' => [35, 40, 48]],
            'duplex' => ['category_slug' => 'cardboard', 'title' => 'Duplex board sheets', 'material_name' => 'Duplex board', 'description' => 'Duplex board sheets for carton conversion.', 'unit' => 'sheet', 'quantities' => [1000, 2000, 3500], 'prices' => [50, 55, 62]],
            'stainless_offcut' => ['category_slug' => 'steel', 'title' => 'Stainless steel sheet offcuts', 'material_name' => 'Stainless steel offcuts', 'description' => '304 stainless steel sheet offcuts, clean and dry.', 'unit' => 'kg', 'quantities' => [180, 600, 1400], 'prices' => [370, 390, 430]],
            'stainless_sheet' => ['category_slug' => 'steel', 'title' => 'Stainless steel sheet remnants', 'material_name' => 'Stainless steel sheet', 'description' => 'Stainless steel sheet remnants from fabrication.', 'unit' => 'kg', 'quantities' => [200, 400, 800], 'prices' => [400, 420, 460]],
            'mild_steel_offcut' => ['category_slug' => 'steel', 'title' => 'Mild steel sheet offcuts', 'material_name' => 'Mild steel offcuts', 'description' => 'Mild steel sheet offcuts from fabrication.', 'unit' => 'kg', 'quantities' => [800, 2000, 3200], 'prices' => [145, 160, 180]],
            'steel_beam' => ['category_slug' => 'steel', 'title' => 'Scrap steel beams', 'material_name' => 'Steel beams', 'description' => 'Heavy steel beams leftover from construction.', 'unit' => 'ton', 'quantities' => [8, 20, 35], 'prices' => [165000, 180000, 195000]],
            'aluminium_offcut' => ['category_slug' => 'aluminium', 'title' => 'Aluminium sheet offcuts', 'material_name' => 'Aluminium offcuts', 'description' => 'Clean aluminium sheet offcuts, mixed gauges.', 'unit' => 'kg', 'quantities' => [250, 540, 900], 'prices' => [380, 410, 440]],
            'aluminium_scrap' => ['category_slug' => 'aluminium', 'title' => 'Aluminum scrap pieces', 'material_name' => 'Aluminum scrap', 'description' => 'Aluminum scrap pieces from panel cutting.', 'unit' => 'kg', 'quantities' => [300, 900, 1500], 'prices' => [350, 380, 410]],
            'copper_wire' => ['category_slug' => 'copper', 'title' => 'Clean copper wire scrap', 'material_name' => 'Copper wire scrap', 'description' => 'Stripped copper wire scrap, dry millberry grade.', 'unit' => 'kg', 'quantities' => [80, 210, 360], 'prices' => [1750, 1850, 1980]],
            'brass' => ['category_slug' => 'copper', 'title' => 'Brass scrap turnings', 'material_name' => 'Brass scrap', 'description' => 'Brass scrap turnings from machining.', 'unit' => 'kg', 'quantities' => [60, 120, 200], 'prices' => [1300, 1400, 1520]],
            'leather_offcut' => ['category_slug' => 'leather-offcuts', 'title' => 'Chrome-tanned leather offcuts', 'material_name' => 'Leather offcuts', 'description' => 'Sorted chrome-tanned cow leather offcuts.', 'unit' => 'kg', 'quantities' => [40, 120, 450, 950], 'prices' => [240, 260, 290]],
            'leather_split' => ['category_slug' => 'leather', 'title' => 'Buffalo leather split remnants', 'material_name' => 'Buffalo leather splits', 'description' => 'Buffalo split leather remnants, dry stored.', 'unit' => 'kg', 'quantities' => [180, 400, 620], 'prices' => [160, 175, 195]],
            'rubber_scrap' => ['category_slug' => 'rubber-scrap', 'title' => 'Natural rubber sheet scrap', 'material_name' => 'Rubber scrap', 'description' => 'Natural rubber sheet scrap from gasket cutting.', 'unit' => 'kg', 'quantities' => [150, 330, 520], 'prices' => [140, 155, 175]],
            'rubber_crumb' => ['category_slug' => 'rubber-scrap', 'title' => 'Rubber crumb bags', 'material_name' => 'Rubber crumb', 'description' => 'Rubber crumb from recycled sheet scrap.', 'unit' => 'kg', 'quantities' => [200, 500, 800], 'prices' => [125, 140, 160]],
            'pallet' => ['category_slug' => 'pallets', 'title' => 'Wooden pallets', 'material_name' => 'Wooden pallets', 'description' => 'Reusable wooden pallets for warehouse use.', 'unit' => 'piece', 'quantities' => [40, 120, 280], 'prices' => [620, 650, 700]],
            'timber' => ['category_slug' => 'timber-offcuts', 'title' => 'Kiln-dried timber offcuts', 'material_name' => 'Timber offcuts', 'description' => 'Kiln-dried timber offcuts from crate cutting.', 'unit' => 'kg', 'quantities' => [400, 900, 1400], 'prices' => [42, 48, 55]],
            'glass' => ['category_slug' => 'polypropylene', 'title' => 'Glass cullet aggregate', 'material_name' => 'Glass cullet', 'description' => 'Mixed glass cullet for recycling.', 'unit' => 'kg', 'quantities' => [1200, 3000, 4500], 'prices' => [20, 25, 32]],
            default => ['category_slug' => 'cardboard', 'title' => 'Ceramic tile waste', 'material_name' => 'Ceramic tile waste', 'description' => 'Broken ceramic tile waste.', 'unit' => 'kg', 'quantities' => [400, 800, 1200], 'prices' => [12, 15, 20]],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function listing(
        string $key,
        string $family,
        string $categorySlug,
        string $title,
        string $materialName,
        string $description,
        float|int $quantity,
        string $unit,
        string $condition,
        float|int $price,
        string $city,
    ): array {
        return [
            'key' => $key,
            'family' => $family,
            'category_slug' => $categorySlug,
            'title' => $title,
            'material_name' => $materialName,
            'description' => $description,
            'quantity' => $quantity,
            'unit' => $unit,
            'condition' => $condition,
            'price_per_unit' => $price,
            'city' => $city,
        ];
    }
}
