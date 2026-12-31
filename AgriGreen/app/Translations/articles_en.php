<?php
declare(strict_types=1);

/**
 * Full English translations for AgriGreen's Ecological Guides (articles #1–#17)
 * and their agronomic categories. Keys for articles are normalized French titles
 * (via ag_normalize_key) so matching is resilient to IDs and apostrophe variants.
 */
return [
    'categories' => [
        'Irrigation' => 'Irrigation',
        'Compostage' => 'Composting',
        'Sol' => 'Soil Health',
        'Agroécologie' => 'Agroecology',
        'Biodiversité' => 'Biodiversity',
        'Santé animale' => 'Animal Health',
        'Santé des plantes' => 'Plant Health',
        'Écologie' => 'Ecology',
    ],
    'articles' => [
        // #1
        "Optimiser l'irrigation goutte-à-goutte pour l'olivier en climat semi-aride" => [
            'titre' => 'Optimizing Drip Irrigation for Olive Groves in Semi-Arid Climates',
            'contenu' => "In Tunisia, localized drip irrigation can reduce water consumption by up to 45% while improving olive harvest regularity.\n\n"
                . "1. Frequency & timing: favor split watering early in the morning or late in the evening to minimize summer evaporation.\n"
                . "2. Emitter placement: position drip lines along the edge of the canopy drip-zone, where active feeder roots absorb moisture most efficiently.\n"
                . "3. Filter maintenance: clean disc or screen filters weekly to prevent clogging caused by calcareous water.\n"
                . "4. Flow monitoring: regularly track your recorded volumes in AgriGreen's Irrigation module to adjust duration across critical growth stages (flowering, fruit set, and fruit enlargement).",
        ],
        // #2
        "Transformer les grignons d'olive et tailles en compost agricole fertile" => [
            'titre' => 'Turning Olive Pomace & Pruning Wood into Fertile Agricultural Compost',
            'contenu' => "Olive mill by-products (pomace, leaves, and shredded pruning wood) are a major organic resource for regenerating Tunisian soils.\n\n"
                . "1. Carbon-to-Nitrogen balance: blend 60% carbon-rich material (chipped wood, straw, dry leaves) with 40% nitrogen-rich material (well-aged manure or green residues).\n"
                . "2. Moisture & aeration: maintain moisture similar to a wrung-out sponge and turn the windrow every 3 to 4 weeks to achieve a 55–65 °C thermophilic phase that eliminates weed seeds.\n"
                . "3. Maturation: after 4 to 6 months, you obtain dark, forest-scented humus ready to be applied at 10 to 15 tons per hectare before autumn rains.",
        ],
        // #3
        "Couvert végétal et non-labour : protéger la fertilité des sols méditerranéens" => [
            'titre' => 'Cover Crops & No-Till Farming: Protecting Mediterranean Soil Fertility',
            'contenu' => "Repeated deep plowing exposes dry soils to water and wind erosion while accelerating organic matter loss.\n\n"
                . "1. Direct seeding & shallow tillage: favor light surface harrowing that preserves soil microbes and earthworm galleries.\n"
                . "2. Winter cover crops: sow a vetch–oats or faba bean mix between orchard rows to fix atmospheric nitrogen and capture rainwater.\n"
                . "3. Organic mulching: leave shredded crop residues on the surface to keep soil 3 to 5 °C cooler in peak summer and suppress weed emergence.",
        ],
        // #4
        "Rotation des cultures céréalières et légumineuses pour limiter les engrais chimiques" => [
            'titre' => 'Cereal–Legume Crop Rotation to Reduce Chemical Fertilizers',
            'contenu' => "Alternating durum wheat, barley, and legumes (chickpea, faba bean, lentil, sulla) naturally breaks fungal disease cycles and enriches the plot.\n\n"
                . "1. Symbiotic nitrogen fixation: a legume crop leaves 40 to 70 units of available nitrogen for the following cereal crop.\n"
                . "2. Weed management: alternating sowing dates and botanical families sharply reduces reliance on chemical herbicides.\n"
                . "3. Plot planning: track your seasonal rotations in AgriGreen's Plots & Crops module to avoid monoculture on the same land.",
        ],
        // #5
        "Installer des haies brise-vent et bandes fleuries pour favoriser les pollinisateurs" => [
            'titre' => 'Planting Windbreak Hedges & Flower Strips to Boost Pollinators',
            'contenu' => "Functional biodiversity around your plots is your best ally against crop pests and hot sirocco winds.\n\n"
                . "1. Composite native hedges: combine rosemary, carob, pomegranate, prickly pear, and cypress to slow wind speed and shelter beneficials (ladybugs, lacewings, insectivorous birds).\n"
                . "2. Nectar-rich flower strips: sow coriander, phacelia, and clover along orchard borders to support honeybees and boost pollination in vegetable and fruit crops.\n"
                . "3. Reduced spraying: always preserve unsprayed refuge zones so natural predators can rapidly recolonize fields.",
        ],
        // #6
        "Récupération des eaux pluviales et gestion des bassins de stockage à la ferme" => [
            'titre' => 'Rainwater Harvesting & On-Farm Storage Basin Management',
            'contenu' => "In regions with irregular rainfall, capturing autumn and winter rains secures critical spring irrigation supplies.\n\n"
                . "1. Roof & runoff harvesting: channel barn gutters and contour swales into a cistern or geomembrane-lined retention basin.\n"
                . "2. Evaporation control: install lightweight shade netting or floating covers over open basins to save up to 30% of stored water.\n"
                . "3. Pre-injection filtration: include a settling tank upstream of the pump to extend the service life of your irrigation equipment.",
        ],
        // #7
        "Fièvre catarrhale ovine (Langue bleue / Bluetongue) : prévention, vaccins et soins" => [
            'titre' => 'Bluetongue Disease in Sheep (BTV): Prevention, Vaccines & Veterinary Care',
            'contenu' => "Bluetongue (Ovine Catarrhal Fever) is a viral disease transmitted by biting midges (Culicoides) that mainly affects sheep (ewes, rams) and can also infect cattle and goats in Tunisia.\n\n"
                . "1. Early symptoms to spot: high fever (40–42 °C), lethargy, swelling of the lips, face, and ears, nasal discharge, oral ulcers, heavy salivation, lameness (coronary band inflammation), and occasionally a bluish (cyanotic) tongue.\n"
                . "2. Preventive vaccination (#1 defense): vaccinate your flock every year before the warm season using inactivated vaccines matched to serotypes circulating in Tunisia (e.g. BTV-1, BTV-4, BTV-8 via veterinary campaigns and CRDA).\n"
                . "3. Vector control against midges: apply a pyrethroid-based external repellent (e.g. deltamethrin pour-on) recommended by your vet, house flocks indoors from dusk to dawn, and eliminate stagnant puddles around barns.\n"
                . "4. Supportive care (on veterinary prescription): there is no specific antiviral; your veterinarian prescribes NSAIDs (flunixin meglumine or meloxicam) to lower fever and pain, antibiotic coverage (e.g. long-acting oxytetracycline) solely against secondary bacterial infections, local oral antiseptic care, plus hydration and soft feed in the shade.\n\n"
                . "⚠️ Important: immediately report any suspected case to your sanitary veterinarian or regional CRDA and strictly respect milk/meat withdrawal periods.",
        ],
        // #8
        "Entérotoxémie ovine et caprine : protocole vaccinal (Covexin / Miloxan) et prévention" => [
            'titre' => 'Sheep & Goat Enterotoxemia: Vaccination Protocol (Covexin / Miloxan) & Prevention',
            'contenu' => "Enterotoxemia (pulpy kidney disease), caused by Clostridium perfringens bacteria, leads to sudden losses in lambs, kids, and adult animals following abrupt dietary shifts.\n\n"
                . "1. Essential vaccination protocol: use a polyvalent clostridial vaccine (such as Covexin, Miloxan, or Coglavax depending on veterinary availability). Primary vaccination requires 2 injections 4 weeks apart, followed by an annual booster — plus a booster in pregnant ewes 3 to 4 weeks before lambing to protect newborns via colostrum.\n"
                . "2. Gradual feed transitions: avoid sudden switches from dry rations to lush green pasture or excessive barley/concentrates; introduce any new feed over 10 to 14 days while always providing sufficient fibrous hay or straw.\n"
                . "3. Outbreak response: isolate affected animals and contact your veterinarian urgently (antitoxin serum or early supportive care) while immediately cutting concentrate rations for the rest of the flock.",
        ],
        // #9
        "Parasitoses du cheptel (strongles, douve, tiques) : vermifugation raisonnée" => [
            'titre' => 'Livestock Parasites (Roundworms, Liver Fluke, Ticks): Smart Deworming Guide',
            'contenu' => "Internal parasites (gastrointestinal worms, liver fluke) and external parasites (ticks, mange, lice) reduce weight gain, milk yield, and herd fertility.\n\n"
                . "1. Common veterinary drug classes: benzimidazoles (albendazole, fenbendazole) for gastrointestinal roundworms, macrocyclic lactones (ivermectin, doramectin) for internal worms and external parasites, and targeted flukicides (closantel, triclabendazole) in humid grazing zones.\n"
                . "2. Preventing resistance: never underdose or overdose (weigh the heaviest animal in the group), rotate active molecule families year-to-year with veterinary guidance, and practice rotational grazing.\n"
                . "3. Strict withdrawal periods: strictly observe milk and slaughter withdrawal times listed on the label (e.g. certain products like ivermectin or albendazole are prohibited in lactating dairy females or early pregnancy).",
        ],
        // #10
        "Mammite chez la vache laitière et la brebis : dépistage précoce et hygiène de traite" => [
            'titre' => 'Mastitis in Dairy Cows & Ewes: Early Detection & Milking Hygiene',
            'contenu' => "Mastitis (udder inflammation) is one of the leading causes of reduced milk yield and quality in dairy cattle and sheep farming.\n\n"
                . "1. Rapid screening: inspect the first streams of milk on a dark-bottom strip cup (clots, watery or pinkish milk) and routinely perform a CMT (California Mastitis Test) to detect subclinical mastitis early.\n"
                . "2. Preventive hygiene: wash and dry teats with clean individual wipes before milking, apply post-milking teat dipping with an iodine or chlorhexidine antiseptic solution, and maintain clean, dry bedding.\n"
                . "3. Veterinary management: consult your vet for targeted intramammary or injectable therapy (beta-lactams, cephalosporins, or macrolides guided by antibiogram), paired with an anti-inflammatory if the udder is hot and painful, and discard milk throughout the full withdrawal period.",
        ],
        // #11
        "Œil de paon de l'olivier et mouche de l'olive : prévention et traitements écologiques" => [
            'titre' => 'Olive Peacock Spot & Olive Fruit Fly: Ecological Prevention & Control',
            'contenu' => "In Tunisia, olive peacock spot (the fungus Spilocaea oleagina) and the olive fruit fly (Bactrocera oleae) are the two main threats to olive groves.\n\n"
                . "1. Controlling peacock spot: carry out thinning pruning to ventilate the canopy and apply an organic-approved copper fungicide — Bordeaux mixture (neutralized copper sulfate) or copper hydroxide — after the first autumn rains and again at spring budburst.\n"
                . "2. Controlling the olive fruit fly: deploy mass-trapping bottles starting in July (baited with diammonium phosphate or pheromones) and spray calcined kaolin clay on fruits to form a residue-free mineral repellent barrier.\n"
                . "3. Orchard sanitation: collect fallen olives at the end of harvest to reduce overwintering larvae for the next season.",
        ],
        // #12
        "Mildiou et oïdium (tomate, pomme de terre, vigne) : soufre, cuivre et gestes préventifs" => [
            'titre' => 'Late Blight & Powdery Mildew (Tomato, Potato, Vine): Sulfur, Copper & Prevention',
            'contenu' => "Late blight (oily spots with white underside fuzz in humid weather) and powdery mildew (white powdery coating in warm, dry weather) can rapidly devastate vegetable crops and vineyards.\n\n"
                . "1. Proven, measured treatments: against late blight, apply preventive Bordeaux mixture or copper oxychloride before rain events; against powdery mildew, use wettable sulfur or potassium bicarbonate (avoiding spraying above 30 °C to prevent leaf scorch).\n"
                . "2. Agronomic prevention: use drip irrigation (never wet foliage in the evening), space plants properly, prune lower tomato leaves for airflow, and maintain a 3-to-4-year rotation outside Solanaceae.\n"
                . "3. Field scouting: remove and dispose of the first infected leaves outside the plot as soon as they appear.",
        ],
        // #13
        "Pucerons, cochenilles et Tuta absoluta : lutte biologique et traitements naturels" => [
            'titre' => 'Aphids, Scale Insects & Tuta absoluta: Biological Control & Natural Sprays',
            'contenu' => "Piercing-sucking pests (aphids, scale insects, whiteflies) and the tomato leafminer (Tuta absoluta) cause severe damage both in greenhouses and open fields.\n\n"
                . "1. Against Tuta absoluta: install pheromone traps right at transplanting and spray Bacillus thuringiensis (Bt kurstaki) in the late afternoon — a selective bio-insecticide that targets caterpillars without harming beneficial insects.\n"
                . "2. Against aphids & scale insects: spray agricultural potassium soft soap (15 to 20 ml/L soft water) or neem oil (azadirachtin) in the evening, coating leaf undersides thoroughly.\n"
                . "3. Beneficial insects & balance: avoid excessive nitrogen fertilizer that produces overly tender shoots, and protect ladybugs, lacewings, and predatory bugs (Nesidiocoris) that naturally regulate pest populations.",
        ],
        // #14
        "Spilocaea oleagina (Œil de paon de l'olivier) : diagnostic, cycle et protocole écologique" => [
            'titre' => 'Spilocaea oleagina (Olive Peacock Spot): Diagnosis, Life Cycle & Ecological Protocol',
            'contenu' => "Olive peacock spot, caused by the fungus Spilocaea oleagina (formerly Cycloconium oleaginum), is the most widespread foliar disease across Tunisian olive groves (Cap Bon, Sahel, Sfax, Béja, and Zaghouan), especially after autumn and spring rains (10–20 °C and >80% humidity).\n\n"
                . "1. Field recognition & early detection:\n"
                . "• Classic symptoms: circular olive-gray to dark brown lesions on the upper leaf surface surrounded by a bright yellow chlorotic halo resembling a peacock feather eye.\n"
                . "• Rapid NaOH 5% test: immerse 20 leaves sampled from the lower canopy in a 5% sodium hydroxide solution for 2–3 minutes; invisible latent infections turn into clear black dots. Above 10% infected leaves, preventive treatment is essential.\n\n"
                . "2. Agroecological cultural control:\n"
                . "• Thinning & aeration pruning: open the interior canopy after harvest to shorten leaf wetness duration from dew and rainfall.\n"
                . "• Fallen leaf management: shred or lightly incorporate infected fallen leaves into the soil with mature compost to accelerate breakdown and cut fungal inoculum.\n"
                . "• Balanced fertilization: avoid excessive nitrogen applications that make young olive shoots highly susceptible to Spilocaea oleagina.\n\n"
                . "3. Approved organic copper protocol:\n"
                . "• Apply organic Bordeaux mixture (lime-neutralized copper sulfate, 1.5–2 kg / 100 L water) or copper hydroxide in late autumn (right after harvest) and before spring budburst (February–March).\n"
                . "• Spray in calm, frost-free weather before rain episodes to form a protective shield on the leaf cuticle.",
        ],
        // #15
        "Mildiou de la tomate (Phytophthora infestans) : détection précoce et lutte écologique" => [
            'titre' => 'Tomato Late Blight (Phytophthora infestans): Early Detection & Organic Control',
            'contenu' => "Late blight (Phytophthora infestans) is a highly destructive oomycete affecting greenhouse and open-field tomatoes and potatoes across Tunisia (Sidi Bouzid, Nabeul, Kairouan) during cool, humid nights.\n\n"
                . "1. Key symptoms:\n"
                . "• Pale-green water-soaked lesions that rapidly turn dark brown and necrotic on leaves, often with fine white sporulation on the underside during high humidity.\n"
                . "• Rapid spread to stems and fruits within 48 to 72 hours if left unmanaged.\n\n"
                . "2. Ecological preventive measures:\n"
                . "• Strictly morning-only drip irrigation: never wet the foliage.\n"
                . "• Ventilate greenhouses at sunrise and prune lower leaves touching the soil.\n"
                . "• Maintain at least a 3-year crop rotation away from Solanaceae (tomato, potato, pepper).\n\n"
                . "3. Organic protection protocol:\n"
                . "• Immediately remove and bag heavily infected leaflets outside the plot.\n"
                . "• Spray preventive copper hydroxide or low-dose organic Bordeaux mixture ahead of rain events, alternating with horsetail decoction (rich in silica to strengthen plant cell walls).",
        ],
        // #16
        "Chlorose ferrique des agrumes (Cap Bon & sols calcaires) : correction écologique au fer EDDHA" => [
            'titre' => 'Citrus Iron Chlorosis (Cap Bon & Calcareous Soils): Ecological Fe-EDDHA Correction',
            'contenu' => "Very common in Cap Bon citrus orchards (Soliman, Menzel Bouzelfa, Beni Khalled), iron chlorosis develops on alkaline calcareous soils (pH > 7.8) that lock up iron uptake by roots.\n\n"
                . "1. Visual diagnosis:\n"
                . "• Young leaves turn bright yellow between the veins while the veins remain distinctly dark green (classic interveinal chlorosis).\n"
                . "• In advanced stages, leaves bleach pale white, drop prematurely, and Maltese orange fruit caliber shrinks.\n\n"
                . "2. Sustainable agroecological correction:\n"
                . "• Apply chelated iron Fe-EDDHA (the only chelate stable in high-pH calcareous soils) through drip fertigation in 2 to 3 split spring doses (March to May).\n"
                . "• Enrich the root zone with mature organic compost (composted olive pomace + sheep manure) and humic acids to locally buffer rhizosphere pH.\n"
                . "• Avoid waterlogging and poor drainage, which suffocate fine roots and worsen iron lockup.",
        ],
        // #17
        "Oïdium (Leveillula taurica & Podosphaera) : soufre mouillable et lutte agroécologique" => [
            'titre' => 'Powdery Mildew (Leveillula taurica & Podosphaera): Wettable Sulfur & Ecological Control',
            'contenu' => "Unlike late blight, powdery mildew (Leveillula taurica on tomato/pepper, Erysiphe necator on grapevine, Podosphaera on cucurbits) thrives in warm, dry, sunny weather with just light overnight dew.\n\n"
                . "1. Symptoms:\n"
                . "• White-to-gray powdery fungal film across upper or lower leaf surfaces, leading to curling, desiccation, and reduced photosynthesis.\n\n"
                . "2. Effective ecological control:\n"
                . "• Spray micronized wettable sulfur (250–300 g / 100 L) early in the morning when temperatures are below 28 °C to prevent foliage burn.\n"
                . "• As a heat-safe organic alternative, apply potassium bicarbonate (3–5 g/L with a natural wetting agent).\n"
                . "• Keep canopy vigor balanced by avoiding excess nitrogen fertilization and ensuring proper plant spacing.",
        ],
    ],
];
